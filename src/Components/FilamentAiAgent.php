<?php

namespace LikeABas\FilamentAiAgent\Components;

use Composer\InstalledVersions;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Messages\Message;
use Laravel\Ai\Streaming\Events\TextDelta;
use Laravel\Ai\Streaming\Events\ToolCall;
use Laravel\Ai\Streaming\Events\ToolResult;
use Livewire\Attributes\Session;
use Livewire\Component;
use Throwable;

class FilamentAiAgent extends Component
{
    public string $name;

    public string $buttonText;

    public string $buttonIcon;

    public string $sendingText;

    public array $messages;

    #[Session]
    public string $question;

    public string $questionContext;

    public bool $pageWatcherEnabled;

    public string $pageWatcherSelector;

    public string $winWidth;

    public string $winPosition;

    public bool $showPositionBtn;

    public bool $panelHidden;

    public string|bool $logoUrl;

    public bool $isStreaming = false;

    public string $streamedContent = '';

    public ?string $toolStatus = null;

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
        if (empty(trim($this->question))) {
            $this->question = '';

            return;
        }

        $this->errorMessage = null;
        $this->messages[] = [
            'role' => 'user',
            'content' => $this->question,
        ];

        $this->isStreaming = true;
        $this->streamedContent = '';
        $this->toolStatus = null;
        $this->streamPendingUserMessage();
        $this->streamLiveReply();
        $this->chat();
        $this->question = '';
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

    protected function chat(): void
    {
        $plugin = filament('filament-ai-agent');
        $agentClass = $plugin->getAgent();
        $agent = app($agentClass);
        $user = auth()->user();

        $prompt = $this->question;

        if ($plugin->isPageWatcherEnabled()) {
            $prompt = $plugin->getPageWatcherMessage().$this->questionContext."\n\n".$prompt;
            Log::info($this->questionContext);
        }

        if ($plugin->getSystemMessage() !== '') {
            $prompt = $plugin->getSystemMessage()."\n\n".$prompt;
        }

        if (method_exists($agent, 'continueOrStart') && $user) {
            $conversationId = session($this->sessionKey.'-new-session')
                ? null
                : session($this->sessionKey.'-conversation');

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

            $stream->then(function ($response): void {
                if ($response->conversationId) {
                    session([
                        $this->sessionKey.'-conversation' => $response->conversationId,
                        $this->sessionKey.'-new-session' => false,
                    ]);
                }
            });

            $content = trim($this->streamedContent) !== ''
                ? $this->streamedContent
                : (string) ($stream->text ?? '');

            $this->messages[] = [
                'role' => 'assistant',
                'content' => $content,
            ];
        } catch (Throwable $exception) {
            report($exception);

            $this->errorMessage = __('filament-ai-agent::translations.error');
            $this->messages[] = [
                'role' => 'assistant',
                'content' => $this->errorMessage,
            ];
        }
    }

    protected function streamPendingUserMessage(): void
    {
        $this->streamToTarget(
            'fia-pending-user',
            '#fia-pending-user',
            view('filament-ai-agent::livewire.partials.user-stream', [
                'content' => $this->question,
            ])->render(),
        );

        $this->dispatch('fia-stream');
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

        $this->dispatch('fia-stream');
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

        $agent = $conversationId
            ? $agent->continue($conversationId, as: $user)
            : $agent->continueLastConversation($user);

        $messages = collect($agent->messages())
            ->map(function (Message $message) {
                return [
                    'role' => $message->role->value,
                    'content' => $message->content,
                ];
            })
            ->filter(fn (array $message) => in_array($message['role'], ['user', 'assistant'], true))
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
}
