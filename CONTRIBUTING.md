# Contributing

## Local setup

```bash
git clone git@github.com:konradmichalik/symfony-outbound-bundle.git
cd symfony-outbound-bundle
composer install
```

## Tests

```bash
vendor/bin/phpunit
```

The functional tests boot a small Symfony kernel from `tests/Functional/App/`. CI runs the suite on PHP 8.2 with the lowest dependencies and on PHP 8.2 to 8.5 with the highest ones, see `.github/workflows/tests.yml`.

## Commits

Commit messages follow conventional commits: `<type>: <description>`, with `feat`, `fix`, `refactor`, `docs`, `test`, `chore`, `perf` or `ci`. One commit per logical change.

## Pull requests

Open a pull request against `main`. The CI workflow has to pass before it is merged.
