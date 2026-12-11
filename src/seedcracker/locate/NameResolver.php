<?php

declare(strict_types=1);

namespace seedcracker\locate;

/**
 * Matches what the player typed to a structure or biome the engine knows: "trial_chamber",
 * "minecraft:trial_chambers" and "trial" all find trial_chambers.
 */
final class NameResolver {

    /**
     * @param list<string> $names
     */
    public function __construct(private readonly array $names) {
    }

    /**
     * @return list<string>
     */
    public function getNames(): array {
        return $this->names;
    }

    /**
     * the name, null when nothing or more than one matches
     */
    public function resolve(string $typed): ?string {
        $typed = strtolower($typed);
        if (str_starts_with($typed, 'minecraft:')) {
            $typed = substr($typed, strlen('minecraft:'));
        }
        foreach ([$typed, $typed . 's', rtrim($typed, 's')] as $candidate) {
            if (in_array($candidate, $this->names, true)) {
                return $candidate;
            }
        }
        $matches = array_values(array_filter($this->names, static fn(string $name): bool => str_starts_with($name, $typed)));
        return count($matches) === 1 ? $matches[0] : null;
    }

    /**
     * @return list<string> the names containing the text, for suggestions
     */
    public function suggest(string $typed, int $limit = 5): array {
        $typed = strtolower($typed);
        $matches = array_values(array_filter($this->names, static fn(string $name): bool => str_contains($name, $typed)));
        return array_slice($matches, 0, $limit);
    }
}
