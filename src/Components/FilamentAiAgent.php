<?php

namespace LikeABas\FilamentAiAgent\Components;

use Composer\InstalledVersions;
use Illuminate\Support\Str;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\ConversationStore;
use Laravel\Ai\Contracts\VerifiesConversationOwnership;
use Laravel\Ai\Messages\Message;
use Laravel\Ai\Models\Conversation;
use Laravel\Ai\Models\ConversationMessage;
use Laravel\Ai\Streaming\Events\TextDelta;
use Laravel\Ai\Streaming\Events\ToolCall;
use Laravel\Ai\Streaming\Events\ToolResult;
use LikeABas\FilamentAiAgent\FilamentAiAgentPlugin;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Session;
use Livewire\Component;
use Throwable;

class FilamentAiAgent extends Component
{
    #[Locked]
    public string $name;

    #[Locked]
    public string $buttonText;

    #[Locked]
    public string $buttonIcon;

    #[Locked]
    public string $sendingText;

    #[Locked]
    public array $messages;

    #[Session]
    public string $question;

    public string $questionContext;

    #[Locked]
    public bool $pageWatcherEnabled;

    #[Locked]
    public string $pageWatcherSelector;

    public string $winWidth;

    public string $winPosition;

    public bool $showPositionBtn;

    public bool $panelHidden;

    #[Locked]
    public string|bool $logoUrl;

    #[Locked]
    public bool $isStreaming = false;

    #[Locked]
    public string $streamedContent = '';

    #[Locked]
    public ?string $toolStatus = null;

    #[Locked]
    public ?string $errorMessage = null;

    private string $sessionKey;

    public function __construct()
    {
        $this->sessionKey = auth()->id().'-filament-ai-agent';
    }

    public function mount(): void
    {
        $this->panelHidden = session($this->sessionKey.'-panelHidden', true);
        $this->winWidth = session(
            $this->sessionKey.'-winWidth',
            'width:'.filament('filament-ai-agent')->getDefaultPanelWidth().';',
        );
        $this->winPosition = session($this->sessionKey.'-winPosition', '');
        $this->showPositionBtn = $this->winWidth !== 'width:100%;';
        $this->messages = $this->loadConversationMessages();
        $this->question = '';
        $this->name = filament('filament-ai-agent')->getBotName();
        $this->buttonText = filament('filament-ai-agent')->getButtonText();
        $this->buttonIcon = filament('filament-ai-agent')->getButtonIcon();
        $this->sendingText = filament('filament-ai-agent')->getSendingText();
        $this->questionContext = '';
        $this->pageWatcherEnabled = filament('filament-ai-agent')->isPageWatcherEnabled();
        $this->pageWatcherSelector = filament('filament-ai-agent')->getPageWatcherSelector();
        $this->logoUrl = filament('filament-ai-agent')->getLogoUrl();
    }

    public function render()
    {
        return view('filament-ai-agent::livewire.chat-bot');
    }

    public function sendMessage(): void
    {
        $question = trim($this->question);

        if (! filament('filament-ai-agent')->isEnabled()) {
            return;
        }

        if ($this->isStreaming) {
            return;
        }

        if ($question === '') {
            $this->question = '';

            return;
        }

        $this->question = '';
        $this->errorMessage = null;
        $this->isStreaming = true;
        $this->streamedContent = '';
        $this->toolStatus = null;
        $this->streamPendingUserMessage($question);
        $this->streamLiveReply();
        $assistantMessage = $this->chat($question);
        $this->messages[] = [
            'role' => 'user',
            'content' => $question,
        ];
        $this->messages[] = $assistantMessage;
        $this->isStreaming = false;
        $this->streamedContent = '';
        $this->toolStatus = null;
        $this->dispatch('sendmessage');
    }

    public function changeWinWidth(): void
    {
        if ($this->winWidth == 'width:'.filament('filament-ai-agent')->getDefaultPanelWidth().';') {
            $this->winWidth = 'width:100%;';
            $this->showPositionBtn = false;
        } else {
            $this->winWidth = 'width:'.filament('filament-ai-agent')->getDefaultPanelWidth().';';
            $this->showPositionBtn = true;
        }

        session([$this->sessionKey.'-winWidth' => $this->winWidth]);
    }

    public function changeWinPosition(): void
    {
        if ($this->winPosition != 'left') {
            $this->winPosition = 'left';
        } else {
            $this->winPosition = '';
        }

        session([$this->sessionKey.'-winPosition' => $this->winPosition]);
    }

    public function resetSession(): void
    {
        session()->forget($this->sessionKey.'-conversation');
        session([$this->sessionKey.'-new-session' => true]);
        $this->messages = $this->getDefaultMessages();
        $this->errorMessage = null;
        $this->streamedContent = '';
        $this->toolStatus = null;
        $this->isStreaming = false;
    }

