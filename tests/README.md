# tests/ — deterministic tests of the AI-Bridge module

Zero-dependency tests (no PHPUnit, no DB, no Dolibarr bootstrap): plain PHP scripts,
runnable anywhere with `php`. Each script exits 0 on pass, 1 on fail, and prints a
readable report. Run them before every commit of the module.

| Script | What it guarantees |
|---|---|
| `lang_keys_test.php` | Every `langs/<locale>/*.lang` defines the SAME keys as `en_US`: no missing keys (users would see English), no dead/renamed keys, no duplicated keys, and identical placeholders (`%s`, `%d`, `%1$s`, `{1}`) per key. Born after a real typo (`AIBridgeDefSourceShowing` vs `AIBridgeDefSourceSetting`, it_IT) shipped unnoticed. |

## Usage

```sh
php tests/lang_keys_test.php                # test this module
php tests/lang_keys_test.php ../ticketplus  # test ANY other Dolibarr module (same script, no edit)
```

The script auto-discovers every `*.lang` group under `langs/`, so it also fits modules
with several lang files per locale.

## Reusing in other Imasdeweb modules

Copy this `tests/` directory into the target module: the script resolves the module root
from its own location (`dirname(__DIR__)`), or takes it as first argument. No modification
needed. (First run on a legacy module usually reports real accumulated drift — ticketplus
day one: 33 errors. Fix them in that module's repo, then the test keeps it honest.)

## Conventions

- One concern per script, deterministic (no network, no time-dependence).
- English, GPL-3 header, same as the rest of the module.
- `WARNING` lines never fail the run; `FAIL` lines do.
