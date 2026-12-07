# 09. Architecture Profiles

This standard does **not** pick one application architecture. BondForge PHP projects use one of two **profiles**, and a project can move from one to the other. The rules for formatting, language, naming, testing and workflow ([01](01-formatting.md), [02](02-language-and-types.md), [05](05-testing.md), [06](06-tooling-and-workflow.md)) apply to both. Only the folder layout and the layering rules differ, and they are collected here.

| Profile | Used by | Shape |
|---|---|---|
| **Symfony** | `bf-core` and BondConnect API today | Standard Symfony layout, organised by technical type (`Controller`, `Entity`, `Service`) |
| **Hexagonal** | Rex and Crimson Ledger API (code name Continental); the planned target for `bf-core`, BondConnect API and other BondForge PHP projects | Domain-driven design, organised by bounded context, each with `Domain`, `Application` and `Infrastructure` layers |

All of these are Symfony applications. "Symfony profile" means the conventional technical-type layout, not "uses Symfony"; a Hexagonal project still uses the Symfony framework inside its Infrastructure layer.

## Which profile applies

1. **The project declares its profile** in its own instructions (`AGENTS.md` or `.agent_context/`). That declaration wins.
2. If the project declares nothing, ask. Do not infer a profile from one file.
3. **Never mix profiles in one area.** A bounded context or feature is either laid out for the Symfony profile or for the Hexagonal profile.
4. **Do not move code between profiles on your own initiative.** Creating `src/Domain` in a Symfony-profile project, or recreating `src/Entity` in a Hexagonal one, is a migration step and needs an explicit instruction or ticket.
5. A project in transition says, per area, which profile that area follows. Until it does, new code follows the layout of the code around it.

## Rules common to both profiles

These hold whatever the layout. Writing code to them is also the cheapest preparation for a later migration.

- **Interface provides the contract.** Depend on interfaces, not concretes.
- Keep business rules out of controllers, commands and listeners. They orchestrate and delegate.
- Keep framework and transport types (HTTP request and response, API Platform, form types) out of code that holds business rules.
- Validate at the boundary. Throw specific exceptions. Keep money, time and identifiers in value types.
- A class has one reason to change and depends on constructor-injected collaborators.
- Entities and models return canonical values; presentation, formatting and encryption are done by explicit services.
- Tests mirror the source tree ([05](05-testing.md)).

## Symfony profile

Current profile of `bf-core` and BondConnect API. Namespace root `App\`.

| Directory | Holds |
|---|---|
| `Controller/` | Thin controllers; `Controller/API/v1/` and `Controller/API/` |
| `Entity/` | Doctrine entities |
| `Repository/` | Doctrine repositories |
| `Service/` | Application services, with contracts in `Service/Contract/` |
| `Enum/`, `DTO/`, `ValueObject/`, `Exception/` | By kind |
| `Event/` | Events, with `Listener/` and `Subscriber/` |
| `Form/`, `Security/`, `Command/`, `Twig/`, `Trait/`, `Constant/` | By kind |

- Interfaces live in a `Contract` namespace beside the thing they describe (`App\Service\Contract\FileStorage`, `App\Repository\Contract\…`).
- Group by feature inside a directory once it grows (`Service/Collateral/`).
- Do not add `Domain`, `Application` or `Infrastructure` layers, ports, adapters, aggregate roots or CQRS handlers to a Symfony-profile area.

## Hexagonal profile

Current profile of Rex and Crimson Ledger API. Namespace root `App\`.

### Structure

Code is organised by **bounded context**. Each context has three layers:

```text
src/
  Identity/                       a bounded context
    Domain/
      Model/                      entities, aggregates, value objects
      Enum/
      Exception/
      Repository/                 repository interfaces owned by the domain
    Application/
      Contract/                   interfaces the use cases expose
      Service/                    use-case implementations
      Dto/
      Message/  MessageHandler/   async work
      Exception/
    Infrastructure/
      Persistence/Doctrine/       Doctrine implementations of the domain repositories
      Configuration/              static registries and similar adapters
  Intelligence/                   another bounded context, same shape
  Integrations/                   transport adapters (HTTP, API Platform)
    Infrastructure/Api/
  SharedKernel/                   only truly shared concepts
