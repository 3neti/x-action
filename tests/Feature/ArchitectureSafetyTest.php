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

it('keeps package dependencies independent from host and journal packages', function () {
    $composer = json_decode(file_get_contents(dirname(__DIR__, 2).'/composer.json'), true);
    $requires = array_merge($composer['require'] ?? [], $composer['require-dev'] ?? []);

    expect($requires)->not->toHaveKeys([
        '3neti/x-change',
        '3neti/x-journal',
        '3neti/x-feedback',
        '3neti/x-campaign',
    ])
        ->and(class_exists('LBHurtado\\XChange\\XChangeServiceProvider'))->toBeFalse()
        ->and(class_exists('LBHurtado\\XJournal\\XJournalServiceProvider'))->toBeFalse()
        ->and(class_exists('LBHurtado\\XFeedback\\XFeedbackServiceProvider'))->toBeFalse()
        ->and(class_exists('LBHurtado\\XCampaign\\XCampaignServiceProvider'))->toBeFalse();
});

it('does not add workflow mutation money movement connector client or claim compiler hooks', function () {
    $srcFiles = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator(dirname(__DIR__, 2).'/src', FilesystemIterator::SKIP_DOTS),
    );
    $paths = [];

    foreach ($srcFiles as $file) {
        if ($file->isFile()) {
            $paths[] = $file->getPathname();
        }
    }

    $joinedPaths = implode("\n", $paths);

    expect($joinedPaths)->not->toContain('/WorkflowMutation')
        ->and($joinedPaths)->not->toContain('/MoneyMovement')
        ->and($joinedPaths)->not->toContain('/ClaimCompiler')
        ->and($joinedPaths)->not->toContain('/Voucher')
        ->and($joinedPaths)->not->toContain('/Connectors');
});
