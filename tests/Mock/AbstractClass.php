<?php

namespace Phrity\DevKit\Test\Mock;

abstract class AbstractClass
{
    public const TEST = 'test';

    public static function testStatic(string $string = 'test'): string;

    public function test(string $string = self::TEST): string;
}
