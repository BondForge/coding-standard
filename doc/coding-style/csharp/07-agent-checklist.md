# 07. Agent and Reviewer Checklist

A compressed form of documents 01 to 06. When something here is unclear, the full document governs.

## Before writing

- [ ] Read the project's own instructions first (`.agent_context/guidelines.md`). They override this series.
- [ ] Find an existing class that does something similar and copy its shape.
- [ ] Place the file in the folder that matches its namespace ([03](03-naming-and-structure.md)). Do not create a new top-level folder.
- [ ] A new package, target framework or SDK change is an escalation. Ask.

## Every C# file

- [ ] File-scoped namespace matching the folder; `using`s above it, `System` first, none unused.
- [ ] Allman braces; 4 spaces; no tabs; LF; no BOM; newline at end.
- [ ] Explicit accessibility on everything; classes `sealed` unless built for inheritance.
- [ ] Nullable annotations are honest; no new `!` without a comment.
- [ ] Private fields `_camelCase`, constants and `static readonly` `PascalCase`, interfaces `I`-prefixed.
- [ ] No magic numbers: named constants or a typed options class.
- [ ] `DateTimeOffset`/UTC for instants; an injected clock where time is tested.
- [ ] XML docs explain why and the contract; tickets cited; no commented-out code.

## Async and errors

- [ ] `Task`-returning methods end in `Async` and take a `CancellationToken` where they can be slow.
- [ ] No `.Result`, `.Wait()` or `GetAwaiter().GetResult()`.
- [ ] `async void` only for an event handler or command body, with nothing able to escape.
- [ ] No empty `catch` without a reason; `throw;` not `throw ex;`; `OperationCanceledException` handled separately.
- [ ] No raw exception text shown to a user; failures mapped to `ApiFailure` kinds.

## MVVM and UI

- [ ] Code-behind only initialises, sets `BindingContext` and forwards lifecycle events.
- [ ] ViewModel implements `INotifyPropertyChanged`, raises dependent properties, marshals worker-thread updates through `UiThread.Run`, and is `IDisposable` if it subscribes.
- [ ] ViewModel and page registered in `MauiProgram` (`Transient` unless a comment says otherwise) and in the registration test.
- [ ] `x:DataType` set; colours from theme tokens with `AppThemeBinding`; no hard-coded colours; `Border` rather than `Frame`.
- [ ] Interactive controls at least 48 dp; contrast passes in light and dark; meaningful controls have semantic descriptions; state never conveyed by colour alone.
- [ ] Loading, empty, offline and failed states are all visible and distinct.

## Network, data and privacy

- [ ] New endpoint added to `IBondForgeApi` with a `CancellationToken`; route covered by a contract test.
- [ ] Cross-cutting HTTP behaviour is a `DelegatingHandler`, not ViewModel code.
- [ ] A `POST` that may be retried carries an `Idempotency-Key` persisted before the first attempt. A timed-out write is reported as indeterminate.
- [ ] No PII or token in `Preferences`, logs, breadcrumbs or exception text; secrets only in `ISecureStorage`.
- [ ] Persisted data stays in the encrypted database.

## Tests

- [ ] A bug fix has a test that failed first.
- [ ] Names follow `Method_State_Expected`; Arrange, Act, Assert; one behaviour each.
- [ ] Failure paths covered, not only the happy path; any new guard shown to go red when the bug returns.
- [ ] Moq for interfaces; no real sleeps; time and delays injected.
- [ ] XAML and resource rules asserted against the real files.

## Before reporting done

- [ ] `dotnet build` and `dotnet test` pass. State exactly what you ran, on which target, and what you did not.
- [ ] Only what was asked is changed. Follow-ups are listed, not started.
- [ ] Any rule you could not follow is named in the pull request with the reason.

## When in doubt

Follow the code that exists in the same folder, then ask. Do not guess at a privacy, security or resilience rule.
