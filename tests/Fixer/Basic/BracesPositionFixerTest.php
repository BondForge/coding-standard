<?php

declare(strict_types=1);

namespace BondForge\CodingStandard\Tests\Fixer\Basic;

use BondForge\CodingStandard\Fixer\Basic\BracesPositionFixer;
use PhpCsFixer\Tokenizer\Tokens;
use PHPUnit\Framework\TestCase;

final class BracesPositionFixerTest extends TestCase
{
    /**
     * @param array<string, mixed> $configuration
     */
    private function fix(string $code, array $configuration = ['functions_opening_brace' => 'next_line']) : string
    {
        $fixer = new BracesPositionFixer();
        $fixer->configure($configuration);

        $tokens = Tokens::fromCode($code);
        $fixer->fix(new \SplFileInfo(__FILE__), $tokens);

        return $tokens->generateCode();
    }

    public function testNamedFunctionOpeningBraceMovesToNextLine() : void
    {
        $input = <<<'PHP'
            <?php
            function foo() {
            }

            PHP;

        $expected = <<<'PHP'
            <?php
            function foo()
            {
            }

            PHP;

        self::assertSame($expected, $this->fix($input));
    }

    public function testWrappedSignatureBraceMovesToOwnLine() : void
    {
        $input = <<<'PHP'
            <?php
            function bar(
                int $a,
                int $b
            ) {
                return $a + $b;
            }

            PHP;

        $expected = <<<'PHP'
            <?php
            function bar(
                int $a,
                int $b
            )
            {
                return $a + $b;
            }

            PHP;

        self::assertSame($expected, $this->fix($input));
    }

    public function testAnonymousFunctionsAreNotForcedToNextLine() : void
    {
        $code = <<<'PHP'
            <?php
            $f = function () {
                return 1;
            };

            PHP;

        // functions_opening_brace => next_line must not touch closures.
        self::assertSame($code, $this->fix($code));
    }

    public function testSameLineStillCollapsesAllmanBrace() : void
    {
        $input = <<<'PHP'
            <?php
            function foo()
            {
            }

            PHP;

        $expected = <<<'PHP'
            <?php
            function foo() {
            }

            PHP;

        self::assertSame(
            $expected,
            $this->fix($input, ['functions_opening_brace' => 'same_line']),
        );
    }
}
