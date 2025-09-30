<?php

namespace Phrity\DevKit\Test\Mock;

final class FinalClass extends AbstractClass implements MockInterface
{
    use MockTrait;

    public static function testStatic(string $string = 'string'): string
    {
        return $string;
    }

    public function test(string $string = self::TEST): string
    {
        return $string;
    }
}
