<?php

it('lists every English API error code in the documentation', function () {
    $root = dirname(__DIR__, 2);
    $errorCodes = require $root.'/lang/en/errors.php';
    $documentation = file_get_contents($root.'/docs/api/error-codes.md');

    expect($documentation)->toBeString();

    $undocumentedCodes = array_values(array_filter(
        array_keys($errorCodes),
        fn (string $code): bool => ! str_contains($documentation, "`{$code}`"),
    ));

    expect($undocumentedCodes)->toBe([]);
});
