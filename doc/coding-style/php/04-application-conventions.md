# 04. Application Conventions

Symfony application patterns. Rules marked **bf-core** describe that application specifically; another BondForge project should adopt the pattern but not necessarily the detail.

Directory names here (`Controller`, `Service`, `Entity`, `Repository`) are those of the **Symfony profile**. The rules about *what each kind of class does* apply in the Hexagonal profile too: a controller becomes a transport adapter, a service becomes an application service, an entity becomes a domain model, and a Doctrine repository becomes an infrastructure implementation of a domain interface. See [09-architecture-profiles.md](09-architecture-profiles.md) for the mapping and for the dependency rule that Hexagonal adds.

## Controllers

- Thin: orchestrate, do not decide. Business logic belongs in a service.
- Attribute routing only (`#[Route]`); give every route an explicit `name`, `methods` and, for identifiers, `requirements`.
- Authorisation is a Voter plus `#[IsGranted(...)]`, not an `if` in the controller.
- Map entities with `#[MapEntity]`. Expose `Ulid` public identifiers in URLs, not database integer ids (`Requirement::ULID`).
- Validate at the boundary with the Symfony Validator. Treat all external input as untrusted.
- **GET and QUERY requests MUST NOT write.** A read endpoint that creates or modifies rows is a defect (ticket #787).
- Controllers are `final` and extend `AbstractController` when they need its helpers.

```php
#[Route(
    '/api/v1/attachments/{publicId}/download',
    name: 'api_v1_attachments_download',
    requirements: ['publicId' => Requirement::ULID],
    methods: ['GET'],
)]
#[IsGranted(AttachmentLinkVoter::VIEW, subject: 'attachment')]
public function download(
    #[MapEntity(mapping: ['publicId' => 'publicId'])]
    Attachment $attachment,
) : BinaryFileResponse|JSendFailResponse
```

## Services

- A service has one reason to change. Inject collaborators by constructor, preferably as contracts.
- Autowire and autoconfigure. Bind interface to implementation by alias, not by hand-wiring arguments.
- A service that changes persisted state defines its transaction boundary and says who flushes. State it in the docblock when the caller owns the flush (`Service\Bond::manageStatus` never flushes).
- Avoid static behaviour. Static methods are for named constructors and pure helpers.

## Entities

- Attribute mapping (`#[ORM\Entity]`, `#[ORM\Column]`), not annotations or XML.
- Entities are **not** `final` (Doctrine proxies them) and are mutable within their invariants.
- Plain getters and fluent setters that return `static`. Primary key is `private ?int $id = null`.
- Never put conversion, formatting or I/O logic in an entity. Entities return canonical values (datetimes in UTC).
- Avoid bidirectional relations unless a query genuinely needs the inverse side. State ownership and cascade rules explicitly.
- Do not rely on lazy loading in hot paths; fetch-join.
- Reusable columns come from traits and the shared Doctrine behaviours (`TimestampableTrait`), not copy-paste.
- **bf-core:** delta-sync entities are deleted only through the ORM. No DQL/DBAL `DELETE` and no database-level cascade on a delta table; `SyncChangeListener` writes the tombstone and tests (`DeltaTableForeignKeysTest`, `DeltaTableDeleteScanTest`) fail on a violation. `[test]`

## Repositories

- Extend `ServiceEntityRepository`; declare the generics with `@extends`.
- Repositories read and persist. They do not own business rules.
- `add()` / `remove()` take a `bool $flush = false`; the application service normally owns the flush.
- Queries use the query builder or DQL with bound parameters. Never concatenate input into DQL or SQL.

## DTOs and value objects

- `final readonly class` with promoted public properties. No behaviour beyond validation and derivation.
- A value object compares by value and has no identity. Embeddables are the Doctrine form of a value object (Address, Phone, Money).
- Money uses `moneyphp/money`, never `float`.

## Events and messaging

- In-process events: Symfony `EventDispatcher`. Cross-boundary or slow work: Symfony Messenger, with the message and handler contracts expressed as types.
- Listeners and subscribers stay small and delegate to a service.
- **bf-core:** there is no generic outbox. Rex behaviour events are published synchronously and logged in `RexOutboundEvent`. Raise a feature request rather than assuming guaranteed delivery.

## Errors, logging and security

- Log with context. **Do not log PII** (defendant name, date of birth, SSN, driver's licence). Capture exceptions with Sentry.
- No secrets in version control; use environment variables or secrets.
- Escape output by default. Twig auto-escaping stays on; do not bypass it for user data.
- Least privilege for credentials and roles.
- **bf-core:** do not add agency-membership requirements on your own. Agency is a branch label, not a security boundary, unless `AgencyBoundaryPolicy` says so. Tenant-level roles (`ROLE_ORG_ADMIN`, `ROLE_AUDITOR`, `ROLE_ADMIN`) MUST NOT be required to hold an agency. Gate defendant-scoped access through `DefendantVoter`. If a task seems to need an agency check you were not told to add, ask.
- **bf-core:** sensitive defendant identity fields are encrypted at rest through explicit services, never entity setters. Searchable fields use blind indexes.

## APIs (bf-core)

| Path | Audience | Envelope |
|---|---|---|
| `/api/v1/*` (`Controller/API/v1/`) | Mobile and external clients | JSend |
| `/api/*` (`Controller/API/`) | The web UI only; requires a logged-in user | JSend |

- The UI never calls `/api/v1/`. A UI endpoint may mirror a v1 endpoint but is not required to.
- Do not break a published version. Never widen a public contract without discussing stability and versioning.
- Responses use the project's `App\Junker\JSendResponse` wrapper: `success`, `fail` (validation, with field errors) and `error` (with an `ApiErrorCode` and a Sentry correlation id in `data.correlation_id`).
- Never return an internal exception message. Map to a safe `ApiErrorCode`.
- Errors answered before a controller runs on `/api/` routes are RFC 7807 problem responses through `ApiProblemResponder`.

## Datetimes

- Store everything in **UTC**.
- Inbound wall-clock times are treated as the tenant's display timezone and converted with `InboundDateTimeNormalizer`, usually through the form transformer `LocalToUtcDateTimeTransformer`. The transformer converts in both directions (`transform` to display zone, `reverseTransform` back to UTC).
- Outbound: Twig uses `{{ value|display_datetime }}`; APIs return a `*TenantDisplay` field next to the UTC field.
- Never convert inside an entity setter or getter.
- Prefer `\DateTimeImmutable`; `\DateTime` only for date manipulation, kept local ([02](02-language-and-types.md#types)).

## Translations

Touching a template or form type means touching `translations/` **in the same change**.

- Every user-facing string is a translation key: labels, help, placeholders, flash messages, validation messages, email subjects. No literal user-facing strings in PHP or Twig.
- Add the key to **every** enabled locale (`en_US`, `en_GB`, `es_MX`, `fr_CA`, `ga_IE`). A key in one locale only is an unfinished change.
- Placeholders (`{name}`, `%count%`) survive translation unchanged in every locale.
- Plural strings follow each locale's plural rules. Irish needs three forms; a two-form string throws at render time.
- Language names are endonyms (`Español (México)`).
- Outbound messages render in the **recipient's** locale. Wrap the send in `LocaleSwitcher::runWithLocale()`.
- Verify with `bin/console debug:translation <locale>` and, for placeholders and plurals, a test that calls the translator.

## Twig and front end

- Keep templates dumb. Prepare view models or DTOs in the controller or service.
- No new inline `<script>` in templates. Behaviour goes in a Stimulus controller under `assets/controllers/`. `[test]` (`FrontendScriptHygieneTest`)
- Build DOM with `createElement` and `textContent`, never by interpolating values into `innerHTML`.
- Anything `connect()` adds, `disconnect()` removes.
- After changing `assets/js/` or `assets/styles/`, run `yarn run build` before finishing.
- Browser-side work over user-sized data yields to the main thread; no single synchronous task over 50 ms.

## Dependencies (Composer)

- No dev branches unless explicitly required. No unbounded `*` constraints.
- Do not mix Symfony minor or major lines; update the Symfony packages together.
- Run `composer why-not` before requiring a new version and use `--dry-run` before installing.
- Review the lock-file diff of any partial update before committing it.
- Prefer framework-provided features over a new package.
