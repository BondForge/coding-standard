<?php

declare(strict_types=1);

/*
 * Shared PHP CS Fixer configuration for BondForge projects.
 *
 * Usage from a project's own .php-cs-fixer.dist.php:
 *
 *     <?php
 *     return require __DIR__ . '/vendor/bondforge/coding-standard/.php-cs-fixer.bondforge.php';
 *
 * To customise which paths are scanned, define $finder before requiring:
 *
 *     <?php
 *     $finder = (new PhpCsFixer\Finder())->in([__DIR__ . '/src', __DIR__ . '/lib']);
 *     return require __DIR__ . '/vendor/bondforge/coding-standard/.php-cs-fixer.bondforge.php';
 */

use BondForge\CodingStandard\Fixer\Basic\BracesPositionFixer;

// If the including scope did not provide a Finder, build a sensible default
// rooted at the current working directory (the project being linted).
$finder = $finder ?? (new PhpCsFixer\Finder())
    ->in(array_values(array_filter([
        getcwd() . '/bin',
        getcwd() . '/public',
        getcwd() . '/src',
        getcwd() . '/tests',
    ], 'is_dir')))
    ->name('*.php')
    ->ignoreDotFiles(true)
    ->ignoreVCS(true);

return (new PhpCsFixer\Config('BondForge'))
    ->registerCustomFixers([
        new BracesPositionFixer(),
    ])
    ->setRules([
        '@PSR12'       => true,
        'array_syntax' => ['syntax' => 'short'],
        'list_syntax'  => ['syntax' => 'short'],
        // Disable the built-in brace fixer (pulled in by @PSR12): it forces
        // multi-line signatures to keep the brace glued to ')' and would fight
        // the custom fixer below. The custom fixer is a full superset of it.
        'braces_position' => false,
        // Custom fixer: always put the opening brace of a function/method on
        // its own line (Allman), even when the signature wraps across lines.
        // All other brace positions default to the same values PSR-12 uses.
        'BondForge/braces_position' => [
            'functions_opening_brace' => 'next_line',
        ],
        'binary_operator_spaces' => [
            'default'   => 'single_space',
            'operators' => [
                '=>' => 'align_single_space_minimal',
                '='  => 'align_single_space_minimal',
            ],
        ],
        'blank_line_before_statement' => [
            'statements' => ['break', 'continue', 'declare', 'return', 'throw', 'try'],
        ],
        'cast_spaces'                  => ['space' => 'single'],
        'concat_space'                 => ['spacing' => 'one'],
        'declare_strict_types'         => true,
        'final_class'                  => false,
        'fully_qualified_strict_types' => true,
        'increment_style'              => ['style' => 'post'],
        'lowercase_cast'               => true,
        'lowercase_static_reference'   => true,
        'method_argument_space'        => [
            'on_multiline' => 'ensure_fully_multiline',
        ],
        'multiline_whitespace_before_semicolons' => ['strategy' => 'new_line_for_chained_calls'],
        'no_extra_blank_lines'                   => [
            'tokens' => [
                'extra',
                'throw',
                'use',
            ],
        ],
        'no_short_bool_cast'          => true,
        'no_unused_imports'           => true,
        'no_useless_else'             => true,
        'no_useless_return'           => true,
        'no_whitespace_in_blank_line' => true,
        'ordered_imports'             => [
            'sort_algorithm' => 'alpha',
            'imports_order'  => ['class', 'function', 'const'],
        ],
        'php_unit_method_casing'         => ['case' => 'camel_case'],
        'phpdoc_scalar'                  => true,
        'phpdoc_single_line_var_spacing' => true,
        'phpdoc_var_without_name'        => true,
        'return_type_declaration'        => ['space_before' => 'one'],
        'single_quote'                   => true,
        'space_after_semicolon'          => true,
        'standardize_not_equals'         => true,
        'trailing_comma_in_multiline'    => [
            'elements' => ['arrays', 'arguments', 'parameters'],
        ],
        'trim_array_spaces'     => true,
        'unary_operator_spaces' => true,
        'modifier_keywords'     => [
            'elements' => ['property', 'method', 'const'],
        ],
        // Allow Yoda-style comparisons but do not force them: setting each
        // comparison type to null leaves existing code untouched in either
        // direction (won't convert Yoda -> non-Yoda or non-Yoda -> Yoda).
        'yoda_style' => [
            'equal'                => null,
            'identical'            => null,
            'less_and_greater'     => null,
            'always_move_variable' => false,
        ],
    ])
    ->setFinder($finder)
    ->setRiskyAllowed(true)
;
