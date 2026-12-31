<?php

namespace LikeABas\FilamentAiAgent\Tests;

use BladeUI\Heroicons\BladeHeroiconsServiceProvider;
use BladeUI\Icons\BladeIconsServiceProvider;
use Filament\Actions\ActionsServiceProvider;
use Filament\Facades\Filament;
use Filament\FilamentServiceProvider;
use Filament\Forms\FormsServiceProvider;
use Filament\Infolists\InfolistsServiceProvider;
use Filament\Notifications\NotificationsServiceProvider;
use Filament\Schemas\SchemasServiceProvider;
use Filament\Support\SupportServiceProvider;
use Filament\Tables\TablesServiceProvider;
use Filament\Widgets\WidgetsServiceProvider;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Laravel\Ai\AiServiceProvider;
use LikeABas\FilamentAiAgent\FilamentAiAgentServiceProvider;
use LikeABas\FilamentAiAgent\Tests\Fixtures\AdminPanelProvider;
use LikeABas\FilamentAiAgent\Tests\Fixtures\TestAgent;
use LikeABas\FilamentAiAgent\Tests\Fixtures\User;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::query()->create([
            'name' => 'Ada Admin',
            'email' => 'ada@example.test',
            'password' => 'password',
        ]);

        $this->actingAs($this->user);

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->resetPlugin();

        TestAgent::fake()->preventStrayPrompts();
    }

    protected function getPackageProviders($app): array
    {
        $providers = [
            BladeIconsServiceProvider::class,
            BladeHeroiconsServiceProvider::class,
        ];

        foreach ([
            SupportServiceProvider::class,
            ActionsServiceProvider::class,
            FormsServiceProvider::class,
            InfolistsServiceProvider::class,
            NotificationsServiceProvider::class,
            SchemasServiceProvider::class,
            TablesServiceProvider::class,
            WidgetsServiceProvider::class,
            FilamentServiceProvider::class,
        ] as $provider) {
            if (! class_exists($provider)) {
                continue;
            }

            $providers[] = $provider;
        }

        return [
            ...$providers,
            LivewireServiceProvider::class,
            AiServiceProvider::class,
            FilamentAiAgentServiceProvider::class,
            AdminPanelProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
        $app['config']->set('auth.providers.users.model', User::class);
        $app['config']->set('ai.conversations.generate_title', false);
    }

    protected function defineDatabaseMigrations(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });

        $this->loadMigrationsFrom(__DIR__.'/../vendor/laravel/ai/database/migrations');
    }

    protected function resetPlugin(): void
    {
        filament('filament-ai-agent')
            ->agent(TestAgent::class)
            ->enabled(true)
            ->botName('AI Agent')
            ->buttonText('Ask AI')
            ->buttonIcon('heroicon-m-sparkles')
            ->sendingText('Sending...')
            ->model('gpt-4o-mini')
            ->systemMessage('')
            ->defaultPanelWidth('350px')
            ->pageWatcherEnabled(false)
            ->pageWatcherSelector('.fi-page')
            ->pageWatcherMessage(null)
            ->startMessage(false)
            ->logoUrl(false);
    }

    protected function conversationSessionKey(): string
    {
        return $this->user->getAuthIdentifier().'-filament-ai-agent-conversation';
    }
}
