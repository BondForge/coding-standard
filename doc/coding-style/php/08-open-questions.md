# 08. Open Questions

Places where the written `bf-core` guidance, its configuration and its code disagree. Each entry records what the standard currently says and why, and what decision is needed. Until an owner decides, follow the **Standard says** column.

Counts were taken from `bf-core` in December 2026 and will drift.

| # | Topic | Written guidance | Actual practice | Standard says | Decision needed |
|---|---|---|---|---|---|
| 1 | Test method names | `method_underTest_expectedBehavior_givenContext` (`.agent_context/guidelines.md` §6) | About 3,960 camelCase `test…` methods, 42 with underscores; the fixer enforces camelCase | camelCase `testSomething` | Delete the underscore guidance, or change the fixer rule |
| 2 | `Interface` suffix | Forbidden on new interfaces | 28 of 106 interfaces still carry it | Forbid on new; migrate when touched | Whether to schedule a mass rename |
| 3 | Trait naming | Capability or adjective (`Timestampable`), never an action | `HashChainedTrait`, `PersonTrait`, `TimestampableTrait` (the last is a vendor trait) | New traits use capability names; `Trait` suffix undecided | Is a `Trait` suffix acceptable alongside a capability name? |
| 4 | Yoda conditions | `phpcs.xml` disallows them (warning) | Fixer leaves them alone in either direction; code is about 99% non-Yoda | Accepted, not required; write the variable left | Retire `phpcs.xml`'s rule, or retire PHP_CodeSniffer |
| 5 | PHP_CodeSniffer | `phpcs.xml` and `phpcs.dist.xml` carry a large PEAR and Squiz ruleset | Not a CI gate; some rules conflict with the fixer (for example Allman versus PEAR brace rules) | `php-cs-fixer` is authoritative | Remove the phpcs files or give them a defined role |
| 6 | Final classes | "`final` by default" | 126 non-final classes, of which most are entities (required) | `final` unless entity, base, or documented extension point | Add a Psalm or Rector check? Psalm's `ClassMustBeFinal` is currently suppressed |
| 7 | Layered examples and DDD | `bf-core` Appendix A of `guidelines.md` shows `App\Domain\…`, `App\Application\…`, `App\Infrastructure\…`, while `CLAUDE.md` and `symfony_conventions.md` forbid a DDD layout | `bf-core` code has no DDD layout; Rex does. `bf-core` is planned to move to Hexagonal | Both are valid profiles; the project declares one ([09](09-architecture-profiles.md)). The appendix examples describe the Hexagonal profile, not the current `bf-core` layout | Reword `bf-core`'s guidance from "no DDD" to "Symfony profile until the migration starts", label the appendix as Hexagonal, and record the migration plan and per-context status |
| 8 | Repository contracts | `guidelines.md` §3 says repository interfaces live in the domain layer | Repositories are concrete `final` classes extending `ServiceEntityRepository`; `Repository/Contract/` exists for a few | Interface optional with a single Doctrine implementation | Confirm "optional" |
| 9 | Line length | `.editorconfig` 120 | About 1,200 lines exceed it; nothing enforces it | Soft limit 120 | Enforce, or document as advisory |
| 10 | Final newline | `.editorconfig`: `insert_final_newline = false` | PSR-12 via the fixer adds one | Single trailing newline | Correct `.editorconfig` |
| 11 | Static analysis levels | PHPStan level 6, Psalm level 4, both with large baselines | PHPStan and Psalm are not run in `main.yml`; a separate Psalm health workflow gates a minimum score | Must pass before a PR | Decide whether either becomes a CI gate and whether to raise a level |
| 12 | Test group tagging | Groups drive `test:unit`, `test:integration`, `test:api` | About 480 of 660 test classes carry a group; about 180 do not | Tag every class | Add a test that fails on an untagged class |
| 13 | `new \DateTime()` | Prefer immutable | About 40 mutable uses, mostly forms | `\DateTimeImmutable` | Whether to migrate the forms |
| 14 | Constructor parameter alignment | Not specified | Frequently aligned by type; not enforced | Either accepted | Pick one and add a fixer rule, or leave alone |
| 15 | Spelling | Not specified | Mixed (`behavior`, `Customising`) | Follow the surrounding file; US spelling in user-facing product copy where the audience is American, otherwise match the document | Set a house spelling for code comments and documentation |
| 16 | Profile declaration | Rex and `bf-core` state their architecture in prose in different files | No machine-readable or standard-named declaration | Each project states its profile in `AGENTS.md` | Agree one wording and location (for example a line in `AGENTS.md`) so agents can find it |
| 17 | Hexagonal tooling | Rex enforces boundaries with `mago` guard rules and a fitness test; `bf-core` uses PHPStan, Psalm, PHPMD and the CS fixer | Different linters, and Rex's `mago.toml` sets a `yoda-conditions` rule that should be reconciled with the fixer's "either form" setting | Fixer and per-project tools are authoritative in their own repository | Decide whether the boundary check becomes a shared tool when `bf-core` migrates, and whether Yoda handling should be one rule |

## How to resolve an entry

Decide, update the relevant document and the tool configuration in the same change, then delete the row. If the decision is to keep a divergence, move it into the relevant document as a stated rule so it is no longer open.
