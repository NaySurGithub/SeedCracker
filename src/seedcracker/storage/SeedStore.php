<?php

declare(strict_types=1);

namespace seedcracker\storage;

use mammoth\utils\Config;

/**
 * The last seed found, kept in seed.json so it survives restarts.
 */
final class SeedStore {

    private readonly Config $file;

    public function __construct(string $dataFolder) {
        $this->file = new Config($dataFolder . '/seed.json');
    }

    public function save(int $seed): void {
        $this->file->setAll(['seed' => $seed, 'found' => date(DATE_ATOM)]);
        $this->file->save();
    }

    public function getSeed(): ?int {
        $seed = $this->file->get('seed');
        return is_int($seed) ? $seed : null;
    }
}
