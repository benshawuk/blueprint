<?php

namespace Tests\Unit\Stubs;

/**
 * Stub controller for Router unit tests
 * Mimics a real controller with public, protected, and private methods
 * Does NOT extend App\Core\Controller to avoid view/model dependencies
 */
class RouterTestDummy
{
    public function __construct()
    {
        // Empty constructor — no required args
    }

    /**
     * Public method that should be dispatchable
     */
    public function index($params = [])
    {
        echo 'RouterTestDummy::index';
    }

    /**
     * Another public method
     */
    public function show($params = [])
    {
        echo 'RouterTestDummy::show';
    }

    /**
     * Protected method — should NOT be dispatchable
     */
    protected function secretMethod()
    {
        echo 'RouterTestDummy::secretMethod';
    }

    /**
     * Private method — should NOT be dispatchable
     */
    private function internalOnly()
    {
        echo 'RouterTestDummy::internalOnly';
    }

    /**
     * Magic __toString — should be blocked by the Router
     */
    public function __toString(): string
    {
        return 'RouterTestDummy';
    }
}
