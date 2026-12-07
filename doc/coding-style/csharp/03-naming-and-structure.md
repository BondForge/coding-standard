# 03. Naming and Structure

## Solution layout (mobile)

```text
BondForge-Mobile.sln
global.json                      SDK pin
BondForge/                       the app (MAUI, single project)
  MauiProgram.cs                 composition root: every DI registration
  App.xaml(.cs), AppShell.xaml(.cs)
  Models/                        domain and API models; Models/Api/ for wire types
  Services/                      services and their interfaces; subfolders by feature
  ViewModels/                    one ViewModel per screen, plus small support types
  Views/                         XAML pages with code-behind; Views/Controls/ for reusable controls
  Converters/                    IValueConverter implementations
  Resources/                     fonts, images, Styles/Colors.xaml, Styles/Styles.xaml
  Platforms/                     Android, iOS, MacCatalyst, Windows specifics
BondForge.Tests/                 xUnit tests, mirroring the app's folders
doc/                             specs, plans, mockups
```

Keep classes in the folder that matches their namespace. A feature that grows several files gets a subfolder (`Services/Biometrics/`, `Services/Resilience/`, `Services/Sync/`, `Services/Errors/`). Do not create a new top-level folder without agreeing it.

Platform-specific code lives under `Platforms/` or behind an interface with a platform implementation (`IBiometricAuth` with `AndroidBiometricAuth`). Shared code must not reference platform APIs directly.

## Namespaces

| Project | Root namespace | Example |
|---|---|---|
| App | `BondForge_Mobile` | `BondForge_Mobile.Services.Resilience` |
| Tests | `BondForge.Tests` | `BondForge.Tests.Services` |

The underscore in `BondForge_Mobile` comes from the project's `RootNamespace` property and is not a pattern to copy: **new C# projects use PascalCase namespaces without underscores** (`BondForge.<Product>`). Within the mobile app, keep the existing root; renaming it is a separate decision ([08](08-open-questions.md)).

The namespace equals the folder path. The test namespace mirrors the app namespace under `BondForge.Tests`.

## Naming

| Thing | Convention | Example |
|---|---|---|
| Namespace, type, method, property, event, enum and its members | `PascalCase` | `AuthService`, `LoginAsync`, `IsLoggedInChanged` |
| Interface | `I` + `PascalCase` | `IAuthService` |
| Private and internal instance field | `_camelCase` | `_tokenStore` |
| Static or constant field | `PascalCase` | `RequestTimeout` |
| Parameter, local variable | `camelCase` | `viewModel`, `accessToken` |
| Generic type parameter | `T` or `TName` | `T`, `TItem` |
| Async method | suffix `Async` | `LoadAsync` |
| XAML `x:Name`, `AutomationId` | `PascalCase` | `CompanyValue` |

- Private fields always have the underscore prefix (282 instances, no exceptions).
- Booleans read as a question or state: `IsLoggedIn`, `HasCompany`, `CanSubmit`.
- Event names are verbs or participles: `IsLoggedInChanged`, `Saved`.
- Event handler methods are `On<Event>`: `OnShellNavigating`, `OnUnlocked`.
- Use the product's language, not synonyms: bond, defendant, indemnitor, agency, agent, court appearance. Keep stable terms; a renamed concept is renamed everywhere.
- Prefix with `BF` only for the configuration and environment types that already do (`BFConfigurationService`, `BFEnvironmentType`). Do not extend the prefix to new feature code.
- No Hungarian notation. No abbreviations except established ones (`Id`, `Url`, `Api`, `Db`, `Ui`).

## Interfaces

- Every service that crosses a boundary has an interface, named `I<Role>` and kept in its own file: `IAuthService.cs`, `ITokenStore.cs`. This is the same governing rule as the PHP series (the interface provides the contract), expressed in the usual .NET way: **C# uses the `I` prefix and does not use a `Contract` namespace**.
- The interface sits next to its implementation in the same folder and namespace.
- Name the implementation for the role (`AuthService`) or, when several exist, for the mechanism (`AndroidBiometricAuth`, `NullDefendantCache`). Avoid `Default` and `Impl`.
- Consumers depend on the interface. A method that is not on the interface is not part of the contract.
- Wrap platform statics (`Preferences`, `SecureStorage`, `Connectivity`, `MainThread`) behind an interface or inject the MAUI abstraction (`IPreferences`, `ISecureStorage`, `IConnectivity`) so they can be replaced in tests.
- A `Null…` implementation (`NullDefendantCache`) is a legitimate fallback registered with `TryAddSingleton`; see [04](04-application-conventions.md#dependency-injection).

## Type-name suffixes

`*ViewModel`, `*Page` (a full-screen view), `*View` or a control name for reusable XAML, `*Service`, `*Store`, `*Handler` (`DelegatingHandler`), `*Converter`, `*Validator`, `*Options`, `*Factory`, `*Exception`, `*Tests`.

Prefer a specific noun to `*Service` when one exists (`TokenStore`, `LeaveGuard`, `DefendantCache`). `Service` is acceptable but the weakest name.

## Member order within a class

`[convention]` Observed in the newer files:

1. Constants and `static readonly` fields
2. Instance fields
3. Constructor
4. Public properties and events
5. Public methods
6. Protected and internal methods
7. Private methods
8. Nested types

ViewModels may place a backing field immediately above the property it backs, as `SettingsViewModel` does. Within either layout be consistent in the file.

## Size

Three ViewModels exceed 1,800 lines (`DefendantViewModel` 2,549, `DefendantViewPageViewModel` 2,157, `DefendantListViewModel` 1,807). Treat that as debt, not a pattern. When adding behaviour to a class over about 500 lines, extract a collaborator (a validator, a store, a copy provider as in `DefendantFormValidator` and `RestrictionCopy`) instead of growing it.
