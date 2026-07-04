<?php

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;
use LBHurtado\XAction\Contracts\ActionTargetResolverContract;
use LBHurtado\XAction\Data\ActionData;
use LBHurtado\XAction\Data\ActionTargetData;
use LBHurtado\XAction\Exceptions\InvalidActionTargetException;
use LBHurtado\XAction\Exceptions\UnsupportedActionTargetException;
use LBHurtado\XAction\Routing\ActionTargetResolver;

beforeEach(function () {
    Route::get('/claims/{claim}', fn (string $claim): string => $claim)->name('claims.show');
    Route::post('/claims/{claim}/confirm', fn (string $claim): string => $claim)->name('claims.confirm');
    Route::get('/claimant/{claim}/signed', fn (string $claim): string => $claim)->name('claims.signed');
});

it('resolves route targets into URL-ready redirectable target data', function () {
    $resolver = app(ActionTargetResolverContract::class);
    $action = new ActionData(
        key: 'claim.show',
        label: 'View claim',
        target: new ActionTargetData(
            type: ActionTargetData::TypeRoute,
            route: 'claims.show',
            parameters: ['claim' => 'claim-1'],
            method: 'GET',
        ),
    );

    $resolved = $resolver->resolve($action);

    expect($resolved->action_key)->toBe('claim.show')
        ->and($resolved->type)->toBe(ActionTargetData::TypeRoute)
        ->and($resolved->url)->toEndWith('/claims/claim-1')
        ->and($resolved->method)->toBe('GET')
        ->and($resolved->redirectable)->toBeTrue()
        ->and($resolved->external)->toBeFalse()
        ->and($resolved->meta['target_semantics'])->toBe([
            'descriptor_only' => true,
            'transport_only' => false,
            'executes_workflow' => false,
            'requires_host_authorization' => true,
            'external_target' => false,
            'redirectable' => true,
            'invokes_connector' => false,
        ]);
});

it('resolves signed route targets without executing the target route', function () {
    $resolver = new ActionTargetResolver(app('url'), app('redirect'));
    $action = new ActionData(
        key: 'claim.signed',
        label: 'Open signed claim',
        target: new ActionTargetData(
            type: ActionTargetData::TypeSignedRoute,
            route: 'claims.signed',
            parameters: ['claim' => 'claim-1'],
        ),
    );

    $resolved = $resolver->resolve($action);

    expect($resolved->url)->toContain('/claimant/claim-1/signed')
        ->and($resolved->url)->toContain('signature=')
        ->and($resolved->redirectable)->toBeTrue()
        ->and($resolved->external)->toBeFalse()
        ->and($resolved->meta['target_semantics']['requires_host_authorization'])->toBeTrue()
        ->and($resolved->meta['target_semantics']['executes_workflow'])->toBeFalse();
});

it('resolves external urls mobile deep links and api urls as transport targets only', function (ActionTargetData $target, string $expectedUrl, bool $external) {
    $resolver = new ActionTargetResolver(app('url'), app('redirect'));
    $action = new ActionData(
        key: 'claim.transport',
        label: 'Continue',
        target: $target,
    );

    $resolved = $resolver->resolve($action);

    expect($resolved->url)->toBe($expectedUrl)
        ->and($resolved->redirectable)->toBeTrue()
        ->and($resolved->external)->toBe($external)
        ->and($resolved->meta['target_semantics']['transport_only'])->toBeTrue()
        ->and($resolved->meta['target_semantics']['external_target'])->toBe($external)
        ->and($resolved->meta['target_semantics']['requires_host_authorization'])->toBeTrue()
        ->and($resolved->meta['target_semantics']['executes_workflow'])->toBeFalse();
})->with([
    'external url' => [
        new ActionTargetData(type: ActionTargetData::TypeExternalUrl, url: 'https://example.test/continue'),
        'https://example.test/continue',
        true,
    ],
    'mobile deep link' => [
        new ActionTargetData(type: ActionTargetData::TypeMobileDeepLink, url: 'xchange://claims/claim-1'),
        'xchange://claims/claim-1',
        true,
    ],
    'api url' => [
        new ActionTargetData(type: ActionTargetData::TypeApi, url: '/api/claims/claim-1'),
        '/api/claims/claim-1',
        false,
    ],
]);

it('creates redirect responses for redirectable targets', function () {
    $resolver = new ActionTargetResolver(app('url'), app('redirect'));
    $action = new ActionData(
        key: 'claim.external',
        label: 'Continue externally',
        target: new ActionTargetData(
            type: ActionTargetData::TypeExternalUrl,
            url: 'https://example.test/continue',
        ),
    );

    $response = $resolver->redirect($action);

    expect($response)->toBeInstanceOf(RedirectResponse::class)
        ->and($response->getTargetUrl())->toBe('https://example.test/continue');
});

it('interprets action router and connector targets without executing them or making them redirectable', function (ActionTargetData $target) {
    $resolver = new ActionTargetResolver(app('url'), app('redirect'));
    $action = new ActionData(
        key: 'claim.connector',
        label: 'Continue',
        target: $target,
    );

    $resolved = $resolver->resolve($action);

    expect($resolved->url)->toBeNull()
        ->and($resolved->redirectable)->toBeFalse()
        ->and($resolved->external)->toBeFalse()
        ->and($resolved->meta)->toHaveKey('operation')
        ->and($resolved->meta['target_semantics'])->toBe([
            'descriptor_only' => true,
            'transport_only' => false,
            'executes_workflow' => false,
            'requires_host_authorization' => true,
            'external_target' => false,
            'redirectable' => false,
            'invokes_connector' => false,
        ]);
})->with([
    'action router' => [
        new ActionTargetData(
            type: ActionTargetData::TypeActionRouter,
            operation: 'claim.confirm',
            payload: ['claim' => 'claim-1'],
        ),
    ],
    'connector' => [
        new ActionTargetData(
            type: ActionTargetData::TypeConnector,
            connector: 'webhook',
            operation: 'notify',
            payload: ['claim' => 'claim-1'],
        ),
    ],
]);

it('fails closed for missing route or url data', function (ActionTargetData $target) {
    $resolver = new ActionTargetResolver(app('url'), app('redirect'));

    $resolver->resolve(new ActionData(
        key: 'claim.invalid',
        label: 'Invalid',
        target: $target,
    ));
})->with([
    'route without route name' => [new ActionTargetData(type: ActionTargetData::TypeRoute)],
    'external url without url' => [new ActionTargetData(type: ActionTargetData::TypeExternalUrl)],
])->throws(InvalidActionTargetException::class);

it('fails closed for unsupported target types', function () {
    $resolver = new ActionTargetResolver(app('url'), app('redirect'));

    $resolver->resolve(new ActionData(
        key: 'claim.unknown',
        label: 'Unknown',
        target: new ActionTargetData(type: 'unknown_target'),
    ));
})->throws(UnsupportedActionTargetException::class);

it('keeps target routing independent from package routes controllers persistence connectors and ui', function () {
    $packageRoot = dirname(__DIR__, 2);

    expect(is_dir($packageRoot.'/routes'))->toBeFalse()
        ->and(is_dir($packageRoot.'/src/Http'))->toBeFalse()
        ->and(is_dir($packageRoot.'/database'))->toBeFalse()
        ->and(is_dir($packageRoot.'/src/Models'))->toBeFalse()
        ->and(is_dir($packageRoot.'/src/Connectors'))->toBeFalse()
        ->and(is_dir($packageRoot.'/resources/js'))->toBeFalse();
});
