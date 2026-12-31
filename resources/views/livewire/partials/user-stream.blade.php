<div class="fia-row fia-row-user chat-message">
    <div class="fia-bubble fia-bubble-user fia-markdown">
        {!! \LikeABas\FilamentAiAgent\Support\ChatMarkdown::render($content) !!}
    </div>
    @if(auth()->user() && method_exists(auth()->user(), 'getFilamentAvatarUrl') && auth()->user()->getFilamentAvatarUrl())
        <x-filament::avatar size="sm" :src="auth()->user()?->getFilamentAvatarUrl()" />
    @endif
</div>
