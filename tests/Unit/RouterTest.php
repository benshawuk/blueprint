<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Core\Router;

/**
 * Router Unit Tests
 * Tests URL parsing, 404 responses, method visibility checks, and controller dispatch
 *
 * @covers \App\Core\Router
 */
class RouterTest extends TestCase
{
    /** @var string|null Original REQUEST_URI value */
    private $originalRequestUri;

    protected function setUp(): void
    {
        parent::setUp();

        // Preserve original REQUEST_URI if set
        $this->originalRequestUri = $_SERVER['REQUEST_URI'] ?? null;

        // Ensure ENV constant exists (Router references it as a class property default)
        if (!defined('ENV')) {
            define('ENV', 'testing');
        }

        // Reset response code to a known state before each test
        @header_remove();
        @http_response_code(200);
    }

    protected function tearDown(): void
    {
        // Restore original REQUEST_URI
        if ($this->originalRequestUri !== null) {
            $_SERVER['REQUEST_URI'] = $this->originalRequestUri;
        } else {
            unset($_SERVER['REQUEST_URI']);
        }

        // Reset response code after each test
        @header_remove();
        @http_response_code(200);

        parent::tearDown();
    }

    // ---------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------

    /**
     * Call a private or protected method on an object via reflection
     */
    private function invokePrivateMethod(object $object, string $methodName, array $args = [])
    {
        $ref = new \ReflectionMethod($object, $methodName);
        return $ref->invoke($object, ...$args);
    }

    /**
     * Set a protected/private property on an object via reflection
     */
    private function setProperty(object $object, string $propertyName, $value): void
    {
        $ref = new \ReflectionProperty($object, $propertyName);
        $ref->setValue($object, $value);
    }

    /**
     * Create a Router instance without triggering the constructor
     * (avoids the full dispatch cycle that happens in __construct)
     */
    private function createRouterWithoutConstructor(): Router
    {
        $ref = new \ReflectionClass(Router::class);
        return $ref->newInstanceWithoutConstructor();
    }

    /**
     * Configure the Router to use our test stub namespace and controller/method,
     * bypassing routeOverrides() which reads global variables and controllerFile()
     * which checks the filesystem.
     */
    private function configureRouterForStub(Router $router, string $controller, string $method): void
    {
        $this->setProperty($router, 'nameSpace', 'Tests\\Unit\\Stubs\\');
        $this->setProperty($router, 'defaultController', $controller);
        $this->setProperty($router, 'defaultMethod', $method);
        $this->setProperty($router, 'staticRoutes', []);
        $this->setProperty($router, 'params', []);
    }

    /**
     * Execute the Router's private router() method and capture output.
     * Suppresses PHP 8.5 warning from Router::respond404() where
     * http_response_code() is called after header('HTTP/...').
     * Returns the captured output string.
     */
    private function dispatchAndCapture(Router $router): string
    {
        ob_start();
        @$this->invokePrivateMethod($router, 'router');
        return ob_get_clean();
    }

    // ---------------------------------------------------------------
    // 1. Query string parsing (getUrl)
    // ---------------------------------------------------------------

    /**
     * Test that getUrl strips query strings from the URL
     */
    public function testGetUrlStripsQueryString(): void
    {
        $_SERVER['REQUEST_URI'] = '/api?x=1&y=2';

        $router = $this->createRouterWithoutConstructor();
        $result = $this->invokePrivateMethod($router, 'getUrl');

        $this->assertIsArray($result);
        $this->assertEquals('api', $result[0]);
        $this->assertCount(1, $result);
    }

    /**
     * Test that getUrl handles a clean URL with no query string
     */
    public function testGetUrlWithNoQueryString(): void
    {
        $_SERVER['REQUEST_URI'] = '/home/about';

        $router = $this->createRouterWithoutConstructor();
        $result = $this->invokePrivateMethod($router, 'getUrl');

        $this->assertIsArray($result);
        $this->assertEquals('home', $result[0]);
        $this->assertEquals('about', $result[1]);
        $this->assertCount(2, $result);
    }

    /**
     * Test that getUrl handles root URL
     */
    public function testGetUrlWithRootPath(): void
    {
        $_SERVER['REQUEST_URI'] = '/';

        $router = $this->createRouterWithoutConstructor();
        $result = $this->invokePrivateMethod($router, 'getUrl');

        $this->assertIsArray($result);
        // Root path after trim('/') becomes '', explode produces ['']
        $this->assertEquals('', $result[0]);
    }

