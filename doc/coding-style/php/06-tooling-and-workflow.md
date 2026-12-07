# 06. Tooling and Workflow

## Tools and what they own

| Tool | Owns | Config in `bf-core` | CI gate |
|---|---|---|---|
| `php-cs-fixer` | Formatting | `.php-cs-fixer.dist.php` → shared `.php-cs-fixer.bondforge.php` | Yes (`check`) |
| PHPStan | Types, level 6 | `phpstan.dist.neon`, baseline in `reports/phpstan/` | Local before a PR |
| Psalm | Types and unused code, error level 4 | `psalm.xml`, baseline in `reports/psalm-baseline.xml` | Local before a PR; health workflow |
| PHPMD | Design smells | `rulesets.xml`, `phpmd.baseline.xml` | Yes |
| PHPMND | Magic numbers | `composer lint:phpmnd` | Yes |
| Rector | Safe automated refactors | `rector.php` (dead-code set plus two rules) | No |
| PHPUnit | Behaviour | `phpunit.xml.dist` | Yes |
| ESLint, Vitest, axe | Front end | `eslint.config.js`, `vitest.config.mjs` | Yes |
| Twig and YAML linters | Templates and config | `bin/console lint:twig`, `lint:yaml` | Yes |
| `php -l`, `composer validate --strict` | Syntax, manifest | | Yes |

PHP_CodeSniffer (`phpcs.xml`) is present but is not a gate; `php-cs-fixer` decides formatting. See [08](08-open-questions.md).

## Rules for tools

- Do not change a tool's strictness level or a baseline without approval.
- A baseline records existing debt; it is not permission to add to it. Fix new findings rather than baselining them.
- Do not suppress a finding with an annotation without a comment that says why.
- Rector runs in dry-run first, and its output is reviewed like any other change.

## Commands

```bash
vendor/bin/php-cs-fixer fix              # format
vendor/bin/php-cs-fixer check            # what CI runs
vendor/bin/phpstan analyse
composer lint:psalm
composer lint:phpmd
composer lint:phpmnd
vendor/bin/rector process --dry-run
composer tests:all
composer quality:suite                   # lint:all, psalm, tests, phpmd, phpmnd
yarn run build                           # after any assets/js or assets/styles change
yarn lint:js && yarn test
```

Run the formatter, static analysis and the test suite before opening a pull request. Nothing is finished until they pass.

## Git

- **Conventional Commits.** Subject `type(scope): summary` with `feat`, `fix`, `refactor`, `docs`, `test`, `chore` as the types; the scope names the area (`console`, `tenant`, `security`).
- Reference the ticket in the subject, in parentheses: `fix(tenant): run every scope-reset step even when one throws (#1267)`.
- One logical change per commit. Small increments.
- Branch from `main`, rebase before opening the pull request.
- Never commit secrets (`.gitleaks.toml` runs in CI), `vendor/`, or generated caches.

## Pull requests

The repository template (`.github/pull_request_template.md`) is mandatory; do not replace it. It requires:

- a summary and rationale, with related issues;
- the type of change;
- a checklist: public contract defined via an interface where applicable; tests added and `composer tests:all` green; static analysis and linters green; no magic numbers; no unplanned widening of a public contract; a migration for persistence changes; API errors mapped to JSend with a Sentry correlation id; no secrets and no PII in logs; documentation updated.

Do not tick a box you did not verify. If a box does not apply, say so.

## Scope discipline

- Do what was asked. Record adjacent work as a follow-up issue instead of starting it.
- Ask before deleting code, placeholders or scaffolding.
- Verify before you claim. Confirm a route exists with `bin/console debug:router`, not from the OpenAPI document, and cite `file:line`.
- Read the whole issue and its comments before analysing it; decisions are often settled in the comments.
