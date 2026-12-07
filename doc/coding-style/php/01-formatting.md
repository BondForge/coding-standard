# 01. Formatting

Everything in this document is `[fixer]` unless tagged otherwise. Run `vendor/bin/php-cs-fixer fix`; do not format by hand and do not argue with the output. The rules live in `.php-cs-fixer.bondforge.php`, which is `@PSR12` plus the overrides below.

## Files

- UTF-8, LF line endings, 4-space indentation, no tabs. `[convention]` (`.editorconfig`)
- Start with `<?php`, a blank line, then `declare(strict_types=1);`. See [02](02-language-and-types.md).
- End the file with a single newline (PSR-12 wins over the `.editorconfig` `insert_final_newline = false` setting).
- One class, interface, trait or enum per file, in a file named after it.
- The 120-character line length is a **soft** limit, not a hard rule. `[convention]` Nothing enforces it. Wrap a line when doing so makes it easier to read; do not break a readable line, a URL, a long string or a translation key just to fit. About 1,200 existing lines exceed it, and old code is not reflowed to satisfy it.

## Braces: Allman for functions, PSR-12 for the rest

The opening brace of every function and method goes on its own line, **including** when the signature wraps. This is the one deliberate departure from PSR-12 and is implemented by the custom `BondForge/braces_position` fixer.

```php
public function find(int $id) : ?Bond
{
    // ...
}

public function __construct(
    private readonly FileStorage $fileStorage,
)
{
}
```

- Classes, interfaces, traits and enums: brace on its own line (PSR-12).
- Control structures (`if`, `foreach`, `while`, `try`): brace on the same line.
- Closures: brace on the same line.
- An empty constructor body is `{` and `}` on separate lines, as above.

## Return types and enum backing types

One space before the colon. The space after is standard.

```php
public function label() : string
enum BondStatus : string
```

## Spacing

| Rule | Example |
|---|---|
| Casts take one space after | `(string) $id` |
| Concatenation is spaced | `'a' . $b` |
| Post-increment | `$i++`, never `++$i` as a statement |
| Short bool cast | `!!$x` is rewritten to `(bool) $x` |
| Not-equal | `<>` is rewritten to `!=`; prefer `!==` |
| No whitespace on blank lines | |
| No extra blank lines | none between `use` lines or before `throw` |

## Blank lines before statements

A blank line MUST precede `break`, `continue`, `declare`, `return`, `throw` and `try`, unless the statement is the first in its block.

```php
if ($bond === null) {
    throw new BondNotFound($id);
}

$bond->close();

return $bond;
```

## Alignment

Consecutive `=` assignments and `=>` pairs are aligned with a single minimum space, including enum `case` values and array maps.

```php
$now          = new \DateTimeImmutable();
$displayZone  = $resolver->resolve($tenant);

case TEXT     = 'text';
case US_STATE = 'us_state';

return [
    'id'     => $bond->getId(),
    'status' => $bond->getStatus()->value,
];
```

Alignment applies to a contiguous run of lines. A blank line or a multi-line value ends the run.

**Constructor-promoted parameters SHOULD be aligned** by type, so the parameter names line up: `[convention]`

```php
public function __construct(
    private EntityManagerInterface   $entityManager,
    private EventDispatcherInterface $eventDispatcher,
)
{
}
```

This is intended to become a **MUST** once a fixer rule enforces it. Today the fixer neither requires nor removes it, so a reviewer cannot demand it yet. Do not churn existing files only to align them.

## Arrays

- Short syntax only: `[]`, never `array()`; `[$a, $b] = ...` for destructuring, never `list()`.
- Trim spaces inside brackets: `['a', 'b']`.
- Trailing commas are required in multi-line arrays, argument lists and parameter lists.

```php
$this->logger->error('Example failed', [
    'event_id' => (string) $eventId,
]);
```

## Method calls and signatures

- A multi-line call or signature puts **every** argument on its own line, with the closing parenthesis on its own line (`ensure_fully_multiline`).
- In a chain that spans several lines, the terminating `;` goes on its own line (`new_line_for_chained_calls`). A chain on one line keeps its `;` inline.

```php
$query = $this->createQueryBuilder('b')
    ->where('b.status = :status')
    ->setParameter('status', $status)
;
```

## Strings

Single quotes unless the string contains an interpolation or a single quote that would otherwise need escaping.

```php
'Not found'
"I'm a teapot"
```

## Imports

- One `use` per line, no group `use`.
- Sorted alphabetically within three blocks, in this order: classes, then functions, then constants. `ordered_imports` handles this.
- Remove unused imports.
- **Classes in the global namespace are not imported.** Write them with a leading backslash: `\Throwable`, `\InvalidArgumentException`, `\DateTimeImmutable`, `\JsonException`. `bf-core` has 843 such references against 22 imports. `[convention]`

```php
use App\Entity\Bond;
use Doctrine\ORM\EntityManagerInterface;

try {
    // ...
} catch (\Throwable $e) {
    // ...
}
```

## Modifier order

`modifier_keywords` applies to properties, methods and constants. Use the canonical order: visibility, `static`, `abstract`/`final`, `readonly`.

```php
final readonly class DeletionBlocker
private const array INLINE_MIME_TYPES = [...];
```

## Yoda conditions

**Yoda conditions are disallowed.** Put the variable on the left and the constant on the right: `$status === BondStatus::CLOSED`, not `BondStatus::CLOSED === $status`; `$value === null`, not `null === $value`. Yoda order surprises readers who are not used to it, and the standard prefers no surprise to a small safety habit that strict types and static analysis already cover.

The fixer rewrites existing Yoda comparisons (`yoda_style` with `equal`, `identical` and `less_and_greater` set to `false`). `bf-core` is already about 99% non-Yoda; a handful of comparisons will be rewritten the first time the updated standard is applied.

## Other rewrites the fixer applies

`declare_strict_types`, lowercase casts and `static`/`self` references, `no_useless_else`, `no_useless_return`, `standardize_not_equals`, `unary_operator_spaces`, `phpdoc_scalar` (`int`, not `integer`), `phpdoc_single_line_var_spacing`, `phpdoc_var_without_name`. You do not need to remember these; run the fixer.

`php_unit_method_casing` is set to `camel_case`, so test methods are `testSomethingHappens`, not `test_something_happens`. See [05-testing.md](05-testing.md).

## What the fixer does not do

It does not order class members, align promoted parameters, wrap long lines, or enforce naming. It also does not insert the blank line between methods; put exactly one blank line between members, as every existing file does. `[convention]`

Naming, class layout and typing are covered in [02](02-language-and-types.md) and [03](03-naming-and-structure.md).
