<?php

namespace LikeABas\FilamentAiAgent;

use LikeABas\FilamentAiAgent\Components\FilamentAiAgent;
use Livewire\Livewire;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class FilamentAiAgentServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('filament-ai-agent')
            ->hasTranslations()
            ->hasViews();
    }

    public function packageBooted(): void
    {
        Livewire::component('fi-filament-ai-agent', FilamentAiAgent::class);
    }
}
