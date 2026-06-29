<?php

it('does not scaffold persistence routing controllers connectors or UI in the core grammar slice', function () {
    $packageRoot = dirname(__DIR__, 2);

    expect(is_dir($packageRoot.'/database'))->toBeFalse()
        ->and(is_dir($packageRoot.'/routes'))->toBeFalse()
        ->and(is_dir($packageRoot.'/resources/js'))->toBeFalse()
        ->and(is_dir($packageRoot.'/src/Http'))->toBeFalse()
        ->and(is_dir($packageRoot.'/src/Connectors'))->toBeFalse()
        ->and(is_dir($packageRoot.'/src/Models'))->toBeFalse();
});
