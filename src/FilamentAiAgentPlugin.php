<?php

namespace LikeABas\FilamentAiAgent;

use Closure;
use Filament\Contracts\Plugin;
use Filament\Panel;
use Filament\View\PanelsRenderHook;
use Laravel\Ai\Contracts\Agent;
use RuntimeException;

class FilamentAiAgentPlugin implements Plugin
{
    protected bool|Closure|null $enabled = null;

    protected string|Closure|null $botName = null;

    protected string|Closure|null $buttonText = null;

    protected string|Closure $buttonIcon = 'heroicon-m-sparkles';

    protected string|Closure|null $sendingText = null;

    protected string|Closure $model = 'gpt-4o-mini';

    protected float|Closure|null $temperature = 0.7;

    protected int|Closure|null $maxTokens = null;

    protected string|Closure $systemMessage = '';

    protected string|Closure|null $agent = null;

    protected bool|Closure|null $pageWatcherEnabled = false;

    protected string|Closure $pageWatcherSelector = '.fi-page';

    protected string|Closure|null $pageWatcherMessage = null;

    protected string|Closure $defaultPanelWidth = '350px';

    protected bool|string|Closure|null $startMessage = false;

    protected bool|string|Closure|null $logoUrl = false;

    public static function make(): static
    {
        return app(static::class);
    }

    public function getId(): string
    {
        return 'filament-ai-agent';
    }

    public function register(Panel $panel): void
    {
        $panel
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn () => view('filament-ai-agent::components.filament-ai-agent'),
            );
    }

    public function boot(Panel $panel): void
    {
        //
    }

    public function agent(string|Closure $agent): static
    {
        $this->agent = $agent;

        return $this;
    }

    public function getAgent(): string
    {
        if (is_callable($this->agent)) {
            return ($this->agent)();
        }

        if (! is_string($this->agent) || $this->agent === '') {
            throw new RuntimeException('Filament AI Agent requires an agent class. Call ->agent(YourAgent::class).');
        }

        if (! is_a($this->agent, Agent::class, true)) {
            throw new RuntimeException("[{$this->agent}] must implement ".Agent::class.'.');
        }

        return $this->agent;
    }

    public function enabled(bool|Closure $enabled): static
    {
        $this->enabled = $enabled;

        return $this;
    }

    public function isEnabled(): bool
    {
        if (is_null($this->enabled)) {
            return auth()->check();
        }

        return is_callable($this->enabled) ? ($this->enabled)() : $this->enabled;
    }

    public function botName(string|Closure $name): static
    {
        $this->botName = $name;

        return $this;
    }

    public function getBotName(): string
    {
        if (is_callable($this->botName)) {
            return ($this->botName)();
        }

        return $this->botName ?? __('filament-ai-agent::translations.bot_name');
    }

    public function buttonText(string|Closure $text): static
    {
        $this->buttonText = $text;

        return $this;
    }

    public function getButtonText(): string
    {
        if (is_callable($this->buttonText)) {
            return ($this->buttonText)();
        }

        return $this->buttonText ?? __('filament-ai-agent::translations.button_text');
    }

    public function buttonIcon(string|Closure $icon): static
    {
        $this->buttonIcon = $icon;

        return $this;
    }

    public function getButtonIcon(): string
    {
        if (is_callable($this->buttonIcon)) {
            return ($this->buttonIcon)();
        }

        return $this->buttonIcon;
    }

    public function sendingText(string|Closure $text): static
    {
        $this->sendingText = $text;

        return $this;
    }

    public function getSendingText(): string
    {
        if (is_callable($this->sendingText)) {
            return ($this->sendingText)();
        }

        return $this->sendingText ?? __('filament-ai-agent::translations.sending_text');
    }

    public function model(string|Closure $model): static
    {
        $this->model = $model;

        return $this;
    }

    public function getModel(): string
    {
        if (is_callable($this->model)) {
            return ($this->model)();
        }

        return $this->model;
    }

    public function temperature(float|Closure $temperature): static
    {
        $this->temperature = $temperature;

        return $this;
    }

    public function getTemperature(): ?float
    {
        if (is_callable($this->temperature)) {
            return ($this->temperature)();
        }

        return $this->temperature;
    }

    public function maxTokens(int|Closure $maxTokens): static
    {
        $this->maxTokens = $maxTokens;

        return $this;
    }

    public function getMaxTokens(): ?int
    {
        if (is_callable($this->maxTokens)) {
            return ($this->maxTokens)();
        }

        return $this->maxTokens;
    }

    public function systemMessage(string|Closure $message): static
    {
        $this->systemMessage = $message;

        return $this;
    }

    public function getSystemMessage(): string
    {
        if (is_callable($this->systemMessage)) {
            return ($this->systemMessage)();
        }

        return $this->systemMessage;
    }

    public function defaultPanelWidth(string|Closure $width): static
    {
        $this->defaultPanelWidth = $width;

        return $this;
    }

    public function getDefaultPanelWidth(): string
    {
        if (is_callable($this->defaultPanelWidth)) {
            return ($this->defaultPanelWidth)();
        }

        return $this->defaultPanelWidth;
    }

    public function pageWatcherEnabled(bool|Closure $enabled): static
    {
        $this->pageWatcherEnabled = $enabled;

        return $this;
    }

    public function isPageWatcherEnabled(): bool
    {
        if (is_null($this->pageWatcherEnabled)) {
            return false;
        }

        return is_callable($this->pageWatcherEnabled) ? ($this->pageWatcherEnabled)() : $this->pageWatcherEnabled;
    }

    public function pageWatcherSelector(string|Closure $selector): static
    {
        $this->pageWatcherSelector = $selector;

        return $this;
    }

    public function getPageWatcherSelector(): string
    {
        if (is_callable($this->pageWatcherSelector)) {
            return ($this->pageWatcherSelector)();
        }

        return $this->pageWatcherSelector;
    }

    public function pageWatcherMessage(string|Closure|null $message): static
    {
        $this->pageWatcherMessage = $message;

        return $this;
    }

    public function getPageWatcherMessage(): string
    {
        if (is_callable($this->pageWatcherMessage)) {
            return ($this->pageWatcherMessage)();
        }

        if (is_null($this->pageWatcherMessage)) {
            return __('filament-ai-agent::translations.page_watcher_message');
        }

        return $this->pageWatcherMessage;
    }

    public function startMessage(string|bool|Closure $message): static
    {
        $this->startMessage = ($message === false || $message === '') ? false : $message;

        return $this;
    }

    public function getStartMessage(): string|false
    {
        if (is_callable($this->startMessage)) {
            return ($this->startMessage)();
        }

        return $this->startMessage;
    }

    public function logoUrl(string|bool|Closure $url): static
    {
        $this->logoUrl = ($url === false || $url === '') ? false : $url;

        return $this;
    }

    public function getLogoUrl(): string|bool
    {
        if (is_callable($this->logoUrl)) {
            return ($this->logoUrl)();
        }

        return $this->logoUrl;
    }
}
