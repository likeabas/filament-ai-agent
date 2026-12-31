<?php

use LikeABas\FilamentAiAgent\FilamentAiAgentPlugin;
use LikeABas\FilamentAiAgent\Tests\Fixtures\TestAgent;

it('uses translated defaults for the chat labels', function () {
    $plugin = FilamentAiAgentPlugin::make();

    expect($plugin->getId())->toBe('filament-ai-agent')
        ->and($plugin->getBotName())->toBe('AI Agent')
        ->and($plugin->getButtonText())->toBe('Ask AI')
        ->and($plugin->getButtonIcon())->toBe('heroicon-m-sparkles')
        ->and($plugin->getSendingText())->toBe('Sending...')
        ->and($plugin->getModel())->toBe('gpt-4o-mini')
        ->and($plugin->getDefaultPanelWidth())->toBe('350px')
        ->and($plugin->isPageWatcherEnabled())->toBeFalse()
        ->and($plugin->getPageWatcherSelector())->toBe('.fi-page')
        ->and($plugin->getStartMessage())->toBeFalse()
        ->and($plugin->getLogoUrl())->toBeFalse();
});

it('resolves plugin options from closures', function () {
    $plugin = FilamentAiAgentPlugin::make()
        ->botName(fn () => 'Helper')
        ->buttonText(fn () => 'Ask Helper')
        ->model(fn () => 'gpt-4o')
        ->enabled(fn () => false)
        ->pageWatcherEnabled(fn () => true);

    expect($plugin->getBotName())->toBe('Helper')
        ->and($plugin->getButtonText())->toBe('Ask Helper')
        ->and($plugin->getModel())->toBe('gpt-4o')
        ->and($plugin->isEnabled())->toBeFalse()
        ->and($plugin->isPageWatcherEnabled())->toBeTrue();
});

it('requires a laravel ai agent class', function () {
    FilamentAiAgentPlugin::make()->getAgent();
})->throws(RuntimeException::class, 'Filament AI Agent requires an agent class.');

it('rejects an agent class that does not implement the ai agent contract', function () {
    FilamentAiAgentPlugin::make()
        ->agent(stdClass::class)
        ->getAgent();
})->throws(RuntimeException::class, 'must implement');

it('returns a valid agent class', function () {
    expect(
        FilamentAiAgentPlugin::make()
            ->agent(TestAgent::class)
            ->getAgent()
    )->toBe(TestAgent::class);
});

it('enables the plugin for authenticated users by default', function () {
    expect(FilamentAiAgentPlugin::make()->isEnabled())->toBeTrue();

    auth()->logout();

    expect(FilamentAiAgentPlugin::make()->isEnabled())->toBeFalse();
});

it('treats empty start messages and logos as disabled', function () {
    $plugin = FilamentAiAgentPlugin::make()
        ->startMessage('')
        ->logoUrl('');

    expect($plugin->getStartMessage())->toBeFalse()
        ->and($plugin->getLogoUrl())->toBeFalse();
});
