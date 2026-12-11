<?php

declare(strict_types=1);

namespace seedcracker\locate;

use seedcracker\engine\EngineProcess;

/**
 * Structure and biome searches for a seed, run by the engine: the names it knows load once, on the first search.
 */
final class LocateService {

    private ?NameResolver $structures = null;
    private ?NameResolver $biomes = null;

    public function __construct(private readonly EngineProcess $engine) {
    }

    public function isBusy(): bool {
        return $this->engine->isBusy();
    }

    /**
     * @param \Closure(?NameResolver $structures, ?NameResolver $biomes, ?string $error): void $then
     */
    public function withNames(\Closure $then): void {
        if ($this->structures !== null && $this->biomes !== null) {
            $then($this->structures, $this->biomes, null);
            return;
        }
        $this->engine->request('names', function (array $answer) use ($then): void {
            if (($answer['ok'] ?? false) !== true) {
                $then(null, null, (string) ($answer['error'] ?? 'unknown error'));
                return;
            }
            $this->structures = new NameResolver(array_map('strval', (array) $answer['structures']));
            $this->biomes = new NameResolver(array_map('strval', (array) $answer['biomes']));
            $then($this->structures, $this->biomes, null);
        });
    }

    /**
     * @param \Closure(?LocateResult $result, ?string $error): void $then
     */
    public function structure(int $seed, int $dimension, string $name, int $x, int $z, \Closure $then): void {
        $this->engine->request(sprintf('structure %d %d %s %d %d', $seed, $dimension, $name, $x, $z),
            static fn(array $answer) => self::answer($answer, $then));
    }

    /**
     * @param \Closure(?LocateResult $result, ?string $error): void $then
     */
    public function biome(int $seed, int $dimension, string $name, int $x, int $y, int $z, \Closure $then): void {
        $this->engine->request(sprintf('biome %d %d %s %d %d %d', $seed, $dimension, $name, $x, $y, $z),
            static fn(array $answer) => self::answer($answer, $then));
    }

    /**
     * @param array<string, mixed> $answer
     * @param \Closure(?LocateResult $result, ?string $error): void $then
     */
    private static function answer(array $answer, \Closure $then): void {
        if (($answer['ok'] ?? false) !== true) {
            $then(null, (string) ($answer['error'] ?? 'unknown error'));
            return;
        }
        $then(new LocateResult((int) $answer['x'], (int) $answer['y'], (int) $answer['z']), null);
    }
}
