#!/usr/bin/env bash
# Dev-деплой: копирует НАШИ файлы в сайт и кладёт OCMOD-файл в system/.
# Кастомный core клиента не трогает.
#
# ВАЖНО про OCMOD: OpenCart 3 при "Extensions -> Modifications -> Refresh" применяет
# модификации из ДВУХ источников (admin/controller/marketplace/modification.php::refresh):
#   1) glob(DIR_SYSTEM.'*.ocmod.xml')  — файлы system/*.ocmod.xml (dev-механизм)
#   2) таблица oc_modification         — то, что ставит Installer (прод-путь)
# Используем ТОЛЬКО источник (1) — кладём файл в system/. НЕ регистрируем в oc_modification,
# иначе Refresh применит модификацию ДВАЖДЫ (задвоенные поля/цены).
# Для прода пакет .ocmod.zip ставится через Installer и попадает в oc_modification —
# на прод-сайте файла system/*.ocmod.xml нет, поэтому дублей там не будет.
set -euo pipefail
SITE="/mnt/e/xampp/htdocs/janel.com.ua"
HERE="$(cd "$(dirname "$0")" && pwd)"

echo "[sync] копирую upload/ -> сайт"
cp -rv "$HERE/upload/." "$SITE/"

echo "[sync] копирую OCMOD -> system/ (единственный dev-источник)"
cp -v "$HERE/ocmod/currency_module.ocmod.xml" "$SITE/system/currency_module.ocmod.xml"

echo "[sync] ГОТОВО. Применить OCMOD: Extensions -> Modifications -> Refresh."
echo "[sync] ВНИМАНИЕ: не ставь при этом .ocmod.zip через Installer на этом же сайте —"
echo "[sync]           иначе модификация задвоится (файл в system/ + строка в oc_modification)."
