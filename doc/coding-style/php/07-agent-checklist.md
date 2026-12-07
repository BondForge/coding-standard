# 07. Agent and Reviewer Checklist

A compressed form of documents 01 to 06. When something here is unclear, the full document governs.

## Before writing

- [ ] Read the project's own instructions first (`AGENTS.md`, `.agent_context/`). They override this series.
- [ ] Find an existing class that does something similar and follow its shape.
- [ ] Check the placement table in [03](03-naming-and-structure.md). Do not create `src/Domain` or any new top-level layout.
- [ ] If you need a new service across a boundary, write the interface in a `Contract` namespace first.

## Every PHP file

- [ ] `declare(strict_types=1);`
- [ ] Class is `final` (unless it is an entity or a deliberate extension point); value objects and DTOs are `final readonly`.
- [ ] Constructor promotion, `readonly` where possible.
- [ ] Every parameter, return and property is typed. No new `mixed`, no bare `array` in a public signature.
- [ ] Typed constants (`private const array X`); no magic numbers or opaque strings.
- [ ] Enums rather than string or integer sets; user-facing text through `label()` and translations.
- [ ] `\DateTimeImmutable`; global classes written with a leading backslash.
- [ ] Early returns; no `else` unless it is clearer; `match` over `switch`; no nested loops without cause.
- [ ] Narrowest `catch`; no swallowed exceptions; no internal messages in responses.
- [ ] Comments explain why and cite the ticket. No debug output.

## Formatting (let the tool do it)

- [ ] Ran `vendor/bin/php-cs-fixer fix`.
- [ ] Function and method braces on their own line; ` : type` with a space before the colon.
- [ ] Trailing commas in multi-line arrays, arguments and parameters.

## Naming

- [ ] New interface: role noun in a `Contract` namespace, no `Interface` suffix, no `I` prefix.
- [ ] Implementation named for its mechanism (`S3FileStorage`), not `Default…`.
- [ ] New trait named as a capability (`Timestampable`).
- [ ] Event named for what happened; exception ends in `Exception`.

## Behaviour and safety

- [ ] Controller is thin; authorisation by voter; input validated at the boundary.
- [ ] No write in a GET or QUERY endpoint.
- [ ] Datetimes stored in UTC; conversion only at the boundary.
- [ ] No PII in logs. No secrets in the repository.
- [ ] **bf-core:** no new agency-membership requirement; no `tenant_id`; UI never calls `/api/v1/`; JSend envelopes.
- [ ] Schema change has a migration.
- [ ] Template or form change has translation keys in all five locales.
- [ ] Front-end change: no inline `<script>`; `yarn run build` run.

## Tests

- [ ] A bug fix has a failing test written first.
- [ ] Test class is `final`, tagged with a `#[Group]`, methods are `testCamelCase`.
- [ ] Data providers use `#[DataProvider]` and named `yield` cases.
- [ ] Database tests assert real PostgreSQL behaviour.

## Before reporting done

- [ ] `php-cs-fixer check`, static analysis and `composer tests:all` pass. State exactly what you ran and what you did not.
- [ ] Only what was asked is changed. Follow-ups are listed, not started.
- [ ] Any rule you could not follow is named in the pull request, with the reason.

## When in doubt

Follow the code that exists in the same directory, then ask. Do not guess at a security or tenancy rule.
