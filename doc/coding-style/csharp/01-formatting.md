# 01. Formatting

No tool enforces layout in the mobile repository, so every rule here is `[convention]`. All 220 C# files follow them; match them exactly. Where a rule is simply the .NET default, it is listed so an agent does not have to guess.

## Files

- UTF-8, LF line endings, 4-space indentation, no tabs. (No CRLF and no tabs exist in the source.)
- **No byte-order mark** in new files. Nine existing files carry one (for example `MauiProgram.cs`); leave those alone and do not add it elsewhere. See [08](08-open-questions.md).
- One top-level type per file, in a file named after it. Small related types may share a file when they are one concept: the enum and interface in `IAuthService.cs`, the Refit models in `Models/Api/BondForgeModels.cs`.
- End the file with a newline.
- Soft line limit of 120 characters. About 180 lines exceed it and 17 exceed 160, almost all comments, attributes, URLs and long signatures. Wrap new code; do not reflow old code.

## Namespaces and usings

- **File-scoped namespaces** only: `namespace BondForge_Mobile.Services;`. All 220 files use them.
- The namespace matches the folder path under the project root. See [03](03-naming-and-structure.md) for the root namespace.
- `using` directives go **above** the namespace.
- `ImplicitUsings` and `Nullable` are enabled in both projects. Do not repeat implicit usings (`System`, `System.Linq`, `System.Threading.Tasks`, and so on).
- Group order: `System.*`, then third-party packages, then `BondForge_Mobile.*`, one blank line between groups, alphabetical within a group. The existing files are not fully consistent (31 start with `System`, 21 with `BondForge`); follow this order in new files and when touching a file's usings anyway.
- Remove unused usings.
- No `global using` in source; the test project registers `Xunit` once with `<Using Include="Xunit" />` in its project file.

## Braces

Allman: the opening brace is on its own line for **types, methods, properties, accessors, control structures and lambdas that span lines**. Of 442 method and type signatures surveyed, none puts the brace on the signature line.

```csharp
public async Task LoadAsync()
{
    if (_company is null)
    {
        return;
    }

    Company = await _tokenStore.GetSessionCompanyAsync();
}
```

- Always use braces for `if`, `else`, `for`, `foreach`, `while`, `using` blocks. A one-line `if (x) return;` appears occasionally in helpers; do not add new ones to multi-statement code.
- Single-expression members use `=>` and stay on one line when they fit:
  `public bool HasCompany => !string.IsNullOrEmpty(Company);`
- Object and collection initialisers put each member on its own line when they do not fit on one.

## Blank lines

- One blank line between members, and between a member's attributes-and-docs block and the previous member.
- One blank line after the `namespace` line and after the last `using`.
- No blank line directly after an opening brace or before a closing brace.
- A blank line before a `return` or `throw` that follows other statements in the same block.

## Spacing

Standard .NET: one space after commas and around binary operators; none inside parentheses; `if (`, `for (`, `foreach (` with a space before the parenthesis. Attributes on their own line above the member, except a parameter attribute, which stays inline (`[Query] int page = 1`).

## Declarations and members

- Explicit accessibility on every member and type: `private`, `internal`, `public`. Do not rely on the default.
- Modifier order: accessibility, `static`, `readonly`/`const`, `async`/`override`/`virtual`, `partial`: `private static readonly`, `protected override async`.
- Fields at the top of the class (after constants), then constructor, then properties and methods. In ViewModels it is accepted to place a backing field directly above the property it backs; see [04](04-application-conventions.md#viewmodels).
- Collection expressions (`[]`, `[a, b]`) are accepted for new code (used in tests and a few services); `new List<T>()` and `{ ... }` array initialisers still appear in older code. Prefer the collection expression when the target type is clear.
- Target-typed `new()` is common for fields: `private static readonly Regex Code = new(@"...");`.
- Switch expressions and pattern matching (`is not null`, `is { }`, `or`) are preferred over chains of `if`/`else if` on one value.
- Trailing commas in multi-line enum, array and initializer lists are used in the newer code; prefer them.

## XAML

- 4-space indentation, `<?xml version="1.0" encoding="utf-8" ?>` first line.
- One attribute per line when an element has more than about three attributes, aligned under the first attribute (see `Views/SettingsPage.xaml`).
- Namespace prefixes are lower camel case and short: `viewModels`, `controls`, `models`.
- Comments explain **why** (`<!-- #146 (D4): the signed-in company, read-only. -->`).
- Colours, spacing and styles come from `Resources/Styles/Colors.xaml` and `Styles.xaml`; see [04](04-application-conventions.md#xaml-and-theming).
