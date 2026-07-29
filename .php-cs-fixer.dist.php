<?php

declare(strict_types=1);

// Lint this package with its own shared configuration.
$finder = (new PhpCsFixer\Finder())
    ->in([__DIR__ . '/src', __DIR__ . '/tests'])
    ->append([__FILE__])
    ->name('*.php')
    ->ignoreDotFiles(true)
    ->ignoreVCS(true)
;

return require __DIR__ . '/.php-cs-fixer.bondforge.php';
