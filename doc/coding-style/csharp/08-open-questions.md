# 08. Open Questions

Gaps and disagreements found in the BondForge Mobile repository. Each entry records what the standard currently says and what decision is needed. Until an owner decides, follow the **Standard says** column.

Counts were taken in December 2026 and will drift.

| # | Topic | Found | Standard says | Decision needed |
|---|---|---|---|---|
| 1 | Formatter and analyzers | No `.editorconfig`, no `dotnet format` step, no analyzer configuration, nothing in CI | Rules in [01](01-formatting.md) and [02](02-language-and-types.md) are conventions | Add an `.editorconfig` encoding them, run `dotnet format --verify-no-changes` in the Linux CI job, then promote rules to a `[ci]` tag. This is the highest-value follow-up |
| 2 | Warnings as errors | `TreatWarningsAsErrors` unset, though `Nullable` is on | A new warning is a defect | Turn it on at least for nullable warnings, fixing the existing backlog first |
| 3 | Byte-order mark | 9 of 220 files start with a BOM (for example `MauiProgram.cs`) | No BOM in new files; leave existing ones | Strip them in one change and let `.editorconfig` (`charset = utf-8`) hold the line |
| 4 | `using` order | Inconsistent: 31 files start with `System`, 21 with `BondForge`; one file separates a group with a blank line mid-list | `System`, third party, project; alphabetical | Enforce via `.editorconfig` (`dotnet_sort_system_directives_first`, `dotnet_separate_import_directive_groups`) |
| 5 | Root namespace | `BondForge_Mobile`, from `RootNamespace`; the tests use `BondForge.Tests` | New projects use `BondForge.<Product>`; leave the app's root alone | Rename the app root, or accept it permanently |
| 6 | Stale resilience guidance | `.agent_context/guidelines.md` ends with "None of the above is implemented yet… no timeouts, no retries". `ResilienceHandler`, `ResilienceOptions` and `Idempotency-Key` handling now exist | [04](04-application-conventions.md#resilience-mobile) describes the implemented behaviour | Update the "Current state" section of the guidelines |
| 7 | Request timeout | `ResilienceOptions.RequestTimeout` defaults to 20 s; `DefendantListViewModel` and `DefendantViewPageViewModel` use their own 15 s values | Use the options class; no second constant | Pick one value and remove the duplicate |
| 8 | Pull request template | `.github/pull_request_template.md` is the PHP project's template (Composer, PHPStan, Psalm, JSend, migrations) | Fill in what applies and say which items do not | Replace it with a C# and MAUI checklist |
| 9 | Oversized ViewModels | `DefendantViewModel` (2,549 lines), `DefendantViewPageViewModel` (2,157), `DefendantListViewModel` (1,807) | Extract collaborators when adding to a class over about 500 lines | Schedule a split, or set a size limit |
| 10 | Sealed classes | 37 of about 130 classes are `sealed`; older ViewModels and services are open | New classes are `sealed` | Add the `CA1852` analyzer (type can be sealed) once item 1 is done |
| 11 | Test method names | About 940 of 1,313 follow `Method_State_Expected`; the rest are plain PascalCase | Prefer the underscore form in new tests | Pick one and enforce, or document both |
| 12 | ViewModel lifetime | Guidelines say `Transient` unless there is a reason; two ViewModels are `Singleton` (`AppShellViewModel`, `EnvironmentBadgeViewModel`), each with a comment | Transient by default; a singleton needs a comment | None, unless the guideline should also require the comment |
| 13 | MVVM library | ViewModels hand-write `INotifyPropertyChanged`, with about a dozen near-identical `if (_x != value)` setters | Hand-written | Adopt a source generator (CommunityToolkit.Mvvm) or keep the pattern; a package decision |
| 14 | `Frame` and `Border` | 12 `Border`, 4 `Frame` in views | Prefer `Border` | Migrate the four `Frame`s |
| 15 | Logging | No `ILogger` usage; 17 `Debug.WriteLine` calls beside Sentry | Sentry for diagnostics, `Debug.WriteLine` only for developer traces | Introduce `ILogger` with a Sentry sink, or document the current split |
| 16 | Interface naming across languages | PHP forbids an `Interface` suffix and an `I` prefix; C# requires the `I` prefix | Each language follows its own norm | None; recorded so nobody "fixes" one to match the other |
| 17 | Spelling | Mixed (`normalized`, `behavior`, `Colour`) in comments and docs | Follow the surrounding file; identifiers match the framework (`Color`) | Set a house spelling for comments and documentation |

## How to resolve an entry

Decide, update the relevant document and any tool configuration in the same change, then delete the row. If the decision is to keep a divergence, move it into the relevant document as a stated rule so it is no longer open.
