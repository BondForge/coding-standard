# 04. Application Conventions

Patterns for a .NET MAUI app with MVVM. Rules marked **mobile** describe the BondForge Mobile app specifically; another C# project should adopt the pattern, not necessarily the detail.

## MVVM

- **Views** are XAML pages with a code-behind file. Code-behind does three things only: `InitializeComponent()`, set the `BindingContext` to the injected ViewModel, and forward lifecycle events (`OnAppearing`) to the ViewModel. No business logic, no navigation decisions.
- **ViewModels** implement `INotifyPropertyChanged` and are plain classes. This codebase does **not** use CommunityToolkit.Mvvm or another MVVM library; adding one is a dependency decision ([06](06-tooling-and-workflow.md#dependencies)).
- One ViewModel per screen, named after the page: `SettingsPage` / `SettingsViewModel`.
- A ViewModel has no reference to a `View`, a `Page` or a platform type. It reaches the UI through interfaces (`IDialogService`, `INavigationService`).
- Commands: expose `ICommand` (`Command`). The command body is the only legitimate `async void`; it must not let an exception escape ([02](02-language-and-types.md#async)).

The standard property pattern, with change notification only when the value changes:

```csharp
private string? _company;

public string? Company
{
    get => _company;
    private set
    {
        if (_company != value)
        {
            _company = value;
            OnPropertyChanged();
            OnPropertyChanged(nameof(HasCompany));
        }
    }
}

public event PropertyChangedEventHandler? PropertyChanged;

protected virtual void OnPropertyChanged([CallerMemberName] string? propertyName = null)
{
    PropertyChanged?.Invoke(this, new PropertyChangedEventArgs(propertyName));
}
```

- Raise `OnPropertyChanged` for every dependent computed property, as above.
- Updates that can arrive on a worker thread (connectivity events, timers) go through `UiThread.Run` before touching bound properties or `CanExecute`.
- A ViewModel that subscribes to an event or owns a timer implements `IDisposable` and unsubscribes in `Dispose`.
- The ViewModel shows *what* and the View decides *how*: no colours, fonts or layout in a ViewModel. User-facing copy that has more than trivial logic lives in a copy type (`RestrictionCopy`), which keeps it testable.

## Dependency injection

All registrations are in `MauiProgram.cs`, split into small `Add…` methods so tests can exercise the real wiring (`AddViewModelsAndPages`, `AddDefendantCache`).

- Register services against their interface: `AddSingleton<ITokenStore, TokenStore>()`.
- **ViewModels and pages are `Transient`.** A ViewModel is `Singleton` only with a stated reason in a comment next to the registration (for example `AppShellViewModel`, which is the single owner of login-to-route navigation).
- Services that hold state or a connection are `Singleton` (`ILocalDatabase`, `ISyncStateService`).
- Use `TryAddSingleton` when two registrations of one interface may run in either order, so registration order never decides which implementation wins.
- Inject MAUI abstractions (`IPreferences`, `ISecureStorage`, `IConnectivity`) rather than static `Preferences.Default` in services.
- A page in `AppShell.Routes` that is not registered fails only at navigation time. A test asserts every route is registered; add new pages to both.
- No service locator. Do not resolve from `IServiceProvider` inside a class unless it is a composition-root helper.

## XAML and theming

- Set `x:DataType` on every page and every `DataTemplate` so bindings are compiled and checked at build time. `[convention]`
- Colours and styles come from `Resources/Styles/Colors.xaml` and `Styles.xaml` by `StaticResource` or `DynamicResource`. **No hard-coded colour values in views** (zero today). A colour that differs by theme uses `AppThemeBinding Light=… Dark=…` over named tokens.
- Prefer `Border` to `Frame`. Prefer `VerticalStackLayout`/`HorizontalStackLayout`/`Grid` over nested legacy layouts.
- Interactive controls come from the implicit styles so they meet the touch-target floor (below).
- Give every control a test or automation can address an `AutomationId` in `PascalCase`.
- Reusable pieces become controls under `Views/Controls/` with a `ContentView`, not copied XAML.

## Accessibility

BondForge Mobile's users are often outdoors, wearing gloves, or hurried. Accessibility is a requirement, and several rules are enforced by tests.

- **Touch targets are at least 48 dp** for every interactive control. `[test]` (`TouchTargetTests` reads the real `Styles.xaml`.)
- **Contrast** meets WCAG 2.x thresholds in both light and dark themes. `[test]` (`ColorContrastTests` reads the real `Colors.xaml`.)
- Controls and images that convey meaning have a `SemanticProperties.Description`/`Hint` (and `AutomationProperties` where the older attached properties are already in use). State changes that matter, such as a sync banner transition or an inline validation error, are announced to the screen reader and moved to focus.
- Never convey state by colour alone.
- Keyboard and screen-reader behaviour is tested where it has regressed before (`KeyboardLayoutXamlTests`, `LoginScreenXamlTests`).

## API clients

- The API surface is a Refit interface, `IBondForgeApi`, with one method per endpoint, attributes giving the verb and route, and `CancellationToken cancellationToken = default` on every method that can be slow. Routes are literal strings in the attribute; a test guards them (`ApiRouteContractTests`).
- JSON uses Newtonsoft through `Refit.Newtonsoft.Json`, with `[JsonProperty("wireName")]` on wire models. Do not mix `System.Text.Json` into API models.
- The Hydra collection wrappers (`HydraCollection<T>`) are the only shape for list responses.
- The HTTP pipeline is a `DelegatingHandler` chain registered once in `MauiProgram`: `EnvironmentAwareHandler`, then `AuthHeaderHandler`, then `ResilienceHandler`. New cross-cutting HTTP behaviour is a handler, not code in a ViewModel.
- Map failures with `ApiFailure.From(exception)` into an `ApiFailureKind` (`NoNetwork`, `Timeout`, `InvalidCredentials`, `NotAuthorized`, `Validation`, `Conflict`, `ServerError`, …). Branch on the kind, never on message text.

## Resilience (mobile)

**Assume the network is the most likely thing to fail.** The primary user stands in a jail lobby or a courthouse hallway.

- Every request has an explicit timeout (`ResilienceOptions.RequestTimeout`); never rely on the platform's 100-second default.
- Retry only what is safe: connection failures, `408`, `429`, `500`, `502`, `503`, `504`. Never retry another `4xx`. `401` is handled by token refresh, not retry.
- Backoff is exponential with full jitter (`delay = random(0, min(cap, base * 2^attempt))`); a server `Retry-After` overrides it, capped by `MaxRetryAfter`. Bound both attempts and total elapsed time.
- **A `POST` is retried only if it carries a non-empty `Idempotency-Key`**, generated once per logical operation and persisted with the draft before the first attempt. An unkeyed `POST` is never retried automatically.
- A timed-out write is **indeterminate**, not failed. Never tell the user it failed, and never silently resend it without a key.
- A write that spans several calls persists what has been applied before the next call, compensates on partial failure, and reports an explicit unrecoverable state if compensation fails. Never claim success the server did not confirm.
- Only one sync pass runs at a time. De-duplicate identical in-flight reads.
- Distinguish **no network**, **bad credentials** and **server error** in the UI, and make a failed load look different from an empty list.
- The policy is injectable and the clock abstract (`IDelayScheduler`) so retry behaviour is unit-tested without real delays.

## Local data and privacy (mobile)

- The app handles defendant PII and credentials. **Local persisted data is encrypted** (SQLite with SQLCipher). `LocalDatabase` asserts at runtime that SQLCipher is active; do not weaken or bypass that assertion.
- Tokens and secrets go in `ISecureStorage` (through `ITokenStore`), never in `Preferences`, files or logs.
- Do not put PII in `Preferences`, in logs, in breadcrumbs, in analytics or in exception text. Sentry is configured with `SendDefaultPii = false`, screenshots off and a scrubber (`SentryDataScrubber`) that strips query strings; keep it that way.
- Local storage is excluded from platform backup (`BackupExclusionTests` guards it).
- On sign-out the cache and tokens are always cleared; drafts are kept only when the session expired, not when the user signed out.

## Logging and diagnostics

- There is no `ILogger` usage today. Operational diagnostics go to Sentry (breadcrumbs, captured exceptions) through the configured SDK. `Debug.WriteLine` is acceptable for developer-only traces, and nothing in it may contain PII or a token.
- Capture an exception once, at the boundary that handles it. Do not log and rethrow.
- Do not report `OperationCanceledException`.

## Dependencies

- A new package is a `.csproj` change and therefore a decision: raise it rather than adding it. Prefer a small hand-written component over a dependency when the surface is small (the resilience handler is hand-written; Polly is not referenced).
- Pin exact versions. Comments in the project file record why a version is held back (the Android biometric package, the SQLCipher provider); update them in the same change.
- After changing the SQLite packages, run `dotnet list package --include-transitive` and confirm no plain `SQLitePCLRaw.bundle_green` or `lib.e_sqlite3` appears.
