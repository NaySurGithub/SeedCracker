<?php

declare(strict_types=1);

namespace seedcracker\tests;

use PHPUnit\Framework\TestCase;
use seedcracker\network\StartGameReader;

final class StartGameReaderTest extends TestCase {

    private static function packet(int $seed): string {
        return "\x0B"                       // header
            . "\xF2\x01"                    // actor unique id, zigzag 121
            . "\x79"                        // actor runtime id 121
            . "\x02"                        // gamemode, zigzag 1
            . pack('g5', 0.5, 70.0, -12.5, 90.0, 0.0)
            . pack('P', $seed)
            . str_repeat("\x00", 64);       // rest of LevelSettings
    }

    public function testReadsPositiveSeed(): void {
        self::assertSame(123456789, StartGameReader::readSeed(self::packet(123456789)));
    }

    public function testReadsNegativeSeed(): void {
        self::assertSame(-4172144997902289642, StartGameReader::readSeed(self::packet(-4172144997902289642)));
    }

    public function testRejectsTruncatedPacket(): void {
        $this->expectException(\UnexpectedValueException::class);
        StartGameReader::readSeed(substr(self::packet(1), 0, 20));
    }
}
