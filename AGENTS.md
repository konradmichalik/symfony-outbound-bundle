# AGENTS.md

Guidance for coding agents working in this repository.

## Project overview

PHP package `konradmichalik/symfony-outbound-bundle`. Symfony bundle for php-outbound: typed API interfaces as autowired services

- Namespace: `KonradMichalik\OutboundBundle\` (PSR-4, `src/`)
- Supported PHP versions: `require` in `composer.json`

## Structure

- `src/`: package code
- `tests/`: PHPUnit tests, mirror `src/`

## Development commands

```bash
composer install
composer lint                         # Composer, EditorConfig, PHP CS Fixer
composer fix                          # auto-fix
composer sca                          # PHPStan
composer migration:rector -- --dry-run   # Rector
composer test                         # PHPUnit, no coverage
composer test:coverage                # needs Xdebug or PCOV
```

PHPUnit fails on warnings, notices, deprecations and risky tests.

CI runs the reusable `tests-php` workflow on the PHP versions in `.github/workflows/tests.yml`, with highest and lowest dependencies, plus CGL, a security workflow and OpenSSF Scorecard.

## Code style and static analysis

- `declare(strict_types=1)` in every PHP file, `final readonly` where sensible
- PHP CS Fixer with `konradmichalik/php-cs-fixer-preset` (`.php-cs-fixer.php`). It generates the license header, run `composer fix:php`
- PHPStan at level `max` (`phpstan.neon`). Exceptions go below the marked line with a comment, a baseline is a last resort
- Rector migrates to the lowest supported PHP version (`rector.php`)

## Git workflow

- Branch from `main`, open a pull request
- Commit format: `<type>: <description>` with type one of `feat`, `fix`, `refactor`, `docs`, `test`, `chore`, `perf`, `ci`
- The type is mandatory on commits and on PR titles. `.github/workflows/pr-labels.yml` turns it into a label and `.github/release.yml` sorts the generated release notes by it. The scope `security` (`fix(security):`) marks a security fix, a `!` (`feat!:`) a breaking change
- No co-author trailers
