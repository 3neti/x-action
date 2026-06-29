<?php

namespace LBHurtado\XAction\Tests;

use LBHurtado\XAction\XActionServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use Spatie\LaravelData\LaravelDataServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [
            LaravelDataServiceProvider::class,
            XActionServiceProvider::class,
        ];
    }
}
