<?php

declare(strict_types=1);

namespace seedcracker\tests;

use PHPUnit\Framework\TestCase;
use seedcracker\locate\NameResolver;

final class NameResolverTest extends TestCase {

    private static function resolver(): NameResolver {
        return new NameResolver(['trial_chambers', 'trail_ruins', 'village', 'mansion', 'ancient_city']);
    }

    public function testExactName(): void {
        self::assertSame('village', self::resolver()->resolve('village'));
    }

    public function testSingularAndNamespace(): void {
        self::assertSame('trial_chambers', self::resolver()->resolve('trial_chamber'));
        self::assertSame('trial_chambers', self::resolver()->resolve('minecraft:trial_chambers'));
        self::assertSame('village', self::resolver()->resolve('villages'));
    }

    public function testUniquePrefix(): void {
        self::assertSame('trial_chambers', self::resolver()->resolve('trial'));
        self::assertNull(self::resolver()->resolve('tr'));
    }

    public function testSuggestions(): void {
        self::assertSame(['trial_chambers', 'trail_ruins'], self::resolver()->suggest('tr'));
    }
}
