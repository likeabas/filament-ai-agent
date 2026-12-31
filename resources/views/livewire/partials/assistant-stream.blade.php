<div class="fia-row fia-row-assistant chat-message">
    <div class="fia-avatar" aria-hidden="true">
        @if($logoUrl && $logoUrl !== '')
            <img src="{{ $logoUrl }}" alt="{{ $name }}" />
        @else
            <x-filament-ai-agent::chatgpt-svg />
        @endif
    </div>
    <div class="fia-bubble fia-bubble-assistant">
        @if ($toolStatus)
            <div class="fia-tool-status">{{ __('filament-ai-agent::translations.using_tool', ['tool' => $toolStatus]) }}</div>
        @elseif (trim($content) === '')
            <div class="fia-typing" aria-live="polite">
                <span></span><span></span><span></span>
                <span class="fia-sr-only">{{ $sendingText ?: __('filament-ai-agent::translations.thinking') }}</span>
            </div>
        @endif

        @if (trim($content) !== '')
            <div class="fia-markdown">{!! \LikeABas\FilamentAiAgent\Support\ChatMarkdown::render($content) !!}<span class="fia-caret" aria-hidden="true"></span></div>
        @endif
    </div>
</div>
