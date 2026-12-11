#!/usr/bin/env bash
# builds bin/seedcracker-engine.exe, the Windows engine the plugin starts
set -euo pipefail
here="$(cd "$(dirname "$0")" && pwd)"
"$here/scripts/fetch-mingw-deps.sh"
cmake -S "$here" -B "$here/build-windows" -G Ninja -DCMAKE_BUILD_TYPE=Release \
    -DCMAKE_TOOLCHAIN_FILE="$here/cmake/mingw-x64.cmake"
cmake --build "$here/build-windows" --target seedcracker-engine
mkdir -p "$here/../bin"
cp "$here/build-windows/seedcracker-engine.exe" "$here/../bin/"
echo "built bin/seedcracker-engine.exe"
