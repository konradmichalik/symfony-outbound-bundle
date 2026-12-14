# Contributing

Thanks for considering a contribution to the Symfony outbound bundle. This page lists the commands you need.

## Requirements

- PHP 8.2 or higher
- [Composer](https://getcomposer.org/)

## Preparation

```bash
git clone git@github.com:konradmichalik/symfony-outbound-bundle.git
cd symfony-outbound-bundle
composer install
```

## Run linters

```bash
composer lint   # Composer normalize, EditorConfig, PHP CS Fixer
composer fix    # apply all three
```

PHP CS Fixer also writes the license header of new files.

## Run static code analysis

```bash
composer sca    # PHPStan at level max
```

## Run migrations

```bash
composer migration:rector -- --dry-run   # Rector code migration to the lowest supported PHP version
```

## Run tests

```bash
composer test            # PHPUnit, no coverage
composer test:coverage   # needs Xdebug or PCOV
```

The functional tests boot a small Symfony kernel from `tests/Functional/App/`. PHPUnit fails on warnings and risky tests. The lowest-dependency CI jobs allow risky tests.

## Submit a pull request

1. Create a branch from `main`.
1. Commit with `<type>: <description>`, where the type is one of `feat`, `fix`, `refactor`, `docs`, `test`, `chore`, `perf`, `ci`. One commit per logical change.
1. Open the pull request against `main`.

GitHub Actions runs PHPUnit on PHP 8.2 with the lowest dependencies, on PHP 8.4 with the lowest dependencies and Symfony 8.1, and on PHP 8.2 to 8.5 with the highest ones (`.github/workflows/tests.yml`). It also runs CGL, a security workflow and the documentation check on every pull request, and OpenSSF Scorecard on `main`.

When behaviour changes, update the affected documentation in the same pull request.