    public function togglePanel(): void
    {
        $this->panelHidden = ! $this->panelHidden;
        session([$this->sessionKey.'-panelHidden' => $this->panelHidden]);

        if (! $this->panelHidden) {
            $this->dispatch('fia-opened');
        }
    }

    /**
     * @return array{role: string, content: string}
     */
    protected function chat(string $question): array
    {
        $plugin = filament('filament-ai-agent');
        $agentClass = $plugin->getAgent();
        $agent = app($agentClass);
        $user = auth()->user();

        $prompt = $this->promptWithContext($question, $plugin);

        if (method_exists($agent, 'continueOrStart') && $user) {
            $conversationId = session($this->sessionKey.'-new-session')
                ? null
                : session($this->sessionKey.'-conversation');

            if (is_string($conversationId) && ! $this->conversationBelongsToCurrentUser($conversationId)) {
                session()->forget($this->sessionKey.'-conversation');
                $conversationId = null;
            }

            $agent = $conversationId
                ? $agent->continue($conversationId, as: $user)
                : $agent->forUser($user);
        }

        try {
            $this->streamLiveReply();

            $stream = $agent->stream(
                $prompt,
                model: $plugin->getModel(),
            );

            foreach ($stream as $event) {
                if ($event instanceof ToolCall) {
                    $this->toolStatus = $this->humanizeToolName($event->toolCall->name);
                    $this->streamLiveReply();
                }

                if ($event instanceof ToolResult) {
                    $this->toolStatus = null;
                    $this->streamLiveReply();
                }

                if ($event instanceof TextDelta) {
                    $this->streamedContent .= $event->delta;
                    $this->streamLiveReply();
                }
            }

            $stream->then(function ($response) use ($question, $prompt): void {
                if ($response->conversationId) {
                    session([
                        $this->sessionKey.'-conversation' => $response->conversationId,
                        $this->sessionKey.'-new-session' => false,
                    ]);
                }

                $this->rememberVisibleUserMessage($question, $prompt, $response->userMessageId);
                $this->rememberConversationTitle($question);
            });

            $content = trim($this->streamedContent) !== ''
                ? $this->streamedContent
                : (string) ($stream->text ?? '');

            return [
                'role' => 'assistant',
                'content' => $content,
            ];
        } catch (Throwable $exception) {
            report($exception);

            $this->rememberVisibleUserMessage($question, $prompt);
            $this->errorMessage = __('filament-ai-agent::translations.error');

            return [
                'role' => 'assistant',
                'content' => $this->errorMessage,
            ];
        }
    }

    protected function streamPendingUserMessage(string $question): void
    {
        $this->streamToTarget(
            'fia-pending-user',
            '#fia-pending-user',
            view('filament-ai-agent::livewire.partials.user-stream', [
                'content' => $question,
            ])->render(),
        );
    }

    protected function streamLiveReply(): void
    {
        $this->streamToTarget(
            'fia-live-reply',
            '#fia-live-reply',
            view('filament-ai-agent::livewire.partials.assistant-stream', [
                'content' => $this->streamedContent,
                'toolStatus' => $this->toolStatus,
                'sendingText' => $this->sendingText,
                'name' => $this->name,
                'logoUrl' => $this->logoUrl,
            ])->render(),
        );
    }

    protected function streamToTarget(string $name, string $selector, string $html): void
    {
        $livewireVersion = InstalledVersions::getPrettyVersion('livewire/livewire') ?? '3.0.0';

        if (version_compare($livewireVersion, '4.0.0', '>=')) {
            $this->stream($html, replace: true, el: $selector);

            return;
        }

        $this->stream($name, $html, true);
    }

    protected function humanizeToolName(string $name): string
    {
        return (string) Str::of(class_basename($name))
            ->beforeLast('Tool')
            ->headline();
    }

    protected function loadConversationMessages(): array
    {
        if (session($this->sessionKey.'-new-session')) {
            return $this->getDefaultMessages();
        }

        $plugin = filament('filament-ai-agent');
        $agentClass = $plugin->getAgent();
        $agent = app($agentClass);
        $user = auth()->user();

        if (! $user || ! $agent instanceof Conversational || ! method_exists($agent, 'continueLastConversation')) {
            return $this->getDefaultMessages();
        }

        $conversationId = session($this->sessionKey.'-conversation');

        if (is_string($conversationId) && ! $this->conversationBelongsToCurrentUser($conversationId)) {
            session()->forget($this->sessionKey.'-conversation');
            $conversationId = null;
        }

        $agent = $conversationId
            ? $agent->continue($conversationId, as: $user)
            : $agent->continueLastConversation($user);

        $this->rewriteVisibleUserMessages($agent->currentConversation());

        $messages = collect($agent->messages())
            ->map(function (Message $message) {
                return [
                    'role' => $message->role->value,
                    'content' => $this->visibleMessageContent($message->role->value, $message->content),
                ];
            })
            ->filter(fn (array $message) => in_array($message['role'], ['user', 'assistant'], true))
            ->filter(fn (array $message) => filled($message['content']))
            ->values()
            ->all();

        if ($messages === []) {
            return $this->getDefaultMessages();
        }

        return $messages;
    }

