#!/usr/bin/env bash
# packs the plugin, ready to unzip into Mammoth's plugins/ folder: dist/SeedCracker-<version>.zip
# the engine must be built first, in bin/ (engine/build.sh)
set -euo pipefail
root="$(cd "$(dirname "$0")/.." && pwd)"
version="$(sed -n 's/^version: *//p' "$root/plugin.yml")"
[ -f "$root/bin/seedcracker-engine.exe" ] || { echo "bin/seedcracker-engine.exe is missing, run engine/build.sh" >&2; exit 1; }

stage="$(mktemp -d)"
trap 'rm -rf "$stage"' EXIT
mkdir "$stage/SeedCracker"
cp -R "$root/plugin.yml" "$root/src" "$root/bin" "$root/LICENSE" "$root/COPYING" "$root/README.md" "$stage/SeedCracker/"
mkdir -p "$root/dist"
rm -f "$root/dist/SeedCracker-$version.zip"
(cd "$stage" && zip -qr "$root/dist/SeedCracker-$version.zip" SeedCracker)
echo "dist/SeedCracker-$version.zip"
