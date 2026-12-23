<?php

$finder = (new PhpCsFixer\Finder())
    ->in(__DIR__.'/src')
    ->in(__DIR__.'/tests');

$focusedTest = __DIR__.'/tests/Auth/AccountControllerTest.php';
$lineEnding = str_contains((string) file_get_contents($focusedTest), "\r\n") ? "\r\n" : "\n";

return (new PhpCsFixer\Config())
    ->setRiskyAllowed(true)
    ->setFinder($finder)
    ->setLineEnding($lineEnding)
    ->setRules([
        '@Symfony' => true,
        'array_syntax' => ['syntax' => 'short'],
    ]);