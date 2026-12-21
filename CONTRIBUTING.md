# Contributing

Thanks for helping. This library has one maintainer, so small, focused pull requests move fastest.

## Set up

```bash
git clone https://github.com/Neurotech-HQ/ghala-php-sdk.git
cd ghala-php-sdk
composer install
composer check
```

The tests run offline against a fake transport. To also send through the sandbox, set `GHALA_TEST_KEY` to a `ghala_test_` key. Never put a real key in code, a test, an issue or a log.

## Before you open a pull request

- Add or change a test for what you changed. A bug fix gets a test that fails without the fix.
- Run `composer check` (code style, static analysis, tests) and `composer validate --strict`. `composer fix` repairs style for you.
- Update the README if how the library is used changes, and add a line to `CHANGELOG.md`.
- If the API changed, run `python3 scripts/sync-spec.py path/to/openapi.yaml`, follow what it reports, and refresh the snapshot with `--write`. A new field is either typed on its model or listed under `raw_only` in `spec/operations.json`.
- A change that breaks existing code needs a note in `MIGRATION.md`.
- Keep docs and messages short and plain.

## Releasing

The maintainer bumps `Ghala::VERSION` and `CHANGELOG.md`, then pushes a tag such as `v0.1.1`. The release workflow checks the tag matches the version, runs the tests and creates the GitHub release. Packagist picks the tag up on its own.
