<?php

use LBHurtado\XAction\Data\ActionContextData;
use LBHurtado\XAction\Data\ActionData;
use LBHurtado\XAction\Data\ActionSubjectData;
use LBHurtado\XAction\Data\ActionTargetData;

it('serializes action data with canonical workflow action fields', function () {
    $action = new ActionData(
        key: 'claim.open_rider',
        label: 'Continue',
        target: new ActionTargetData(
            type: ActionTargetData::TypeExternalUrl,
            url: 'https://example.test/rider',
            method: 'GET',
        ),
        intent: 'continue',
        description: 'Open the next claim rider.',
        icon: 'arrow-right',
        style: 'primary',
        audience: 'claimant',
        surface: 'claim_success',
        channel: 'web',
        expires_at: '2026-06-29T00:00:00+00:00',
        permissions: ['claim.view'],
        conditions: ['claim_status' => 'succeeded'],
        analytics: ['campaign' => 'summer'],
        meta: ['source' => 'test'],
    );

    expect($action->toArray())->toBe([
        'key' => 'claim.open_rider',
        'label' => 'Continue',
        'target' => [
            'type' => 'external_url',
            'route' => null,
            'parameters' => [],
            'url' => 'https://example.test/rider',
            'method' => 'GET',
            'surface' => null,
            'connector' => null,
            'operation' => null,
            'payload' => [],
            'meta' => [],
        ],
        'intent' => 'continue',
        'description' => 'Open the next claim rider.',
        'icon' => 'arrow-right',
        'style' => 'primary',
        'audience' => 'claimant',
        'surface' => 'claim_success',
        'channel' => 'web',
        'expires_at' => '2026-06-29T00:00:00+00:00',
        'permissions' => ['claim.view'],
        'conditions' => ['claim_status' => 'succeeded'],
        'analytics' => ['campaign' => 'summer'],
        'meta' => ['source' => 'test'],
    ]);
});

it('hydrates action data from arrays and normalizes nested targets', function () {
    $action = ActionData::fromArray([
        'key' => 'claim.confirm',
        'label' => 'Confirm',
        'target' => [
            'type' => 'route',
            'route' => 'claims.confirm',
            'parameters' => ['voucher' => 'ABC123'],
            'method' => 'post',
        ],
    ]);

    expect($action)
        ->toBeInstanceOf(ActionData::class)
        ->and($action->target)->toBeInstanceOf(ActionTargetData::class)
        ->and($action->target->method)->toBe('POST')
        ->and($action->permissions)->toBe([])
        ->and($action->meta)->toBe([]);
});

it('retrieves subject data with dot notation across attributes state and meta', function () {
    $subject = new ActionSubjectData(
        type: 'claim',
        id: 'claim-1',
        attributes: ['beneficiary' => ['name' => 'Ada']],
        state: ['status' => 'awaiting_documents'],
        meta: ['source' => ['package' => 'x-action']],
    );

    expect($subject->get('attributes.beneficiary.name'))->toBe('Ada')
        ->and($subject->get('state.status'))->toBe('awaiting_documents')
        ->and($subject->get('meta.source.package'))->toBe('x-action')
        ->and($subject->get('missing', 'fallback'))->toBe('fallback');
});

it('checks context capabilities deterministically', function () {
    $context = new ActionContextData(
        actor_type: 'claimant',
        actor_id: 123,
        capabilities: ['claim.confirm', 'claim.open_rider'],
    );

    expect($context->hasCapability('claim.confirm'))->toBeTrue()
        ->and($context->hasCapability('disbursement.retry'))->toBeFalse();
});
