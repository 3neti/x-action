<?php

namespace LBHurtado\XAction;

use Illuminate\Support\ServiceProvider;
use LBHurtado\XAction\Contracts\ActionHostComposerContract;
use LBHurtado\XAction\Contracts\ActionRecorderContract;
use LBHurtado\XAction\Contracts\ActionRegistryContract;
use LBHurtado\XAction\Contracts\ActionResolverContract;
use LBHurtado\XAction\Contracts\ActionTargetResolverContract;
use LBHurtado\XAction\Recorders\InMemoryActionRecorder;
use LBHurtado\XAction\Registries\ActionRegistry;
use LBHurtado\XAction\Resolvers\ActionResolver;
use LBHurtado\XAction\Routing\ActionTargetResolver;
use LBHurtado\XAction\Support\ActionHostComposer;
use LBHurtado\XAction\Support\ActionRunFactory;
use LBHurtado\XAction\Support\ActionRunJournalHandoffMapper;
use LBHurtado\XAction\Support\ActionRunLifecycle;

final class XActionServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(dirname(__DIR__).'/config/x-action.php', 'x-action');

        $this->app->singleton(ActionRegistryContract::class, function (): ActionRegistry {
            return new ActionRegistry((array) config('x-action.registry.actions', []));
        });

        $this->app->singleton(ActionResolverContract::class, function ($app): ActionResolver {
            return new ActionResolver(
                registry: $app->make(ActionRegistryContract::class),
                container: $app,
                strict: (bool) config('x-action.strict', false),
            );
        });

        $this->app->singleton(ActionRecorderContract::class, InMemoryActionRecorder::class);
        $this->app->singleton(ActionTargetResolverContract::class, ActionTargetResolver::class);
        $this->app->singleton(ActionRunFactory::class);
        $this->app->singleton(ActionRunLifecycle::class);
        $this->app->singleton(ActionRunJournalHandoffMapper::class);
        $this->app->singleton(ActionHostComposerContract::class, ActionHostComposer::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                dirname(__DIR__).'/config/x-action.php' => config_path('x-action.php'),
            ], 'x-action-config');
        }
    }
}
