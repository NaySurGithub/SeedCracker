# SeedCracker

A [Mammoth](https://github.com/NaySurGithub/Mammoth) plugin that gets the seed of the world you play on and finds its structures and biomes,
from survival, without operator rights.

## How it works

1. **The seed.** Bedrock Dedicated Server (Windows 26.70.3) sends the real world seed to every player when they join,
   in `StartGamePacket → LevelSettings → seed`. SeedCracker reads it from that packet and saves it.
2. **The search.** The seed is all the vanilla world generator needs. `seedcracker-engine`, a small native program
   built on [Falcon](https://github.com/Falcon-MC/Falcon)'s 1:1 rewrite of the Bedrock generator, answers the same
   way the game's `/locate` does: the same structure placement, the same biome source.

It only works on worlds made by the vanilla generator, with their real seed.

## Commands

| Command | Description |
|---|---|
| `.seed` | The seed of the current world, or the last one saved |
| `.locate <structure>` | The nearest structure: `.locate trial_chamber`, `.locate village`, `.locate ancient_city` |
| `.locate <biome>` | The nearest biome: `.locate cherry_grove`; `.locate biome <name>` when a structure has the same name |

Names are forgiving: `trial_chamber`, `trial_chambers`, `minecraft:trial_chambers` and `trial` are the same.
Structures are searched in the dimension you are in.

Load the plugin **before** joining. If it is loaded while you are already in a world, the chat asks you to leave and
join again.

## Layout

```
plugin.yml                       plugin manifest
src/seedcracker/
  Main.php                       lifecycle, events, commands
  network/                       StartGamePacket parsing
  storage/                       seed.json persistence
  engine/                        the engine process, non-blocking
  locate/                        searches and name matching
engine/                          seedcracker-engine (C++, links Falcon's generator)
bin/                             the built engine, shipped with the plugin
tests/                           PHPUnit tests
```

## Building

The engine is a Windows program, so it runs beside the game on Windows and in Wine on macOS:

```sh
engine/build.sh     # cross-compiles bin/seedcracker-engine.exe with MinGW-w64; Falcon from ../Falcon, else GitHub
composer install
composer test
```

Install the plugin by copying this folder (with `bin/`) into Mammoth's `plugins/` folder. A ready engine is attached
to every [release](https://github.com/NaySurGithub/SeedCracker/releases).

## Releasing

Bump `version` in `plugin.yml`, then push a tag: `git tag v1.1.0 && git push origin v1.1.0`. The
[release workflow](.github/workflows/release.yml) builds the engine on Windows, runs the tests and publishes
`SeedCracker-<version>.zip`. `scripts/package.sh` makes the same zip locally after `engine/build.sh`.

## License

[GNU LGPL v3.0](LICENSE), like Mammoth and Falcon.
