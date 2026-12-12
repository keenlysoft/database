<?php

namespace keenly\base;

// Minimal framework fixture for standalone database tests.
trait Singleton
{
    private static $instance;

    public static function resetFixture()
    {
        self::$instance = null;
    }

    public static function I()
    {
        return self::$instance ?? (self::$instance = new static());
    }
}
