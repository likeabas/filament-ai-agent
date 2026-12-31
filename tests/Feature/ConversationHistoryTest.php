<?php

use Laravel\Ai\Models\ConversationMessage;
use LikeABas\FilamentAiAgent\Components\FilamentAiAgent;
use LikeABas\FilamentAiAgent\Tests\Fixtures\TestAgent;
use Livewire\Livewire;

it('reloads the visible conversation without page context', function () {
    filament('filament-ai-agent')->pageWatcherEnabled(true);

    TestAgent::fake(['Acme Corporation']);

    Livewire::test(FilamentAiAgent::class)
        ->set('questionContext', "Dashboard\nAcme Corporation\nPage URL: https://example.test/admin")
        ->set('question', 'What is the company name on this page?')
        ->call('sendMessage');

    Livewire::test(FilamentAiAgent::class)
        ->assertSee('What is the company name on this page?')
        ->assertSee('Acme Corporation')
        ->assertDontSee('Page URL:')
        ->assertDontSee('additional context');
});

it('strips stored prompt context when reloading a conversation', function () {
    filament('filament-ai-agent')->pageWatcherEnabled(true);

    TestAgent::fake(['Acme Corporation']);

    Livewire::test(FilamentAiAgent::class)
        ->set('questionContext', "Dashboard\nAcme Corporation\nPage URL: https://example.test/admin")
        ->set('question', 'What is the company name on this page?')
        ->call('sendMessage');

    $conversationId = session($this->conversationSessionKey());

    ConversationMessage::query()
        ->where('conversation_id', $conversationId)
        ->where('role', 'user')
        ->update([
            'content' => "What is the company name on this page?\n\nThis is the plain text the user can see on the page, use it as additional context for the user message above:\n\nAcme Corporation\nPage URL: https://example.test/admin",
        ]);

    Livewire::test(FilamentAiAgent::class)
        ->assertSee('What is the company name on this page?')
        ->assertSee('Acme Corporation')
        ->assertDontSee('Page URL:')
        ->assertDontSee('additional context');

    expect(
        ConversationMessage::query()
            ->where('conversation_id', $conversationId)
            ->where('role', 'user')
            ->value('content')
    )->toBe('What is the company name on this page?');
});

it('does not rewrite a previous user message when a later prompt fails', function () {
    TestAgent::fake(['First reply']);

    Livewire::test(FilamentAiAgent::class)
        ->set('question', 'Previous question')
        ->call('sendMessage');

    $conversationId = session($this->conversationSessionKey());

    filament('filament-ai-agent')->systemMessage('Answer briefly.');

    TestAgent::fake(function () {
        throw new RuntimeException('provider down');
    });

    Livewire::test(FilamentAiAgent::class)
        ->set('question', 'Next question')
        ->call('sendMessage');

    expect(
        ConversationMessage::query()
            ->where('conversation_id', $conversationId)
            ->where('role', 'user')
            ->orderBy('id')
            ->value('content')
    )->toBe('Previous question');
});
