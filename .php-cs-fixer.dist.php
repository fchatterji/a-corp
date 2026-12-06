<?php

$finder = (new PhpCsFixer\Finder())
    ->in(['Controlers', 'Models', 'Tools', 'bin', 'public', 'tests'])
    ->append([__FILE__]);

return (new PhpCsFixer\Config())
    ->setRules(['@PSR12' => true])
    ->setFinder($finder);
