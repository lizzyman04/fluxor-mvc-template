<?php

namespace Tests;

use App\Core\ORMHelper;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ORMHelperTest extends TestCase
{
    #[DataProvider('operatorConditions')]
    public function testArraysAreNotAcceptedAsValues(array $conditions): void
    {
        $method = new \ReflectionMethod(ORMHelper::class, 'plainValues');

        $this->expectException(\InvalidArgumentException::class);
        $method->invoke(null, $conditions);
    }

    public static function operatorConditions(): array
    {
        return [[['email' => ['!=' => 'x']]], [['email' => []]], [[['email' => 'x']]]];
    }
}
