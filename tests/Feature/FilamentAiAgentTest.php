<?php

use Laravel\Ai\Models\Conversation;
use Laravel\Ai\Models\ConversationMessage;
use LikeABas\FilamentAiAgent\Components\FilamentAiAgent;
use LikeABas\FilamentAiAgent\Tests\Fixtures\TestAgent;
use LikeABas\FilamentAiAgent\Tests\Fixtures\User;
use Livewire\Livewire;

it('renders the chat panel for an enabled plugin', function () {
    Livewire::test(FilamentAiAgent::class)
        ->assertSuccessful()
        ->assertSee('AI Agent')
        ->assertSee('Ask AI');
});

it('shows the configured start message', function () {
    filament('filament-ai-agent')->startMessage('Hello sir! How can I help you today?');

    Livewire::test(FilamentAiAgent::class)
        ->assertSet('messages', [
            ['role' => 'assistant', 'content' => 'Hello sir! How can I help you today?'],
        ])
        ->assertSee('Hello sir! How can I help you today?');
});

it('does not send an empty question', function () {
    Livewire::test(FilamentAiAgent::class)
        ->set('question', '   ')
        ->call('sendMessage')
        ->assertSet('question', '')
        ->assertSet('messages', []);

    TestAgent::assertNeverPrompted();
});

it('does not send a message when the plugin is disabled', function () {
    filament('filament-ai-agent')->enabled(false);

    Livewire::test(FilamentAiAgent::class)
        ->set('question', 'Hello')
        ->call('sendMessage')
        ->assertSet('messages', []);

    TestAgent::assertNeverPrompted();
});

it('does not send a message while a reply is already streaming', function () {
    $component = app(FilamentAiAgent::class);
    $component->mount();
    $component->question = 'Hello';
    $component->isStreaming = true;

    $component->sendMessage();

    TestAgent::assertNeverPrompted();

    expect($component->question)->toBe('Hello');
});

it('sends a question to the agent and stores the visible conversation', function () {
    TestAgent::fake(['The company is Acme Corporation.']);

    Livewire::test(FilamentAiAgent::class)
        ->set('question', 'Which company is this?')
        ->call('sendMessage')
        ->assertSet('question', '')
        ->assertSet('isStreaming', false)
        ->assertSet('errorMessage', null)
        ->assertSee('Which company is this?')
        ->assertSee('The company is Acme Corporation.');

    TestAgent::assertPrompted('Which company is this?');

    $conversationId = session($this->conversationSessionKey());

    expect($conversationId)->toBeString()
        ->and(Conversation::query()->find($conversationId)?->title)->toBe('Which company is this?')
        ->and(ConversationMessage::query()->where('conversation_id', $conversationId)->where('role', 'user')->value('content'))
        ->toBe('Which company is this?');
});

it('adds page context to the prompt and keeps it out of the visible history', function () {
    filament('filament-ai-agent')
        ->pageWatcherEnabled(true)
        ->systemMessage('Answer briefly.');

    TestAgent::fake(['Acme Corporation']);

    Livewire::test(FilamentAiAgent::class)
        ->set('questionContext', "Dashboard\nAcme Corporation\nPage URL: https://example.test/admin/users/1")
        ->set('question', 'What is the company name on this page?')
        ->call('sendMessage')
        ->assertSee('What is the company name on this page?')
        ->assertDontSee('Page URL:')
        ->assertDontSee('Answer briefly.');

    TestAgent::assertPrompted(function ($prompt) {
        return str_starts_with($prompt->prompt, 'What is the company name on this page?')
            && str_contains($prompt->prompt, 'Answer briefly.')
            && str_contains($prompt->prompt, 'Acme Corporation');
    });

    $conversationId = session($this->conversationSessionKey());

    expect(ConversationMessage::query()->where('conversation_id', $conversationId)->where('role', 'user')->value('content'))
        ->toBe('What is the company name on this page?')
        ->and(Conversation::query()->find($conversationId)?->title)->toBe('What is the company name on this page?');
});

it('strips html from rendered chat messages', function () {
    TestAgent::fake(['Safe **reply** <img src=x onerror=alert(1)>']);

    Livewire::test(FilamentAiAgent::class)
        ->set('question', 'Show <img src=x onerror=alert(1)> **bold**')
        ->call('sendMessage')
        ->assertSeeHtml('<strong>bold</strong>')
        ->assertSeeHtml('<strong>reply</strong>')
        ->assertDontSeeHtml('onerror')
        ->assertDontSeeHtml('<img src=x');
});

it('shows an error message when the agent fails', function () {
    TestAgent::fake(function () {
        throw new RuntimeException('provider down');
    });

    Livewire::test(FilamentAiAgent::class)
        ->set('question', 'Hello')
        ->call('sendMessage')
        ->assertSet('errorMessage', 'Something went wrong while contacting the assistant. Please try again.')
        ->assertSee('Something went wrong while contacting the assistant. Please try again.');
});

it('continues the same conversation on the next message', function () {
    TestAgent::fake(['First reply', 'Second reply']);

    Livewire::test(FilamentAiAgent::class)
        ->set('question', 'First question')
        ->call('sendMessage')
        ->set('question', 'Second question')
        ->call('sendMessage')
        ->assertSee('First question')
        ->assertSee('Second question')
        ->assertSee('First reply')
        ->assertSee('Second reply');

    $conversationId = session($this->conversationSessionKey());

    expect(Conversation::query()->count())->toBe(1)
        ->and(ConversationMessage::query()->where('conversation_id', $conversationId)->where('role', 'user')->count())->toBe(2);

    TestAgent::assertPromptedTimes(2);
});

it('starts a new session without deleting the stored conversation', function () {
    TestAgent::fake(['First reply']);

    $component = Livewire::test(FilamentAiAgent::class)
        ->set('question', 'First question')
        ->call('sendMessage');

    $conversationId = session($this->conversationSessionKey());

    $component
        ->call('resetSession')
        ->assertSet('messages', [])
        ->assertSet('errorMessage', null);

    expect(session($this->user->getAuthIdentifier().'-filament-ai-agent-new-session'))->toBeTrue()
        ->and(Conversation::query()->find($conversationId))->not->toBeNull();
});

it('does not load another users conversation from the session', function () {
    TestAgent::fake(['Secret reply']);

    Livewire::test(FilamentAiAgent::class)
        ->set('question', 'Secret question')
        ->call('sendMessage');

    $foreignConversationId = session($this->conversationSessionKey());

    $otherUser = User::query()->create([
        'name' => 'Other Admin',
        'email' => 'other@example.test',
        'password' => 'password',
    ]);

    $this->actingAs($otherUser);

    session([
        $otherUser->getAuthIdentifier().'-filament-ai-agent-conversation' => $foreignConversationId,
    ]);

    Livewire::test(FilamentAiAgent::class)
        ->assertDontSee('Secret question')
        ->assertDontSee('Secret reply')
        ->assertSet('messages', []);

    expect(session($otherUser->getAuthIdentifier().'-filament-ai-agent-conversation'))->toBeNull();
});

it('hides the chat component when the plugin is disabled', function () {
    filament('filament-ai-agent')->enabled(false);

    $html = view('filament-ai-agent::components.filament-ai-agent')->render();

    expect($html)->not->toContain('filament-ai-agent-window');
});

it('renders the chat component when the plugin is enabled', function () {
    $html = view('filament-ai-agent::components.filament-ai-agent')->render();

    expect($html)->toContain('filament-ai-agent-window');
});
