# Automatic Multi-Module Sync Guide

Every admin save automatically triggers `nd_sync_on_module_change()`:

1. Local JSON update commits atomically in `storage/*.json`.
2. Clean public snapshot exports to `data/releases/v<N>/<module>.json` + `data/manifest.json` (plus `data/bca/` for backwards compatibility).
3. Job is queued in `storage/sync_queue.json` with coalescing for rapid edits.
4. Background worker (`sync/worker.php`) uploads **only changed files** via Explicit FTPS, verifies sizes, publishes `data/manifest.json` last, verifies read-back, then sends the signed webhook.
5. Connected browsers receive the push immediately (or via 30s polling fallback).

*(ગુજરાતી: એડમિન પેનલમાં કંઈ પણ સેવ કરો એટલે આપમેળે ફક્ત બદલાયેલી ફાઈલો લાઈવ વેબસાઈટ પર અપલોડ થાય છે. ઈન્ટરનેટ બંધ હોય તો ડેટા લોકલ સેવ રહે છે અને ઈન્ટરનેટ આવતા જ ફરી અપલોડ થાય છે.)*

## Covered Modules
`home`, `bca`, `nursing`, `faculty`, `principal`, `activities`, `notices`, `settings`.
