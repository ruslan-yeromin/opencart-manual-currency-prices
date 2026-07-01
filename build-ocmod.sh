#!/usr/bin/env bash
# Сборка установочного пакета для прода: upload/ + install.xml -> dist/currency_module.ocmod.zip
set -euo pipefail
HERE="$(cd "$(dirname "$0")" && pwd)"
BUILD="$HERE/dist/build"
OUT="$HERE/dist/currency_module.ocmod.zip"

rm -rf "$HERE/dist"
mkdir -p "$BUILD"
cp -r "$HERE/upload" "$BUILD/upload"
cp "$HERE/ocmod/currency_module.ocmod.xml" "$BUILD/install.xml"

WIN_SRC="$(wslpath -w "$BUILD")"
WIN_OUT="$(wslpath -w "$OUT")"

powershell.exe -NoProfile -Command "
\$ErrorActionPreference='Stop';
Add-Type -AssemblyName System.IO.Compression.FileSystem;
\$src='$WIN_SRC'; \$out='$WIN_OUT';
if (Test-Path \$out) { Remove-Item \$out }
\$zip=[IO.Compression.ZipFile]::Open(\$out,'Create');
Get-ChildItem -Recurse -File \$src | ForEach-Object {
  \$rel=\$_.FullName.Substring(\$src.Length+1).Replace('\\','/');
  [IO.Compression.ZipFileExtensions]::CreateEntryFromFile(\$zip,\$_.FullName,\$rel) | Out-Null
};
\$zip.Dispose();
"
echo "[build] создан $OUT"
echo "[build] содержимое пакета:"
ENTRIES=$(powershell.exe -NoProfile -Command "\$ErrorActionPreference='Stop'; Add-Type -AssemblyName System.IO.Compression.FileSystem; [IO.Compression.ZipFile]::OpenRead('$WIN_OUT').Entries | ForEach-Object { \$_.FullName }" | tr -d '\r')
echo "$ENTRIES"
echo "$ENTRIES" | grep -q '^install.xml$' || { echo "[build] ОШИБКА: install.xml отсутствует в пакете"; exit 1; }
echo "$ENTRIES" | grep -q '^upload/' || { echo "[build] ОШИБКА: upload/ отсутствует в пакете"; exit 1; }
