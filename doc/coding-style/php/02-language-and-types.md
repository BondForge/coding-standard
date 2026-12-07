# 02. Language and Types

Target: modern PHP (`bf-core` runs 8.6). Use current language features; do not write for older versions.

## Files and classes

- Every PHP file declares `declare(strict_types=1);`. `[fixer]` `bf-core` has no exceptions.
- Classes are `final` by default. `[convention]` About 750 of 880 concrete classes in `bf-core` are `final`. It is not strictly enforced, because some classes cannot be final and still be tested. Use `final` **unless the class must be extended in a test** (to build a test double, for example). Leave a class open only when:
  - a test has to extend it, and the test says so;
  - Doctrine needs to proxy it (**entities are not final**);
  - it is deliberately an extension point, in which case say so in its docblock;
  - it is an abstract base.
  Prefer an interface and a hand-written double over opening a class, where that is practical.
- `final readonly class` for value objects, DTOs and other immutable data.
- Abstract classes are prefixed `Abstract` (`AbstractRulesEngine`), unless the name is already a clear role (`BondAppEvent`, `RexIntegrationException`).
- Do not add `final` to methods inside a final class. `[analysis]`
- Do not write empty overriding methods.

## Constructors and properties

- Use constructor property promotion. Add `readonly` unless the property must change.
- Constructors establish invariants. Alternative creation paths are named static factories (`fromSeconds()`, `forAgency()`); that is the only acceptable use of `static` for behaviour.
- Avoid hidden state: no static properties holding mutable state, no service location.

```php
final class AttachmentDownloadController extends AbstractController
{
    public function __construct(
        private readonly FileStorage $fileStorage,
    )
    {
    }
}
```

## Types

- Declare parameter, return and property types on everything. `[analysis]` PHPStan runs at level 6 and Psalm at error level 4, both with baselines.
- Nullable types are written `?Bond`, or `Bond|null` only inside a union. Implicit nullable parameters (`Bond $b = null`) are forbidden; Rector's `ExplicitNullableParamTypeRector` enforces it.
- Avoid `mixed`. It exists in `bf-core` (mostly at framework boundaries); a new `mixed` needs a reason.
- Avoid bare `array` in a public signature. Describe it in a docblock (see below) or replace it with a DTO or value object.
- Use `static` as the return type for fluent setters on entities (`public function setName(string $name) : static`).
- Prefer `\DateTimeImmutable`. Use mutable `\DateTime` **only when you must manipulate a date** (`modify()`, `setDate()`, `setTime()` and similar), and keep it local: convert back to an immutable value before it leaves the method or crosses a boundary. `\DateTime` appears in about 40 places in `bf-core`, mostly forms.
- Prefer `Symfony\Component\Uid` types (`Ulid`, `Uuid`) for identifiers exposed outside the application.

## Constants

- Declare constants **with a type**: `private const array INLINE_MIME_TYPES = [...]`, `public const string NAME = 'bond.status_changed'`. About 410 typed constants versus 90 untyped in `bf-core`; new code is typed.
- Constants are `private` unless part of a public contract. If a value is public contract, put it on an interface or an enum.
- Constants and enum cases are `UPPER_SNAKE_CASE`.
- No magic numbers or opaque string literals. `[analysis]` PHPMND runs over `src/` and `tests/` in CI. Use `Response::HTTP_UNPROCESSABLE_ENTITY`, not `422`; a named constant, not `30`. `0` and `1` are tolerated.
- Deploy-time values (timeouts, thresholds) come from Symfony parameters or environment variables and are injected. They are not literals in code.

## Enums

- Use enums instead of constant bags or string literals that represent a closed set.
- Enums live in `src/Enum/`, grouped by feature in subdirectories (`Enum/Bond/BondStatus`).
- Backed enums are written `enum Name : string`.
- Never show a user an enum's `->name` or `->value`. Give the enum a `label()` (and `description()` where the choice has consequences) and use it for both the form and the display.

```php
enum AttributeTypeTypeEnum : string implements ModelEnumInterface
{
    case TEXT     = 'text';
    case US_STATE = 'us_state';

    public function label() : string
    {
        return match ($this) {
            self::TEXT     => 'Text',
            self::US_STATE => 'US state',
        };
    }
}
```

User-facing labels are translation keys in new code; see [04](04-application-conventions.md#translations).

## Control flow

- Prefer early returns and guard clauses; avoid deep nesting. `[convention]`
- Avoid `else`. About 36 remain in 1,090 files. `no_useless_else` removes the pointless ones. `[fixer]`
- `match` is preferred over `switch` (109 uses against 3). Use `match` with an enum and no `default` so that a new case is a static-analysis error rather than a silent fall-through.
- Avoid nested loops. Extract the inner loop to a method or use a query.
- Use `??`, `?->` and arrow functions freely.
- **Ternary operators are fine. Do not nest them.** A ternary chooses between two values; a second `?` inside either branch (parenthesised or not) is a `match`, an `if`/`elseif`, or a named intermediate variable. The short form `?:` is fine for a simple default. `[convention]`

```php
$label = $bond->isClosed() ? 'Closed' : 'Open';

$label = match (true) {
    $bond->isClosed()  => 'Closed',
    $bond->isSettled() => 'Settled',
    default            => 'Open',
};
```
- Avoid `empty()`; test what you mean (`=== []`, `=== ''`, `=== null`).
- Strict comparison (`===`, `!==`) unless there is a stated reason.

## Errors and exceptions

- Fail fast. Throw a specific exception; never return a half-valid object.
- Domain exceptions live in `src/Exception/` and are named for the condition, with the `Exception` suffix (`IdempotencyKeyReusedException`). Integration families sit in a subdirectory and share an abstract base (`Exception/Rex/RexIntegrationException`).
- Never swallow an exception. Handle it and convert it to a domain or API error, or rethrow. An intentionally empty `catch` needs a comment saying why. `[analysis]`
- Catch the narrowest type you can handle. Catching `\Throwable` is for boundaries (controllers, listeners, console commands) that convert to a response or log and rethrow.
- Do not expose internal exception messages to API clients.

## Docblocks

Native types carry the contract; docblocks add only what the type system cannot say.

- **Needed:** array shapes and generics (`@param array<string, int>`, `@return iterable<string, array{int, string}>`), `class-string<T>`, `@extends ServiceEntityRepository<Entity>`, `@throws` for checked-style domain exceptions.
- **Not needed:** a docblock that repeats the native type (`@param int $id` on `int $id`).
- Use `int`, `bool`, `float`, `string` in docblocks, never `integer`, `boolean`, `double`. `[fixer]`
- No name after `@var` on a property. `[fixer]`
- A class docblock states the *purpose and the rule it protects*, not the file's contents. Method docblocks explain *why* or a non-obvious contract.

## Comments

- Explain **why**, not what. If a comment restates the line below it, delete it.
- Reference the ticket where a rule or workaround traces to one: `(#1148)`. This is common in `bf-core` (about 800 references) and is how a later reader finds the decision.
- A `TODO` needs an issue number. There is currently one in the whole codebase; keep it that way.
- Remove debug output (`var_dump`, `dump`, `dd`) before committing.
