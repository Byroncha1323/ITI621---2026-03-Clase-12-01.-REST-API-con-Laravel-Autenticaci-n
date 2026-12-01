<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withServerVariables(['HTTPS' => 'on', 'SERVER_PORT' => 443]);
    }
}