    protected function getDefaultMessages(): array
    {
        return filament('filament-ai-agent')->getStartMessage()
            ? [
                ['role' => 'assistant', 'content' => filament('filament-ai-agent')->getStartMessage()],
            ]
            : [];
    }

    protected function visibleMessageContent(string $role, ?string $content): string
    {
        $content = (string) $content;

        if ($role !== 'user') {
            return $content;
        }

        return $this->stripPromptContext($content);
    }

    protected function stripPromptContext(string $content): string
    {
        $plugin = filament('filament-ai-agent');
        $pageWatcherMessage = $plugin->getPageWatcherMessage();
        $systemMessage = $plugin->getSystemMessage();
        $cutAt = null;

        foreach ([$systemMessage, $pageWatcherMessage] as $marker) {
            if ($marker === '') {
                continue;
            }

            $position = strpos($content, $marker);

            if ($position === false || $position === 0) {
                continue;
            }

            $cutAt = $cutAt === null ? $position : min($cutAt, $position);
        }

        if ($cutAt !== null) {
            return trim(substr($content, 0, $cutAt));
        }

        if ($pageWatcherMessage !== '' && str_starts_with($content, $pageWatcherMessage)) {
            $afterContext = Str::after($content, $pageWatcherMessage);

            if (preg_match('/\nPage URL: [^\n]*\n\n(.*)\z/s', $afterContext, $matches) === 1) {
                return trim($matches[1]);
            }
        }

        if ($systemMessage !== '' && str_starts_with($content, $systemMessage."\n\n")) {
            return $this->stripPromptContext(trim(Str::after($content, $systemMessage."\n\n")));
        }

        return $content;
    }

    protected function rememberVisibleUserMessage(string $question, string $prompt, ?string $userMessageId = null): void
    {
        $conversationId = session($this->sessionKey.'-conversation');

        if (! $this->conversationBelongsToCurrentUser(is_string($conversationId) ? $conversationId : null)) {
            return;
        }

        $message = is_string($userMessageId) && $userMessageId !== ''
            ? ConversationMessage::query()->find($userMessageId)
            : ConversationMessage::query()
                ->where('conversation_id', $conversationId)
                ->where('role', 'user')
                ->orderByDesc('id')
                ->first();

        if (! $message) {
            return;
        }

        if ($message->conversation_id !== $conversationId) {
            return;
        }

        if ($message->content === $question) {
            return;
        }

        if ($message->content !== $prompt) {
            return;
        }

        $message->forceFill([
            'content' => $question,
        ])->save();
    }

    protected function rememberConversationTitle(string $question): void
    {
        $conversationId = session($this->sessionKey.'-conversation');

        if (! $this->conversationBelongsToCurrentUser(is_string($conversationId) ? $conversationId : null)) {
            return;
        }

        $userMessageCount = ConversationMessage::query()
            ->where('conversation_id', $conversationId)
            ->where('role', 'user')
            ->count();

        if ($userMessageCount !== 1) {
            return;
        }

        Conversation::query()
            ->whereKey($conversationId)
            ->update([
                'title' => Str::limit($question, 100, preserveWords: true),
            ]);
    }

    protected function rewriteVisibleUserMessages(?string $conversationId): void
    {
        if (! $this->conversationBelongsToCurrentUser($conversationId)) {
            return;
        }

        ConversationMessage::query()
            ->where('conversation_id', $conversationId)
            ->where('role', 'user')
            ->get()
            ->each(function (ConversationMessage $message): void {
                $visible = $this->stripPromptContext((string) $message->content);

                if ($visible === $message->content) {
                    return;
                }

                $message->forceFill([
                    'content' => $visible,
                ])->save();
            });
    }

    protected function promptWithContext(string $question, FilamentAiAgentPlugin $plugin): string
    {
        $contextParts = [];

        if ($plugin->getSystemMessage() !== '') {
            $contextParts[] = $plugin->getSystemMessage();
        }

        if ($plugin->isPageWatcherEnabled() && filled($this->questionContext)) {
            $contextParts[] = $plugin->getPageWatcherMessage().Str::limit($this->questionContext, 20000, '');
        }

        if ($contextParts === []) {
            return $question;
        }

        return $question."\n\n".implode("\n\n", $contextParts);
    }

    protected function conversationBelongsToCurrentUser(?string $conversationId): bool
    {
        $user = auth()->user();

        if (! $user || ! is_string($conversationId) || $conversationId === '') {
            return false;
        }

        $store = resolve(ConversationStore::class);

        if (! $store instanceof VerifiesConversationOwnership) {
            return false;
        }

        return $store->conversationBelongsTo(
            $conversationId,
            Conversation::participantType($user),
            Conversation::participantKey($user),
        );
    }
}