    /**
     * Test that getUrl handles URL with multiple segments and query string
     */
    public function testGetUrlWithMultipleSegmentsAndQueryString(): void
    {
        $_SERVER['REQUEST_URI'] = '/admin/dashboard/settings?tab=general&debug=1';

        $router = $this->createRouterWithoutConstructor();
        $result = $this->invokePrivateMethod($router, 'getUrl');

        $this->assertIsArray($result);
        $this->assertEquals('admin', $result[0]);
        $this->assertEquals('dashboard', $result[1]);
        $this->assertEquals('settings', $result[2]);
        $this->assertCount(3, $result);
    }

    /**
     * Test that getUrl trims leading and trailing slashes
     */
    public function testGetUrlTrimsSlashes(): void
    {
        $_SERVER['REQUEST_URI'] = '/api/items/';

        $router = $this->createRouterWithoutConstructor();
        $result = $this->invokePrivateMethod($router, 'getUrl');

        $this->assertIsArray($result);
        $this->assertEquals('api', $result[0]);
        $this->assertEquals('items', $result[1]);
        $this->assertCount(2, $result);
    }

    /**
     * Test that getUrl handles root URL with only a query string
     */
    public function testGetUrlWithQueryStringAtRoot(): void
    {
        $_SERVER['REQUEST_URI'] = '/?page=home';

        $router = $this->createRouterWithoutConstructor();
        $result = $this->invokePrivateMethod($router, 'getUrl');

        $this->assertIsArray($result);
        $this->assertEquals('', $result[0]);
        $this->assertCount(1, $result);
    }

    // ---------------------------------------------------------------
    // 2. 404 for missing controller
    // ---------------------------------------------------------------

    /**
     * Test that respond404 outputs a 404 message
     */
    public function testRespond404OutputsNotFoundMessage(): void
    {
        $router = $this->createRouterWithoutConstructor();

        ob_start();
        @$this->invokePrivateMethod($router, 'respond404');
        $output = ob_get_clean();

        $this->assertStringContainsString('404', $output);
        $this->assertStringContainsString('Not Found', $output);
    }

    /**
     * Test that router dispatches 404 when controller class does not exist
     */
    public function testRouterReturns404ForMissingController(): void
    {
        $_SERVER['REQUEST_URI'] = '/';

        $router = $this->createRouterWithoutConstructor();
        $this->configureRouterForStub($router, 'CompletelyFakeController', 'index');

        $output = $this->dispatchAndCapture($router);

        $this->assertStringContainsString('404', $output);
        $this->assertStringContainsString('Not Found', $output);
    }

    // ---------------------------------------------------------------
    // 3. 404 for missing method
    // ---------------------------------------------------------------

    /**
     * Test that router dispatches 404 when method does not exist on controller
     */
    public function testRouterReturns404ForMissingMethod(): void
    {
        $_SERVER['REQUEST_URI'] = '/';

        $router = $this->createRouterWithoutConstructor();
        $this->configureRouterForStub($router, 'RouterTestDummy', 'nonexistentmethod');

        $output = $this->dispatchAndCapture($router);

        $this->assertStringContainsString('404', $output);
        $this->assertStringContainsString('Not Found', $output);
    }

    // ---------------------------------------------------------------
    // 4. Public-only dispatch -- protected/private methods blocked
    // ---------------------------------------------------------------

    /**
     * Test that protected methods on a controller cannot be dispatched
     */
    public function testRouterReturns404ForProtectedMethod(): void
    {
        $_SERVER['REQUEST_URI'] = '/';

        $router = $this->createRouterWithoutConstructor();
        $this->configureRouterForStub($router, 'RouterTestDummy', 'secretMethod');

        $output = $this->dispatchAndCapture($router);

        $this->assertStringContainsString('404', $output);
        $this->assertStringContainsString('Not Found', $output);
    }

    /**
     * Test that private methods on a controller cannot be dispatched
     */
    public function testRouterReturns404ForPrivateMethod(): void
    {
        $_SERVER['REQUEST_URI'] = '/';

        $router = $this->createRouterWithoutConstructor();
        $this->configureRouterForStub($router, 'RouterTestDummy', 'internalOnly');

        $output = $this->dispatchAndCapture($router);

        $this->assertStringContainsString('404', $output);
        $this->assertStringContainsString('Not Found', $output);
    }

    /**
     * Test that __construct magic method is blocked from being dispatched
     */
    public function testRouterReturns404ForConstructMagicMethod(): void
    {
        $_SERVER['REQUEST_URI'] = '/';

        $router = $this->createRouterWithoutConstructor();
        $this->configureRouterForStub($router, 'RouterTestDummy', '__construct');

        $output = $this->dispatchAndCapture($router);

        $this->assertStringContainsString('404', $output);
        $this->assertStringContainsString('Not Found', $output);
    }

