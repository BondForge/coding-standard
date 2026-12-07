# 02. Language and Types

Target: the SDK pinned in `global.json` (.NET 10, C# 14). Use current language features; do not write for older versions.

## Project settings

- `Nullable` is **enabled** in every project, and `ImplicitUsings` too. `[compiler]`
- Warnings are not currently errors (`TreatWarningsAsErrors` is unset). Treat a new nullable or analyzer warning as a defect and fix it; do not add a suppression without a comment that says why. See [08](08-open-questions.md).

## Types

- **Nullability is part of the contract.** Declare `string?` only where null is a real state. A non-nullable reference type is never null; do not null-check it defensively. `[compiler]`
- Avoid the null-forgiving operator `!`. About a dozen remain in ViewModels, services and models, usually after a check the compiler cannot follow. A new one needs a comment saying why the value cannot be null.
- Models that mirror an API payload use nullable properties (`string? Name`) because the server may omit a field.
- Use `DateTimeOffset` for instants that cross the API boundary. `DateTime` with Newtonsoft silently converts an offset-bearing value to the device's zone and stamps `Kind = Local` (see the comment on `Bond.BondDate`).
- Money and amounts follow the API's representation; never use `double` for currency.

## Classes, records and immutability

- Classes are **`sealed` unless designed for inheritance**. About 37 classes are `sealed` today, mostly the newer ones; older ViewModels and services are open. New classes are `sealed`; make one inheritable only when something inherits from it, and say so in its XML doc.
- Use `record` for immutable data carried between layers (10 sealed records, for example `AccessTokenRead`). Records are `sealed`.
- Prefer `init` (51 uses) and `required` (23 uses) on configuration and value types. API models keep `{ get; set; }` because the JSON serializer populates them (137 properties).
- Mark fields `readonly` whenever they are assigned only in the constructor.
- Constructor injection with explicit parameters and `private readonly` fields. Primary constructors are not used in this codebase; do not introduce them without agreeing it first.
- `static` classes are for pure helpers (`UiThread`, `SentryDataScrubber`). Anything with state or collaborators is an instance registered in DI.

## Constants and magic values

- `const` for compile-time values, `static readonly` for the rest. **Both are PascalCase** (110 of 110): `RequestTimeout`, `UsPostalCode`, `PostalCodeMaxLength`. Not `UPPER_SNAKE`.
- Tunable values (timeouts, delays, limits) are named constants or a typed options class (`ResilienceOptions`), never inline numbers.
- User-visible strings that appear in more than one place, preference keys, header names and route fragments are named constants.
- Enums name closed sets. Give each member an XML doc line when its meaning is not obvious from the name (`ApiFailureKind`).

## Async

- Every `Task`-returning method is named `…Async` (273 of 273). `[convention]`
- Accept a `CancellationToken` on any operation that can take time or touch the network, and pass it through. Cancel on navigate-away. 156 usages today.
- Do not block on a task (`.Result`, `.Wait()`, `.GetAwaiter().GetResult()`). The only `.Result` calls in the source read a property of a different type (`SQLiteException.Result`) or a completed callback.
- **`async void` only for event handlers and command bodies**, because the framework requires it (12 uses). Such a method must not let an exception escape: wrap the body in `try`/`catch`, or immediately delegate to an `async Task` method that does (see `DefendantViewPageViewModel`). An unhandled exception in `async void` crashes the app.
- Library-style code does not use `ConfigureAwait(false)` by default (4 uses); UI code needs the captured context.
- `OperationCanceledException` is expected, not an error. Catch it separately and do not log or report it as a failure (42 such catches).

## Exceptions

- Use a specific exception type for a specific condition. Domain-level failures that the UI must branch on are modelled as data, not thrown across layers: `ApiFailure` with an `ApiFailureKind`, `LoginResult`.
- Custom exceptions end in `Exception` (`InvalidEnvironmentUrlException`) and live next to the code that throws them.
- Catch the narrowest type you can handle. About 105 `catch (Exception)` blocks exist, concentrated at UI and platform boundaries where nothing may escape; do not add one inside business logic.
- **Never swallow an exception silently.** An empty `catch` needs a comment saying why it is safe (the few that exist catch an expected `ObjectDisposedException` during teardown). Otherwise handle, convert, report or rethrow.
- Use `throw;`, never `throw ex;`.
- Use exception filters (`catch (SQLiteException ex) when (...)`) rather than catching and rethrowing.
- **Never render a raw exception message to a user.** Map to an `ApiFailure` and show its prepared copy.

## `var`, expressions and LINQ

- `var` when the type is obvious from the right-hand side (`var response = await ...`, `new X()`); an explicit type when it is not.
- Expression-bodied members for one-line methods and read-only properties; a block body for anything with a statement.
- Null handling: `??`, `??=`, `?.`, `is null` / `is not null` (not `== null`).
- String building: interpolation for messages; `string.Join` for lists.
- Use `StringComparison` / `CultureInfo.InvariantCulture` explicitly for anything that is parsed, compared or sent to an API. Display formatting uses the user's culture, with the currency convention made explicit (`UsdCulture`).
- Keep LINQ chains short and side-effect free. Materialise (`ToList()`) before iterating more than once.

## Time

- Store and send instants as UTC or `DateTimeOffset`. Convert to local time only for display.
- Use an injected clock in code that needs "now" and is tested, so tests control time. `TimeProvider` is the .NET type for it (`PendingCreate.Start` takes an optional `TimeProvider`, defaulting to `TimeProvider.System`). `DateTime.UtcNow` is acceptable in simple, untested code. Avoid `DateTime.Now`.

## Documentation comments

- Public and internal types and members carry `/// <summary>` when their purpose or contract is not obvious from the signature. The codebase has about 2,300 XML-doc lines.
- Explain **why**, the contract and the edge cases (timeouts, idempotency, thread affinity), not what the line does. If a comment restates the code, delete it.
- Use `<see cref="…"/>` and `<paramref name="…"/>` to link rather than naming types in prose.
- Reference the ticket that explains a rule or workaround: `(#146)`, `(EDIT-03, #171)`. About 180 such references exist; they are how a later reader finds the decision.
- A `TODO` needs a ticket. There is one in the whole codebase.
- Do not leave `Debug.WriteLine` for diagnostics that matter in production; see [04](04-application-conventions.md#logging-and-diagnostics).
