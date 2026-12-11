<?php

declare(strict_types=1);

namespace seedcracker;

use mammoth\command\Command;
use mammoth\event\Listener;
use mammoth\event\server\DataPacketReceiveEvent;
use mammoth\event\server\ServerJoinEvent;
use mammoth\plugin\PluginBase;
use mammoth\scheduler\ClosureTask;
use mammoth\Session;
use seedcracker\engine\EngineException;
use seedcracker\engine\EngineProcess;
use seedcracker\locate\LocateResult;
use seedcracker\locate\LocateService;
use seedcracker\network\StartGameReader;
use seedcracker\storage\SeedStore;

class Main extends PluginBase implements Listener {

    private const PREFIX = '§8[§aSeedCracker§8]§r ';

    private SeedStore $store;
    private EngineProcess $engine;
    private LocateService $locate;
    // the seed of the last StartGamePacket: Mammoth raises join and quit again within one connection (a game mode
    // or dimension change), so only the next StartGamePacket replaces it
    private ?int $sessionSeed = null;
    // whether the found seed was already said in the chat
    private bool $announced = false;

    protected function onEnable(): void {
        $this->store = new SeedStore($this->getDataFolder());
        $this->engine = new EngineProcess($this->findEngine());
        $this->locate = new LocateService($this->engine);
        $this->getGame()->getPluginManager()->registerEvents($this, $this);
        $this->getScheduler()->scheduleRepeatingTask(new ClosureTask($this->engine->poll(...)), 1);

        // loaded while already in a world: its StartGamePacket is gone
        if ($this->getGame()->getSession() !== Session::NONE) {
            $this->askToRejoin();
        }
    }

    protected function onDisable(): void {
        $this->engine->stop();
    }

    public function onReceive(DataPacketReceiveEvent $event): void {
        if ($event->getPacketId() !== StartGameReader::PACKET_ID) {
            return;
        }
        try {
            $this->sessionSeed = StartGameReader::readSeed($event->getBuffer());
        } catch (\UnexpectedValueException $error) {
            $this->getLogger()->warning('Could not read the seed: ' . $error->getMessage());
            return;
        }
        $this->announced = false;
        $this->store->save($this->sessionSeed);
        $this->getLogger()->info('Seed found: ' . $this->sessionSeed);
    }

    public function onJoin(ServerJoinEvent $event): void {
        if ($this->sessionSeed === null) {
            $this->askToRejoin();
            return;
        }
        if (!$this->announced) {
            $this->announced = true;
            $this->message('Seed found: §a' . $this->sessionSeed . '§r, type §e.seed§r to see it again.');
        }
    }

    public function onCommand(Command $command, string $label, array $arguments): bool {
        return match ($command->getName()) {
            'seed' => $this->showSeed(),
            'locate' => $this->startLocate($arguments),
            default => false,
        };
    }

    private function showSeed(): bool {
        $seed = $this->sessionSeed ?? $this->store->getSeed();
        if ($seed === null) {
            $this->message('§cNo seed yet.§r Leave and join the world again.');
            return true;
        }
        $origin = $this->sessionSeed === null ? ' §7(last saved, from another world)' : '';
        $this->message('Seed: §a' . $seed . $origin);
        return true;
    }

    /**
     * @param list<string> $arguments
     */
    private function startLocate(array $arguments): bool {
        // "biome" forces a biome search; otherwise a structure is tried first, then a biome
        $forceBiome = ($arguments[0] ?? '') === 'biome';
        $typed = $forceBiome ? ($arguments[1] ?? null) : ($arguments[0] ?? null);
        if ($typed === null) {
            return false;
        }
        $seed = $this->sessionSeed;
        $player = $this->getGame()->getLocalPlayer();
        if ($seed === null || $player === null) {
            $this->message('§cNo seed for this world.§r Leave and join it again.');
            return true;
        }
        if ($this->locate->isBusy()) {
            $this->message('§cA search is already running.');
            return true;
        }
        $position = $player->getPosition();
        $dimension = $player->getWorld()->getDimension() ?? 0;

        try {
            $this->locate->withNames(function ($structures, $biomes, ?string $error) use ($forceBiome, $typed, $seed, $position, $dimension): void {
                if ($error !== null) {
                    $this->message('§cThe engine failed: ' . $error);
                    return;
                }
                $name = $forceBiome ? null : $structures->resolve($typed);
                $isBiome = $name === null;
                if ($isBiome) {
                    $name = $biomes->resolve($typed);
                }
                if ($name === null) {
                    $suggestions = $forceBiome ? $biomes->suggest($typed)
                        : array_slice(array_merge($structures->suggest($typed), $biomes->suggest($typed)), 0, 5);
                    $this->message('§cUnknown structure or biome "' . $typed . '".'
                        . ($suggestions === [] ? '' : '§r Did you mean: §e' . implode('§r, §e', $suggestions)));
                    return;
                }
                $this->message('§7Searching for ' . $name . '...');
                $report = fn(?LocateResult $result, ?string $error) => $this->report($name, $result, $error, $position->x, $position->z);
                if ($isBiome) {
                    $this->locate->biome($seed, $dimension, $name, (int) floor($position->x), (int) floor($position->y), (int) floor($position->z), $report);
                } else {
                    $this->locate->structure($seed, $dimension, $name, (int) floor($position->x), (int) floor($position->z), $report);
                }
            });
        } catch (EngineException $error) {
            $this->message('§c' . ucfirst($error->getMessage()));
        }
        return true;
    }

    private function report(string $name, ?LocateResult $result, ?string $error, float $fromX, float $fromZ): void {
        if ($result === null) {
            $this->message(match ($error) {
                'not found' => '§cNo ' . $name . ' found near you.',
                'wrong dimension' => '§c' . $name . ' does not generate in this dimension.',
                default => '§cThe search failed: ' . $error,
            });
            return;
        }
        $where = $result->y !== 0 ? sprintf('%d %d %d', $result->x, $result->y, $result->z) : sprintf('%d ~ %d', $result->x, $result->z);
        $this->message(sprintf('§a%s§r at §e%s§r (%d blocks away)', $name, $where, $result->horizontalDistance($fromX, $fromZ)));
    }

    private function askToRejoin(): void {
        $this->message('§eThe seed is sent when you join.§r Leave and join the world again to get it.');
    }

    private function message(string $text): void {
        $this->getGame()->getLocalPlayer()?->sendMessage(self::PREFIX . $text);
    }

    private function findEngine(): string {
        $folder = $this->getFile() . '/bin/';
        return is_file($folder . 'seedcracker-engine.exe') ? $folder . 'seedcracker-engine.exe' : $folder . 'seedcracker-engine';
    }
}
