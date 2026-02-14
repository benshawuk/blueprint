<?php

namespace Tests\Unit\Stubs;

/**
 * Stub controller with no __construct method
 * Used to verify the Router can instantiate controllers that lack a constructor
 */
class NoConstructorController
{
    /**
     * Public method that should be dispatchable
     */
    public function index($params = [])
    {
        echo 'NoConstructorController::index';
    }
}
