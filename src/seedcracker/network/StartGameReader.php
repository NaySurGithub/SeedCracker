<?php

declare(strict_types=1);

namespace seedcracker\network;

/**
 * Reads the world seed out of a raw StartGamePacket.
 *
 * Layout up to the seed: header (uvarint), actor unique id (zigzag varlong), actor runtime id (uvarlong),
 * gamemode (zigzag varint), position (3 x float32), rotation (2 x float32), then LevelSettings, which opens
 * with the seed as a little endian uint64.
 */
final class StartGameReader {

    public const PACKET_ID = 0x0B;

    private const FLOATS_BEFORE_SEED = 5;

    private function __construct() {
    }

    /**
     * @param string $buffer the whole packet, header included
     * @return int the seed as a signed 64 bit value, the way seed tools take it
     */
    public static function readSeed(string $buffer): int {
        $offset = 0;
        self::skipVarInt($buffer, $offset); // header
        self::skipVarInt($buffer, $offset); // actor unique id
        self::skipVarInt($buffer, $offset); // actor runtime id
        self::skipVarInt($buffer, $offset); // gamemode
        $offset += self::FLOATS_BEFORE_SEED * 4;

        if (strlen($buffer) < $offset + 8) {
            throw new \UnexpectedValueException('the packet ends before the seed');
        }
        // PHP integers are signed, so a seed above 2^63 comes back negative, as seed tools expect
        return unpack('P', $buffer, $offset)[1];
    }

    private static function skipVarInt(string $buffer, int &$offset): void {
        for ($i = 0; $i < 10; ++$i) {
            if (!isset($buffer[$offset])) {
                throw new \UnexpectedValueException('the packet ends inside a varint');
            }
            if ((ord($buffer[$offset++]) & 0x80) === 0) {
                return;
            }
        }
        throw new \UnexpectedValueException('a varint is longer than 10 bytes');
    }
}
