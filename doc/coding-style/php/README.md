# BondForge PHP Coding Style

The coding style for BondForge PHP projects, written so that an engineer or a coding agent can follow it without reading the codebase first.

**Source of truth.** These documents were derived from `bf-core` (PHP 8.6, Symfony 8.1, Doctrine ORM 3) in December 2026: its `.agent_context/` guidelines, its linter and static-analysis configuration, and a survey of its roughly 1,090 source files and 4,000 test methods. Where the written guidelines and the code disagree, the code and the tooling are recorded as the current practice and the disagreement is listed in [08-open-questions.md](08-open-questions.md) for an owner decision.

## How to use this series

| If you are… | Read |
|---|---|
| An agent about to write PHP | [07-agent-checklist.md](07-agent-checklist.md) first, then the document for the area you are touching |
| A human new to the codebase | 01 to 06 in order |
| Reviewing a change | [07-agent-checklist.md](07-agent-checklist.md) and [06-tooling-and-workflow.md](06-tooling-and-workflow.md) |
| Deciding whether a rule is settled | [08-open-questions.md](08-open-questions.md) |

| Document | Covers |
|---|---|
| [01-formatting.md](01-formatting.md) | Layout rules enforced by `php-cs-fixer`: braces, spacing, alignment, imports, trailing commas |
| [02-language-and-types.md](02-language-and-types.md) | `strict_types`, `final`, `readonly`, typed constants, enums, nullability, docblocks, control flow |
| [03-naming-and-structure.md](03-naming-and-structure.md) | Directory layout, namespaces, interfaces and `Contract`, traits, events, exceptions |
| [04-application-conventions.md](04-application-conventions.md) | Controllers, services, entities, repositories, DTOs, events, errors, APIs, datetimes, translations |
| [05-testing.md](05-testing.md) | PHPUnit layout, groups, naming, data providers, doubles, database rules |
| [06-tooling-and-workflow.md](06-tooling-and-workflow.md) | Linters, static analysis, CI gates, commits, pull requests |
| [07-agent-checklist.md](07-agent-checklist.md) | One-page summary for agents and reviewers |
| [08-open-questions.md](08-open-questions.md) | Divergences between written guidance and practice, awaiting a decision |
| [09-architecture-profiles.md](09-architecture-profiles.md) | The two supported architectures (Symfony and Hexagonal), how a project declares one, and how to migrate. Read with 03 and 04 |

## Conventions used in these documents

**Requirement words.**

- **MUST** and **MUST NOT**: a requirement. Either a tool fails the build, or `bf-core` has no counter-examples.
- **SHOULD** and **SHOULD NOT**: the default. Deviate only with a reason a reviewer would accept.
- **MAY**: permitted, not preferred.

**Spelling.** Documentation and comments may use US or UK spelling. Be consistent within a document. Identifiers, API fields, translation keys and quoted strings are never respelled.

**Enforcement tags.** Each rule says how it is checked.

| Tag | Meaning |
|---|---|
| `[fixer]` | `php-cs-fixer` rewrites it or fails CI. Run the fixer; do not hand-format. |
| `[analysis]` | PHPStan, Psalm, PHPMD or PHPMND reports it. |
| `[test]` | A repository test fails on a violation. |
| `[convention]` | Followed in the codebase and reviewed by people. No tool checks it. |

**Architecture.** The standard supports two profiles, **Symfony** and **Hexagonal** DDD, and does not lock a project into either. `bf-core` and BondConnect API are on the Symfony profile today and are planned to move to Hexagonal, as Rex and Crimson Ledger API (Continental) already are. Layout and layering rules are in [09](09-architecture-profiles.md); everything else applies to both.

**Scope tags.** Most rules apply to every BondForge PHP project. Rules specific to `bf-core` (tenancy, JSend, Rex) are in [04-application-conventions.md](04-application-conventions.md) and marked **bf-core**. Another project adopting this standard should treat those as examples of the pattern, not requirements.

## Precedence

1. A project's own instructions (for `bf-core`, `AGENTS.md` and `.agent_context/`) override this series for that project.
2. The `php-cs-fixer` configuration in this repository (`.php-cs-fixer.bondforge.php`) overrides prose for anything mechanical. If this prose and the fixer disagree, the fixer is right; report the prose as a defect.
3. This series.
4. PSR-12, as modified by the fixer configuration.

## Applying the standard to a project

Install the shared fixer configuration (see the repository `README.md`), then:

```bash
vendor/bin/php-cs-fixer fix      # apply
vendor/bin/php-cs-fixer check    # verify, as CI does
```

`bf-core` passes `php-cs-fixer check` with zero findings across 1,806 files. A new project should reach the same state before adding code.

## Adding another language

Each language gets its own directory, `doc/coding-style/<language>/`, with the same shape: a README, formatting, language and types, naming and structure, application conventions, testing, tooling and workflow, an agent checklist, open questions and, where the language has more than one supported architecture, architecture profiles. Keep the enforcement tags and the requirement words identical so readers move between languages without relearning the notation.