    /**
     * Test that __destruct magic method is blocked from being dispatched
     */
    public function testRouterReturns404ForDestructMagicMethod(): void
    {
        $_SERVER['REQUEST_URI'] = '/';

        $router = $this->createRouterWithoutConstructor();
        $this->configureRouterForStub($router, 'RouterTestDummy', '__destruct');

        $output = $this->dispatchAndCapture($router);

        $this->assertStringContainsString('404', $output);
        $this->assertStringContainsString('Not Found', $output);
    }

    /**
     * Test that __toString magic method is blocked from being dispatched
     */
    public function testRouterReturns404ForToStringMagicMethod(): void
    {
        $_SERVER['REQUEST_URI'] = '/';

        $router = $this->createRouterWithoutConstructor();
        $this->configureRouterForStub($router, 'RouterTestDummy', '__toString');

        $output = $this->dispatchAndCapture($router);

        $this->assertStringContainsString('404', $output);
        $this->assertStringContainsString('Not Found', $output);
    }

    // ---------------------------------------------------------------
    // 5. Controller instantiation without constructor args
    // ---------------------------------------------------------------

    /**
     * Test that a public method on a valid stub controller dispatches successfully
     */
    public function testRouterDispatchesPublicMethodOnValidController(): void
    {
        $_SERVER['REQUEST_URI'] = '/';

        $router = $this->createRouterWithoutConstructor();
        $this->configureRouterForStub($router, 'RouterTestDummy', 'index');

        $output = $this->dispatchAndCapture($router);

        // The stub controller's index() echoes a known marker string
        $this->assertStringContainsString('RouterTestDummy::index', $output);
        // Should NOT contain 404 content
        $this->assertStringNotContainsString('Not Found', $output);
    }

    /**
     * Test that a controller without a __construct can be instantiated and dispatched
     */
    public function testControllerWithoutConstructorInstantiatesSuccessfully(): void
    {
        $_SERVER['REQUEST_URI'] = '/';

        $router = $this->createRouterWithoutConstructor();
        $this->configureRouterForStub($router, 'NoConstructorController', 'index');

        $output = $this->dispatchAndCapture($router);

        $this->assertStringContainsString('NoConstructorController::index', $output);
        $this->assertStringNotContainsString('Not Found', $output);
    }

    // ---------------------------------------------------------------
    // Additional edge cases
    // ---------------------------------------------------------------

    /**
     * Test that the Router uses ReflectionMethod to distinguish public from non-public.
     * Verifies the same logic the Router relies on at line 119-122.
     */
    public function testReflectionMethodVisibilityCheck(): void
    {
        // Public method should be detected as public
        $refPublic = new \ReflectionMethod('Tests\\Unit\\Stubs\\RouterTestDummy', 'index');
        $this->assertTrue($refPublic->isPublic());

        // Protected method should not be public
        $refProtected = new \ReflectionMethod('Tests\\Unit\\Stubs\\RouterTestDummy', 'secretMethod');
        $this->assertFalse($refProtected->isPublic());

        // Private method should not be public
        $refPrivate = new \ReflectionMethod('Tests\\Unit\\Stubs\\RouterTestDummy', 'internalOnly');
        $this->assertFalse($refPrivate->isPublic());
    }

    /**
     * Test that the str_starts_with('__') check used by the Router blocks all PHP
     * magic method names, while allowing normal method names through
     */
    public function testMagicMethodBlockingLogic(): void
    {
        $magicMethods = [
            '__construct',
            '__destruct',
            '__toString',
            '__get',
            '__set',
            '__call',
            '__callStatic',
            '__isset',
            '__unset',
            '__sleep',
            '__wakeup',
            '__invoke',
            '__clone',
        ];

        foreach ($magicMethods as $method) {
            $this->assertTrue(
                str_starts_with($method, '__'),
                "Magic method {$method} should be blocked by str_starts_with check"
            );
        }

        // Non-magic methods should not be blocked
        $this->assertFalse(str_starts_with('index', '__'));
        $this->assertFalse(str_starts_with('about', '__'));
        $this->assertFalse(str_starts_with('_singleUnderscore', '__'));
    }

    /**
     * Test that a second public method on the stub controller dispatches correctly
     */
    public function testRouterDispatchesSecondPublicMethod(): void
    {
        $_SERVER['REQUEST_URI'] = '/';

        $router = $this->createRouterWithoutConstructor();
        $this->configureRouterForStub($router, 'RouterTestDummy', 'show');

        $output = $this->dispatchAndCapture($router);

        $this->assertStringContainsString('RouterTestDummy::show', $output);
        $this->assertStringNotContainsString('Not Found', $output);
    }
}
