# 05. Testing

PHPUnit, with the Symfony and DAMA Doctrine Test bundles. Tests are part of the change, not a follow-up.

The layout and database rules below describe `bf-core` (Symfony profile). Rex (Hexagonal profile) mirrors `src` one to one, unit-tests Domain and Application with in-memory fakes and no kernel, and has its own database setup; see [09](09-architecture-profiles.md#tests). Naming, groups, data providers and the "failing test first" rule are common.

## Layout

Tests live under `tests/`, namespace `App\Tests\`, and mirror `src/`.

| Directory | Purpose |
|---|---|
| `tests/Unit/` | Pure logic with no database or kernel |
| `tests/Integration/` | Repositories, entities, services against the real database; base class `BondForgeIntegrationTestCase` |
| `tests/Functional/`, `tests/Controller/` | HTTP-level behaviour |
| `tests/Api/` | API contract tests (group `api`) |
| `tests/Smoke/` | Critical-path checks |
| `tests/Support/` | Reusable traits (`BuildsBalanceScenario`, `AuthenticatesWithJwt`) |
| `tests/Double/` | Hand-written test doubles |

## Classes and methods

- Test classes are `final` and end in `Test`. `[convention]`
- Test methods are **always camelCase** and start with `test`: `testExpectedStatusPasses`. Never `test_snake_case`, never `method_state_expected`. `[fixer]` (`php_unit_method_casing: camel_case`)
- The name says the behaviour and, where it matters, the condition: `testStatusMapsToTypedException`.
- `setUp() : void` builds the object under test. Keep it short.
- Use `#[Test]` attributes only where a method cannot start with `test`; the prefix is the default.

> The older `bf-core` guideline text recommends `method_underTest_expectedBehavior_givenContext`. That guidance is wrong and is to be removed ([08](08-open-questions.md#known-cleanup)). About 3,960 test methods are camelCase against 42 with underscores, and the fixer rewrites underscores.

## Groups

Tag every test class with a group attribute: `#[Group('unit')]`, `#[Group('integration')]` or `#[Group('api')]`. About 480 of 660 test classes are tagged today; tag new ones and any you touch. The suites `composer test:unit`, `test:integration` and `test:api` select by group. Other groups (`audit`, `functional`, `contract`, `a11y`, `idempotency_concurrency`) are for specific suites. The `a11y` group is excluded from the default run and executed explicitly.

## Data providers

- Use `#[DataProvider('name')]` (PHPUnit attributes), not `@dataProvider` annotations.
- A provider is a `public static function` returning `iterable`, with a docblock giving the array shape.
- `yield` with a descriptive string key so a failure names the case.

```php
/**
 * @return iterable<string, array{int, string, class-string<RexIntegrationException>}>
 */
public static function statusMappingProvider() : iterable
{
    yield 'validation failure' => [400, 'tenant_id is required.', RexRequestRejected::class];
    yield 'bad gateway'        => [502, 'Bad Gateway', RexServerError::class];
}
```

## Doubles

- Prefer real collaborators in integration tests. Keep doubles simple.
- `createMock()` / `createStub()` for unit tests. Use `createStub()` where nothing is asserted on the double; do not set expectations you do not check.
- Hand-written doubles go in `tests/Double/`; shared setup goes in a trait in `tests/Support/`. Do not repeat setup across files.

## Database

- Tests run against **PostgreSQL**, matching production, locally and in CI.
- Do **not** reintroduce SQLite, add platform-detection branches, or normalise away PostgreSQL behaviour to make a test pass on two engines. Assert the real value (a `NUMERIC` of `9.75` reads back as `9.7500`).
- Isolate state with fixtures and DAMA Doctrine Test Bundle transactions.
- Suite order is random (`executionOrder="random"`). A test must not depend on another.

## What to write

- **Every bug fix starts with a failing test**, then the fix, then green.
- New or modified code SHOULD reach 80% coverage. This is a per-pull-request expectation, not a repository gate.
- Security rules get tests (voters, tenant isolation, API error shapes).
- Translations with placeholders or plurals get a test that calls the translator for each locale.
- Structural rules that must not regress are enforced by tests (for example `DeltaTableDeleteScanTest`, `FrontendScriptHygieneTest`). Prefer a ratchet test to a convention when a rule has regressed before.
- Assertions use the specific method (`assertSame`, `assertCount`) rather than `assertTrue($a === $b)`.

## Running

```bash
composer tests:all          # load fixtures, then the full suite
composer test:unit
composer test:integration
vendor/bin/phpunit --filter testName
```

`tests:all` needs the test database reachable. If you change `phpunit.xml`, check whether `phpunit.xml.dist` needs the same change.