```

### Dependency rule

**Dependencies point inward.** `Domain` depends on nothing in the application. `Application` depends on `Domain`. `Infrastructure` and the transport adapters depend on both and implement their interfaces.

- `Domain` and `Application` MUST NOT reference `Infrastructure`, `ApiPlatform\`, `Symfony\Component\HttpFoundation` or `Symfony\Component\HttpKernel`.
- `Domain` MUST NOT name a concrete repository or carry `repositoryClass:` mapping to an infrastructure class.
- HTTP, serialisation and persistence mechanics belong in adapters.
- A bounded context talks to another through its `Application\Contract` interfaces, not its internals. Put a concept in `SharedKernel` only when several contexts genuinely share it.

### Contracts and naming

- A `Contract` namespace contains **only interfaces**; the namespace identifies a public contract.
- Repository interfaces live in `Domain\Repository` and keep the plain role-noun name (`CanonicalPersonRepository`). Use-case interfaces live in `Application\Contract`.
- Implementations are named for the mechanism: `DoctrineCanonicalPersonRepository`, `StaticSignalTypeRegistry`.
- Concrete `Infrastructure` classes are `final`.
- Domain language is the ubiquitous language of the context; names come from the domain, not the framework.

### Tests

- Mirror `src` one to one (`src/Identity/Domain/Model/CanonicalPerson.php` is tested by `tests/Identity/Domain/Model/CanonicalPersonTest.php`).
- **Domain and Application unit tests** use plain `PHPUnit\Framework\TestCase` with no Symfony kernel, against hand-written in-memory fakes of the domain repositories (`InMemoryCanonicalPersonRepository`).
- **Infrastructure tests** run against the real kernel and database.
- Boundary rules are enforced by an architecture fitness test (`tests/Architecture/HexagonalBoundaryTest`) and by the linter's guard rules in `mago.toml`. `[test]` `[analysis]`

### Indicative mapping from the Symfony profile

Useful when planning a migration. It is a guide, not a recipe; each context's design decides the detail.

| Symfony profile | Hexagonal profile |
|---|---|
| `Entity/Bond` | `<Context>/Domain/Model/Bond` |
| `Enum/…` | `<Context>/Domain/Enum/…` |
| `Repository/BondRepository` (Doctrine class) | interface in `Domain/Repository`, implementation in `Infrastructure/Persistence/Doctrine/DoctrineBondRepository` |
| `Service/Contract/Foo` | `Application/Contract/Foo` |
| `Service/FooService` | `Application/Service/FooService` |
| `DTO/…` | `Application/Dto/…` |
| `Controller/…` | adapter under `<Context>/Infrastructure` or `Integrations/Infrastructure/Api` |
| `Exception/…` | `Domain/Exception` or `Application/Exception` by where it is raised |

## Moving a project from Symfony to Hexagonal

`bf-core` and BondConnect API are planned to adopt the Hexagonal profile, as Rex and Crimson Ledger API already have. No migration has started in either, so each follows the Symfony profile today. Until its own instructions say otherwise:

- Write new code to the Symfony layout described above.
- Keep that code migration-friendly using the common rules: depend on `Contract` interfaces, keep framework types out of business logic, and keep entities free of presentation and conversion logic.
- Do not pre-create layers, move files, or rename namespaces. Doing so makes a half-migrated tree that neither profile describes.
- When a migration starts, it is planned and ticketed **per bounded context**, and the project's instructions record which contexts have moved. This document is then updated, not bypassed.

## Project overrides

A project may override a profile detail in its own instructions. Rex does, for example: its API Platform surface returns plain HTTP statuses rather than JSend envelopes, it does not hand-write a migration per schema change before production, and its tests use a SQLite database and in-memory fakes. Those are Rex decisions, recorded in Rex's `.agent_context/`; they are not part of the Hexagonal profile. Likewise the JSend, tenancy and PostgreSQL rules marked **bf-core** in [04](04-application-conventions.md) and [05](05-testing.md) belong to `bf-core` and travel with it, not with a profile.
