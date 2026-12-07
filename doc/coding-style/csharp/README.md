# BondForge C# Coding Style

The coding style for BondForge C# projects, written so that an engineer or a coding agent can follow it without reading the codebase first. It is the C# counterpart of [the PHP series](../php/README.md) and has the same shape.

**Source of truth.** Derived from the BondForge Mobile app (`mobile`: .NET 10, .NET MAUI, MVVM, Refit, SQLCipher) in December 2026: its `.agent_context/guidelines.md`, its project files and CI workflow, and a survey of 118 source files, 18 XAML views and 102 test files (about 1,300 tests). Where the written guidance and the code disagree, the code is recorded as current practice and the disagreement is listed in [08-open-questions.md](08-open-questions.md).

**Important difference from PHP.** The mobile repository has **no `.editorconfig`, no analyzer configuration and no formatter in CI**. The PHP standard is largely machine-enforced; this one is almost entirely `[convention]` today, recovered from consistent habits in the code. Adding an `.editorconfig` that encodes the rules in [01-formatting.md](01-formatting.md) is the first recommended follow-up ([08](08-open-questions.md), item 1).

## How to use this series

| If you are… | Read |
|---|---|
| An agent about to write C# | [07-agent-checklist.md](07-agent-checklist.md) first, then the document for the area you are touching |
| A human new to the codebase | 01 to 06 in order |
| Reviewing a change | [07-agent-checklist.md](07-agent-checklist.md) and [06-tooling-and-workflow.md](06-tooling-and-workflow.md) |
| Deciding whether a rule is settled | [08-open-questions.md](08-open-questions.md) |

| Document | Covers |
|---|---|
| [01-formatting.md](01-formatting.md) | Layout: braces, indentation, namespaces, usings, line length, file encoding |
| [02-language-and-types.md](02-language-and-types.md) | Nullability, `sealed`, records, `init`/`required`, async, exceptions, `var`, XML docs |
| [03-naming-and-structure.md](03-naming-and-structure.md) | Project and folder layout, namespaces, `I` interfaces, field and constant names |
| [04-application-conventions.md](04-application-conventions.md) | MVVM, dependency injection, XAML, API clients, resilience, offline data, privacy, accessibility |
| [05-testing.md](05-testing.md) | xUnit, naming, Moq, XAML and resource tests, what must be tested |
| [06-tooling-and-workflow.md](06-tooling-and-workflow.md) | SDK pinning, build and CI, commits, pull requests |
| [07-agent-checklist.md](07-agent-checklist.md) | One-page summary for agents and reviewers |
| [08-open-questions.md](08-open-questions.md) | Divergences and gaps awaiting a decision |

## Conventions used in these documents

**Requirement words.** **MUST** and **MUST NOT** are requirements (a tool or test fails, or the codebase has no counter-example). **SHOULD** is the default; deviate only with a reason a reviewer would accept. **MAY** is permitted, not preferred.

**Enforcement tags.**

| Tag | Meaning |
|---|---|
| `[compiler]` | The compiler or the nullable-reference-type analysis reports it |
| `[test]` | A repository test fails on a violation |
| `[ci]` | A CI job fails on a violation |
| `[convention]` | Followed in the codebase and checked by review only |

The PHP series also uses `[fixer]` and `[analysis]`. They have no C# equivalent yet because no formatter or analyzer is configured; they will appear here once [08](08-open-questions.md) item 1 is done. Requirement words and the other tags are identical across languages so readers move between series without relearning the notation.

**Scope.** Rules apply to every BondForge C# project unless marked **mobile**, which describes that app specifically (offline store, jail-lobby connectivity, MAUI). Other C# projects (for example the SDKs) should treat **mobile** rules as examples of the pattern.

## Precedence

1. The project's own instructions (for mobile, `.agent_context/guidelines.md`) override this series for that project.
2. Any `.editorconfig` or analyzer setting in the repository overrides prose for anything mechanical.
3. This series.
4. Microsoft's C# coding conventions, except where this series differs (notably Allman braces are shared; the `I` interface prefix is shared).

## Adding another language

Create `doc/coding-style/<language>/` with the same nine files. See the note at the end of [the PHP README](../php/README.md).
