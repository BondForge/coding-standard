# 06. Tooling and Workflow

## Toolchain

| Item | Setting | Where |
|---|---|---|
| .NET SDK | 10.0.0, `rollForward: latestMajor`, prereleases allowed | `global.json` |
| Language | C# 14 (the SDK default for .NET 10) | |
| Nullable, implicit usings | Enabled | each `.csproj` |
| App target frameworks | `net10.0`, `net10.0-android`, `net10.0-ios`, `net10.0-maccatalyst`, plus Windows on a Windows host | `BondForge.csproj` |
| Test framework | xUnit 2.9, Moq 4.20, coverlet | `BondForge.Tests.csproj` |
| Formatter, analyzers | **None configured** | see [08](08-open-questions.md) |

Do not change the SDK pin, a target framework or `ValidateXcodeVersion` without agreement; the project file's comments explain why each is as it is. Update those comments in the same change when you change the value.

## Commands

```bash
dotnet restore BondForge-Mobile.sln
dotnet build BondForge-Mobile.sln --no-restore
dotnet test BondForge.Tests/BondForge.Tests.csproj --no-build --verbosity normal
```

On a machine that cannot restore the iOS and Mac Catalyst packs (Linux, CI), restrict the app to `net10.0`. The property changes the restore graph, so pass it to **every** step:

```bash
dotnet restore BondForge.Tests/BondForge.Tests.csproj -p:BondForgeNetOnly=true
dotnet test    BondForge.Tests/BondForge.Tests.csproj --no-restore -p:BondForgeNetOnly=true
```

`README.md` carries a sample pre-commit hook that restores, builds and runs the tests; use it. Nothing is finished until the build and the tests pass.

## Continuous integration

`.github/workflows/dotnet.yml`, split by cost:

| Job | Runs on | When | Role |
|---|---|---|---|
| `test` (Test net10.0) | Linux | Every non-draft pull request and push to `main` | **The gate.** `[ci]` |
| `build-platforms` | macOS | Pushes to `main` and manual runs only | Catches platform-head breakage the Linux job cannot see |

- Draft pull requests skip CI; it runs when the PR is marked ready for review.
- A new push cancels an in-flight run for the same ref.
- macOS minutes are expensive. Do not move work to the macOS job without a reason. A change that touches platform code should be built on a real head locally, or dispatched manually from the Actions tab, before it is merged.
- The macOS job pins the .NET SDK, the MAUI workload version and the Xcode version together (iOS SDK 26.5, Xcode 26.5). Move them only as a set.

There is no format check, analyzer step or coverage step in CI today ([08](08-open-questions.md)).

## Dependencies

- A package reference is a `.csproj` change and therefore an escalation: raise it, do not add it unilaterally. This applies equally to a resilience or MVVM library.
- Versions are pinned exactly. Dependabot proposes updates; review each one, because MAUI, AndroidX and SQLitePCLRaw versions constrain one another (the biometric package comment in the project file records one such constraint).
- Do not reintroduce a package the project removed deliberately (`Plugin.Fingerprint`, `sqlite-net-pcl`); the comments in `BondForge.csproj` say why.

## Git

- **Conventional Commits.** Subject `type(scope): summary` or `type: summary`, with `feat`, `fix`, `docs`, `ci`, `chore`, `test`, `refactor`. About 37 of the last 40 commits follow it.
- Put the ticket in the subject: `fix: keep the session when the access token read fails after a process kill (#180)`. Feature tickets also carry their plan code: `EDIT-03: Idempotency-Key on defendant create (#171) (#174)`.
- One logical change per commit; small increments.
- Branch from `main`; open a pull request; do not push to `main` directly.
- Never commit secrets, signing material, `bin/`, `obj/` or user-specific files (`*.DotSettings.user`).

## Pull requests

- Describe the change, the problem it solves and the related issues.
- State what you ran: build, tests, and on which target.
- A change with UI states includes the states that are easy to miss: loading, empty, offline, failed, and screen-reader behaviour.
- `.github/pull_request_template.md` is currently a copy of the PHP project's template (it names Composer, PHPStan, Psalm, migrations and JSend). Fill in the parts that apply and say which do not; fixing the template is an open item ([08](08-open-questions.md)).
- Plans, specs and handoffs live under `doc/` (`doc/plans/`, `doc/specs/`, `doc/handoff/`). A non-trivial feature has a plan there before it has code, and the pull request links it.

## Scope discipline

- Do what was asked. Record adjacent work as a follow-up instead of starting it.
- Ask before deleting code, placeholders or scaffolding.
- Verify before you claim: check a route or a behaviour in the running code or a test, not in a plan, and cite `file:line`.
- Read the whole issue and its comments before analysing it.
