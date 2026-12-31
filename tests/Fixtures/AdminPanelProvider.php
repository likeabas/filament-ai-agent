<?php

namespace LikeABas\FilamentAiAgent\Tests\Fixtures;

use Filament\Panel;
use Filament\PanelProvider;
use LikeABas\FilamentAiAgent\FilamentAiAgentPlugin;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->plugin(
                FilamentAiAgentPlugin::make()
                    ->agent(TestAgent::class)
                    ->enabled(true),
            );
    }
}
