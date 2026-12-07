# 05. Testing

xUnit with Moq, in the `BondForge.Tests` project (`net10.0`). Tests are part of the change, not a follow-up. About 1,300 test methods across 102 files.

## Layout

The test project mirrors the app's folders, and test namespaces mirror them under `BondForge.Tests`: `BondForge_Mobile.Services.AuthService` is tested in `BondForge.Tests/Services/AuthServiceTests.cs`, namespace `BondForge.Tests.Services`.

| Folder | Holds |
|---|---|
| `Services/` | Services, handlers, stores, API contracts and registration tests |
| `ViewModels/` | ViewModel behaviour |
| `Models/` | Models, value types, request builders |
| `Resources/` | Tests that read the real XAML and resource files (accessibility, theming, layout) |
| `Views/` | View-level checks that need no device |

The `net10.0` target is the only one tests run on, so test code must not need a device or emulator. Platform behaviour sits behind an interface and is faked.

## Classes and methods

- One test class per class under test, named `<Type>Tests`.
- Attribute `[Fact]` for a single case, `[Theory]` with `[InlineData]` (about 600 uses) or `[MemberData]` for a table. `[Theory]` is for one behaviour over many inputs, not for unrelated cases.
- **Method names are `Method_State_Expected`**, or `Method_Expected_WhenState`, in PascalCase segments joined by underscores: `SendAsync_AddsAuthHeader_WhenTokenExists`, `SendAsync_SendsNothing_WhenTheTokenCannotBeRead`. About 72% of tests follow this; the rest are plain PascalCase sentences. Prefer the underscore form in new tests. `[convention]`
- Async tests return `Task`, never `async void`.
- Test classes are `public` and not `sealed` (all 99 are open); follow that, even though new production classes are sealed. Private nested fakes are `private sealed`. Constructors build the object under test and its fakes; a class that needs disposal implements `IDisposable`.
- Do not share mutable state between tests. xUnit creates one instance per test, so instance fields are safe; static fields are not.

## Arrange, Act, Assert

Structure each test as Arrange, Act, Assert, separated by blank lines. The `// Arrange`, `// Act` and `// Assert` comments are used about 440 times and are welcome in non-trivial tests; omit them in one-line tests.

```csharp
[Fact]
public async Task SendAsync_AddsAuthHeader_WhenTokenExists()
{
    // Arrange
    _mockTokenStore.Setup(s => s.ReadAccessTokenAsync())
        .ReturnsAsync(new AccessTokenRead(true, "test-token"));

    // Act
    await _httpClient.GetAsync("https://example.com/api/test");

    // Assert
    _mockInnerHandler.Protected().Verify("SendAsync", Times.Once(), /* ... */);
}
```

- One behaviour per test. A failure should name the behaviour that broke.
- Use the specific assertion (`Assert.Equal`, `Assert.Single`, `Assert.Empty`, `Assert.Contains`, `Assert.Null`) rather than `Assert.True(a == b)`. Put the expected value first.
- Assert on outcomes the caller can observe, not on private state or call order, unless the order is the contract.

## Doubles

- Moq (`Mock<T>`) for interface collaborators; hand-written fakes for anything with behaviour that several tests share (recording or in-memory stores). Keep fakes next to the tests that use them or in a shared helper in the same folder.
- Mock **interfaces**, not classes. If a class needs mocking, it needs an interface ([03](03-naming-and-structure.md#interfaces)).
- Do not mock the type under test. Do not mock types you do not own where a real instance is cheap (`HttpClient` over a mocked `HttpMessageHandler` is the accepted pattern).
- Verify an interaction only when the interaction is the behaviour (the header was sent, the token was cleared). Otherwise assert on the result.
- Time and delays are injected (`IDelayScheduler`, a clock) so no test sleeps.

## What must be tested

- **Every bug fix starts with a failing test**, then the fix, then green.
- Business logic in services and ViewModels, including validation, state transitions and command `CanExecute`.
- **Failure paths, not just the happy path.** For network code that means timeout, connection reset, `429` with `Retry-After`, `500`, and the ambiguous write (a `POST` that timed out). For storage, a corrupt or unreadable store.
- **A test that cannot go red is not protection.** When you add a guard, verify it fails when the bug it guards against is reintroduced: revert the fix locally and watch the test fail before you rely on it.
- DI wiring: registration tests call the real `Add…` methods from `MauiProgram` and assert the result (`DefendantCacheRegistrationTests`, `AuthServiceRegistrationTests`), so a missing or mis-ordered registration fails in CI instead of at navigation time. Add every new page and ViewModel to the registration test.
- API contracts: routes and query shapes are asserted (`ApiRouteContractTests`, `DefendantListQueryContractTests`) so a typo in an attribute is caught.
- **Resource and XAML rules** are tested by reading the real files, not a copy: `TouchTargetTests` (48 dp floor), `ColorContrastTests` (contrast in both themes), `BackupExclusionTests`, and XAML structure tests for screens with accessibility or layout rules. Resolve the file by walking up from `AppContext.BaseDirectory` to the repository root, as the existing tests do, so they work in CI and on any machine. `[test]`
- Accessibility and security properties that have regressed once get a test that keeps them from regressing again.

## Internals

`BondForge.csproj` declares `<InternalsVisibleTo Include="BondForge.Tests" />`. Use `internal` for policy predicates and helpers that are worth testing directly (`ResilienceHandler.IsRetryableMethod`, request budgets) so tests assert the policy rather than inferring it from end-to-end behaviour. Do not make something `public` only to test it.

## Running

```bash
dotnet test BondForge.Tests/BondForge.Tests.csproj --no-build --verbosity normal
dotnet test BondForge.Tests/BondForge.Tests.csproj --filter "FullyQualifiedName~AuthService"
```

CI runs the same project on Linux for `net10.0` with `-p:BondForgeNetOnly=true`; see [06](06-tooling-and-workflow.md).

## Coverage

`coverlet.collector` is referenced, so coverage can be collected. There is no coverage gate. New and modified business logic SHOULD be covered; do not chase a percentage on view code-behind or platform wrappers.
