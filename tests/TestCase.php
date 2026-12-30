<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Keep tests isolated from the application's persistent session store.
        config([
            'session.driver' => 'array',
        ]);
    }
}
