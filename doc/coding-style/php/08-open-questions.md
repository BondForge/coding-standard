# 08. Open Questions

Places where the written `bf-core` guidance, its configuration and its code disagree, and where a decision is still needed. Each entry records what the standard currently says and why, and what decision is needed. Until an owner decides, follow the **Standard says** column.

Counts were taken from `bf-core` in December 2026 and will drift.

| # | Topic | Written guidance | Actual practice | Standard says | Decision needed |
|---|---|---|---|---|---|
| 1 | PHP_CodeSniffer | `phpcs.xml` and `phpcs.dist.xml` carry a large PEAR and Squiz ruleset | Not a CI gate; some rules conflict with the fixer (for example Allman versus PEAR brace rules) | `php-cs-fixer` is authoritative | Remove the phpcs files or give them a defined role |
| 2 | Layered examples and DDD | `bf-core` Appendix A of `guidelines.md` shows `App\Domain\…`, `App\Application\…`, `App\Infrastructure\…`, while `CLAUDE.md` and `symfony_conventions.md` forbid a DDD layout | `bf-core` code has no DDD layout; Rex does. `bf-core` is planned to move to Hexagonal | Both are valid profiles; the project declares one ([09](09-architecture-profiles.md)). The appendix examples describe the Hexagonal profile, not the current `bf-core` layout | Reword `bf-core`'s guidance from "no DDD" to "Symfony profile until the migration starts", label the appendix as Hexagonal, and record the migration plan and per-context status |
| 3 | Repository contracts | `guidelines.md` §3 says repository interfaces live in the domain layer | Repositories are concrete `final` classes extending `ServiceEntityRepository`; `Repository/Contract/` exists for a few | Interface optional with a single Doctrine implementation | Confirm "optional" |
| 4 | Final newline | `.editorconfig`: `insert_final_newline = false` | PSR-12 via the fixer adds one | Single trailing newline | Correct `.editorconfig` |
| 5 | Static analysis levels | PHPStan level 6, Psalm level 4, both with large baselines | PHPStan and Psalm are not run in `main.yml`; a separate Psalm health workflow gates a minimum score | Must pass before a PR | Decide whether either becomes a CI gate and whether to raise a level |
| 6 | Test group tagging | Groups drive `test:unit`, `test:integration`, `test:api` | About 480 of 660 test classes carry a group; about 180 do not | Tag every class | Add a test that fails on an untagged class |
| 7 | Profile declaration | Rex and `bf-core` state their architecture in prose in different files | No machine-readable or standard-named declaration | Each project states its profile in `AGENTS.md` | Agree one wording and location (for example a line in `AGENTS.md`) so agents can find it |
| 8 | Hexagonal tooling | Rex enforces boundaries with `mago` guard rules and a fitness test; `bf-core` uses PHPStan, Psalm, PHPMD and the CS fixer | Different linters | Fixer and per-project tools are authoritative in their own repository | Decide whether the boundary check becomes a shared tool when `bf-core` migrates |

## How to resolve an entry

Decide, update the relevant document and the tool configuration in the same change, then delete the row. If the decision is to keep a divergence, move it into the relevant document as a stated rule so it is no longer open.

## Known cleanup

Decided rules that existing code does not yet meet. These are not open questions: the standard is settled and the code owes the work. Each is a separate change, not part of feature work.

| Item | Rule | Where the debt is |
|---|---|---|
| `Interface` suffix | Never used on interfaces ([03](03-naming-and-structure.md)) | 28 of 106 interfaces in `bf-core`, mainly `Repository/Esign/Contract/` and `Enum/Contract/` |
| Trait names | Capability or adjective ([03](03-naming-and-structure.md)) | `HashChainedTrait`, `PersonTrait` in `bf-core` |
| Test-name guidance | Test methods are always camelCase ([05](05-testing.md)) | `bf-core` `.agent_context/guidelines.md` §6 still recommends `method_underTest_expectedBehavior_givenContext` |
| Constructor alignment | SHOULD be aligned, to become MUST ([01](01-formatting.md)) | Needs a fixer rule or equivalent before it can be enforced |
| Final classes | `final` unless a test must extend the class ([02](02-language-and-types.md)) | 126 non-final classes in `bf-core`, most of them entities; the rest should be checked for a real reason |
| Mutable dates | `\DateTime` only for date manipulation ([02](02-language-and-types.md)) | About 40 uses in `bf-core`, mostly forms |
