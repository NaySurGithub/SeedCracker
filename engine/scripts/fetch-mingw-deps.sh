#!/usr/bin/env bash
# unpacks the MSYS2 builds of zlib and openssl the Windows engine links, the versions Falcon pins
set -euo pipefail
root="$(cd "$(dirname "$0")/.." && pwd)/.deps/mingw64"
mirror=https://repo.msys2.org/mingw/mingw64
mkdir -p "$root/pkgs"
for package in mingw-w64-x86_64-openssl-4.1.0-1-any.pkg.tar.zst mingw-w64-x86_64-zlib-1.4-2-any.pkg.tar.zst; do
    [ -f "$root/pkgs/$package" ] || curl -sfL -o "$root/pkgs/$package" "$mirror/$package"
    tar --zstd -xf "$root/pkgs/$package" -C "$root"
done
