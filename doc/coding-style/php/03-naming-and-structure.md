# 03. Naming and Structure

## The governing rule

**Interface provides the contract.** Public behaviour is defined by an interface; consumers depend on the interface, not the concrete class. A method that is not on the interface is not part of the contract. If a service crosses a boundary and has no interface, introduce one before widening its public surface.

## Directory layout

The layout depends on the project's **architecture profile**: Symfony (the current profile of `bf-core`) or Hexagonal (Rex, and the planned target for `bf-core`). The standard does not choose between them; the project declares its profile. See [09-architecture-profiles.md](09-architecture-profiles.md) for both layouts, the rules for moving between them, and a mapping table. Do not create or remove layers on your own initiative.

The table below is the **Symfony profile**. The namespace root is `App\`, tests are `App\Tests\`.

| Directory | Holds |
|---|---|
| `Controller/` | Thin controllers. `Controller/API/v1/` is the versioned public API; `Controller/API/` is the UI-facing API. |
| `Entity/` | Doctrine entities |
| `Repository/` | Doctrine repositories; contracts in `Repository/Contract/` |
| `Service/` | Application services; contracts in `Service/Contract/`; feature subfolders (`Service/Collateral/`) |
| `Enum/` | All enums, grouped by feature |
| `Event/` | Event classes; `Event/Listener/`, `Event/Subscriber/`, `Event/Contract/` |
| `DTO/` | Data transfer objects |
| `ValueObject/` | Immutable value objects |
| `Form/` | Symfony form types; `Form/DataTransformer/` |
| `Security/` | Voters (`Security/Voter/`), authenticators |
| `Exception/` | Exceptions |
| `Command/` | Console commands |
| `Trait/` | Reusable traits |
| `Twig/` | Twig extensions and filters |
| `Constant/` | Named constant holders (`Settings`, `Preferences`) |

Organise by feature inside a directory once it grows (`Service/Collateral/`, `Enum/Bond/`), not by technical type alone. Never edit `vendor/`.

In the Hexagonal profile the top level is the bounded context, and `Domain`, `Application` and `Infrastructure` sit beneath it. The naming rules below apply unchanged.

## Interfaces and the `Contract` namespace

An interface is recognised by its **namespace**, not by a suffix.

- Interfaces live in a `Contract` namespace: `App\Service\Contract\FileStorage`, `App\Repository\Contract\...`, `App\Event\Contract\AppEvent`. (Hexagonal profile: use-case interfaces in `<Context>\Application\Contract`; repository interfaces in `<Context>\Domain\Repository`. A `Contract` namespace holds interfaces only.)
- Implementations live **outside** `Contract`.
- An interface is named with a plain **role noun**: `FileStorage`, `Notifier`, `Signer`, `Clock`, `PaymentGateway`, `AppEvent`.
- **Never** add an `Interface` suffix or an `I` prefix to an interface. This is not a preference to weigh: it is deliberately excluded from BondForge naming.
- The implementation name says **how** the role is fulfilled: `S3FileStorage`, `LocalFileStorage`, `AwsKmsSigner`, `DoctrineTaskRepository`.
- Avoid `Default`, `Main` and `Primary` prefixes. If there is only one implementation today, still name it for its mechanism.
- Bind the interface to its implementation through Symfony autowiring or an alias.

```php
namespace App\Service\Contract;

interface AgencyBoundaryPolicy
{
    public function isEnforced() : bool;
}
```

Existing interfaces that carry an `Interface` suffix (28 of 106 in `bf-core`, concentrated in `Repository/Esign/Contract/` and `Enum/Contract/`) are debt and need cleanup. Do not copy them. A rename touches every consumer, so do it as its own change rather than inside feature work ([08](08-open-questions.md#known-cleanup)). `[convention]`

Interfaces from third-party packages keep their own names (`EntityManagerInterface`).

A repository interface is optional when there is a single Doctrine implementation and nothing depends on a swappable contract.

## Naming

| Thing | Convention | Example |
|---|---|---|
| Class, interface, enum, trait | `PascalCase` | `BondFeeCalculator` |
| Method, property, variable, parameter | `camelCase` | `manageStatus`, `$bondStatus` |
| Constant, enum case | `UPPER_SNAKE_CASE` | `INLINE_MIME_TYPES`, `US_STATE` |
| Database table | `snake_case`, plural | `agency_ledger_checkpoints` |
| Database column | `snake_case` | `hashed_token` |
| Route name | `snake_case`, explicit, prefixed by area | `api_v1_attachments_download` |
| Translation key | dotted, lowercase | see [04](04-application-conventions.md#translations) |

Use the ubiquitous language of the product (bond, defendant, indemnitor, collateral, agency, agent). Do not invent synonyms for an established term.

### Suffixes by role

Suffixes are fine where they state a role: `*Controller`, `*Repository`, `*Service`, `*Voter`, `*Listener`, `*Subscriber`, `*Command`, `*Type` (forms), `*Policy`, `*Factory`, `*Exception`, `*Test`.

Prefer a specific noun to `*Service` when one exists (`BondFeeCalculator`, `FileStorage`, `BalanceManager`). `Service` is acceptable but is the weakest name.

### Traits

Traits describe a **characteristic**, so they are named as capabilities or adjectives, not actions: `Timestampable`, `SoftDeletable`, `TenantOwned`, `UserAware`. Do not name a trait `AddTimestamps` or `GenerateUuid`.

This is a requirement. The traits in `src/Trait/` (`HashChainedTrait`, `PersonTrait`) carry a `Trait` suffix and need cleanup (for example `HashChained`, `PersonAware`); `TimestampableTrait` is a vendor trait and keeps its name. Do not copy the suffix into new code. Rename existing traits as a separate cleanup change, not inside feature work ([08](08-open-questions.md#known-cleanup)).

### Events

- Event classes extend Symfony's `Event` and implement the `AppEvent` contract where they are application events.
- Name an event for what **has happened**: `BondStatusChanged`, `BalanceSettled`, `CourtMissed`.
- Events are dedicated classes with typed properties. Never pass an anonymous array as an event payload; event names and payloads are part of the contract.
- Where an event is dispatched by name, expose it as `public const string NAME`.
- Locations: events in `App\Event\` (grouped into subfolders if useful), listeners in `App\Event\Listener\`, subscribers in `App\Event\Subscriber\`.

### Tests

Mirror the source tree. `App\Service\RexResponseGuard` is tested by `App\Tests\Unit\Service\RexResponseGuardTest`. See [05](05-testing.md).

## Class member order

No tool enforces this, but the codebase is consistent. `[convention]`

1. `use` trait statements
2. Constants
3. Properties
4. Constructor
5. Public methods
6. Protected methods
7. Private methods

Static factories and `__construct` come before instance methods. Keep a class small enough that this order is easy to see; extract a collaborator before a class passes a few hundred lines.

## Migrations

Every schema change is a Doctrine migration committed with the change. A migration class is `final`, extends `AbstractMigration`, has a `getDescription()` that names the change and its ticket, and implements a working `down()`.
