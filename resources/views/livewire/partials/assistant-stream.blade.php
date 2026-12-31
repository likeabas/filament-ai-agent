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
            <div class="fia-tool-status">{{ $sendingText ?: __('filament-ai-agent::translations.thinking') }}</div>
        @endif

        @if (trim($content) !== '')
            <div class="fia-markdown">
                {!! \Illuminate\Mail\Markdown::parse($content) !!}
                <span class="fia-caret" aria-hidden="true"></span>
            </div>
        @endif
    </div>
</div>
