<?php

declare(strict_types=1);

namespace seedcracker\locate;

final class LocateResult {

    public function __construct(
        public readonly int $x,
        public readonly int $y,
        public readonly int $z,
    ) {
    }

    public function horizontalDistance(float $x, float $z): int {
        return (int) sqrt(($this->x - $x) ** 2 + ($this->z - $z) ** 2);
    }
}
