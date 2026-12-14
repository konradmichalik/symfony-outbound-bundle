# AGENTS.md

Guidance for coding agents working in this repository.

## Project overview

PHP package `konradmichalik/symfony-outbound-bundle`. Symfony bundle for php-outbound: typed API interfaces as autowired services

- Namespace: `KonradMichalik\OutboundBundle\` (PSR-4, `src/`)
- Supported PHP versions: `require` in `composer.json`

## Structure

- `src/`: package code
- `tests/`: PHPUnit tests, mirror `src/`; `tests/Functional/App/` is the kernel the functional tests boot
- `docs/`: usage documentation (usage, configuration, reference) on the repo-docs standard; `docs/.concepts/` holds the maintainer concept
- `CONTRIBUTING.md`: contributor commands and pull request rules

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

PHPUnit fails on warnings and risky tests, except in the lowest-dependency CI jobs, which allow risky tests.

CI runs PHPUnit in `.github/workflows/tests.yml` on a matrix of PHP versions, lowest and highest dependencies and Symfony 8.1, plus the reusable CGL, security, OpenSSF Scorecard and documentation workflows. `.github/workflows/docs-check.yml` runs check-docs and markdownlint on pull requests and pushes to `main`.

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
- When behaviour changes, update the affected documentation in the same pull request
