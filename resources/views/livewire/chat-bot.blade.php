@php
    $filamentVersion = \Composer\InstalledVersions::getPrettyVersion('filament/filament') ?? '3.0.0';
    $isFilamentV4OrHigher = version_compare($filamentVersion, '4.0.0', '>=');
@endphp

<div class="fia-root" id="filament-ai-agent-window">
    <div class="fia-launcher">
        <x-filament::button wire:click="togglePanel" id="btn-chat" :icon="$buttonIcon" :color="$panelHidden ? 'primary' : 'gray'">
            {{ $panelHidden ? $buttonText : __('filament-ai-agent::translations.close') }}
        </x-filament::button>
    </div>

    <x-filament::section
        class="fia-panel {{ $winPosition == 'left' ? 'fia-panel-left' : 'fia-panel-right' }} {{ $panelHidden ? 'fia-hidden' : '' }}"
        style="{{ $winWidth }}"
        id="chat-window"
        :icon="$buttonIcon"
        icon-size="md">
        @if ($isFilamentV4OrHigher)
            <x-slot name="heading">
                {{ $name }}
            </x-slot>
            <x-slot name="afterHeader">
        @else
            <x-slot name="heading">
                {{ $name }}
            </x-slot>
            <x-slot name="headerEnd">
        @endif
            <x-filament::icon-button color="gray" icon="heroicon-o-document" wire:click="resetSession()"
                label="{{ __('filament-ai-agent::translations.new_session') }}"
                tooltip="{{ __('filament-ai-agent::translations.new_session') }}" />
            <x-filament::icon-button color="gray" :icon="$winWidth != 'width:100%;' ? 'heroicon-m-arrows-pointing-out' : 'heroicon-m-arrows-pointing-in'" wire:click="changeWinWidth()"
                label="{{ __('filament-ai-agent::translations.toggle_full_screen') }}"
                tooltip="{{ __('filament-ai-agent::translations.toggle_full_screen') }}" />
            @if ($showPositionBtn)
                <x-filament::icon-button color="gray" icon="heroicon-s-arrows-right-left"
                    wire:click="changeWinPosition()" label="{{ __('filament-ai-agent::translations.move_window') }}"
                    tooltip="{{ __('filament-ai-agent::translations.move_window') }}" />
            @endif
            <x-filament::icon-button color="gray" icon="heroicon-s-minus-small" wire:click="togglePanel"
                label="{{ __('filament-ai-agent::translations.hide_chat') }}"
                tooltip="{{ __('filament-ai-agent::translations.hide_chat') }}" />
        </x-slot>

        <div id="messages" class="fia-messages" wire:key="filament-ai-agent-messages">
            @foreach ($messages as $message)
                @if ($message['role'] !== 'system')
                    <div wire:key="filament-ai-agent-message-{{ $loop->index }}">
                        @if ($message['role'] == 'assistant')
                            <div class="fia-row fia-row-assistant chat-message">
                                <div class="fia-avatar" aria-hidden="true">
                                    @if($logoUrl && $logoUrl !== '')
                                        <img src="{{ $logoUrl }}" alt="{{ $name }}" />
                                    @else
                                        <x-filament-ai-agent::chatgpt-svg />
                                    @endif
                                </div>
                                <div class="fia-bubble fia-bubble-assistant fia-markdown">
                                    @isset($message['content'])
                                        {!! \LikeABas\FilamentAiAgent\Support\ChatMarkdown::render($message['content']) !!}
                                    @endisset
                                </div>
                            </div>
                        @else
                            <div class="fia-row fia-row-user chat-message">
                                <div class="fia-bubble fia-bubble-user fia-markdown">
                                    {!! \LikeABas\FilamentAiAgent\Support\ChatMarkdown::render($message['content']) !!}
                                </div>
                                @if(auth()->user() && method_exists(auth()->user(), 'getFilamentAvatarUrl') && auth()->user()->getFilamentAvatarUrl())
                                    <x-filament::avatar size="sm" :src="auth()->user()?->getFilamentAvatarUrl()" />
                                @endif
                            </div>
                        @endif
                    </div>
                @endif
            @endforeach

            <div id="fia-pending-user" wire:stream="fia-pending-user"></div>

            <div id="fia-live-reply" wire:stream="fia-live-reply">
                @if ($isStreaming)
                    @include('filament-ai-agent::livewire.partials.assistant-stream', [
                        'content' => $streamedContent,
                        'toolStatus' => $toolStatus,
                        'sendingText' => $sendingText,
                        'name' => $name,
                        'logoUrl' => $logoUrl,
                    ])
                @endif
            </div>
        </div>

        <div class="fia-composer">
            @if ($errorMessage)
                <div class="fia-error" role="alert">{{ $errorMessage }}</div>
            @endif

            <div id="selected-text-indicator" class="fia-selection fia-hidden">
                <span>{{ __('filament-ai-agent::translations.selected_text') }}:</span>
                <span id="selected-text-characters"></span>
                <span> {{ __('filament-ai-agent::translations.characters') }}</span>
                <x-filament::button id="add-quote-button" size="xs" color="gray">
                    {{ __('filament-ai-agent::translations.add_to_message') }}
                </x-filament::button>
            </div>

            <div class="fia-input-wrap">
                <textarea
                    x-data="{
                        resize() {
                            $el.style.height = '44px';
                            $el.style.height = `${Math.min($el.scrollHeight, 160)}px`;
                        }
                    }"
                    x-init="resize()"
                    @input="resize()"
                    wire:loading.attr="disabled"
                    wire:target="sendMessage"
                    @keydown.enter="
                        if (! $event.shiftKey) {
                            $event.preventDefault();
                            window.fiaSendMessage($wire, $el, resize);
                        }
                    "
                    wire:model="question"
                    placeholder="{{ __('filament-ai-agent::translations.send_a_message') }}"
                    id="chat-input"
                    rows="1"
                ></textarea>
                <div class="fia-send">
                    <x-filament::icon-button color="primary" icon="heroicon-o-paper-airplane" wire:loading.remove
                        wire:target="sendMessage"
                        x-on:click="window.fiaSendMessage($wire, document.getElementById('chat-input'))"
                        label="{{ __('filament-ai-agent::translations.send_message') }}" />
                    <x-filament::loading-indicator wire:target="sendMessage" size="lg" wire:loading />
                </div>
            </div>
            <p class="fia-hint">{{ __('filament-ai-agent::translations.composer_hint') }}</p>
        </div>
    </x-filament::section>

    <style>
        .fia-root { position: relative; width: 100%; }
        .fia-launcher { position: fixed; z-index: 40; bottom: 1rem; right: 1rem; }
        .fia-hidden { display: none !important; }
        .fia-panel {
            display: flex;
            flex-direction: column;
            position: fixed;
            bottom: 0;
            z-index: 40;
            max-height: 100vh;
            border-radius: 1rem 1rem 0 0;
            background: rgb(255 255 255);
            box-shadow: 0 24px 60px rgb(15 23 42 / 0.22);
        }
        .fia-panel-right { right: 0; }
        .fia-panel-left { left: 0; }
        .dark .fia-panel { background: rgb(17 24 39); }
        .fia-messages {
            overflow: auto;
            min-height: max(20rem, 30vh);
            max-height: calc(100vh - 13rem);
            padding: 1rem 0.35rem 1.25rem;
            display: flex;
            flex-direction: column;
            gap: 0.9rem;
            background: rgb(var(--gray-50, 249, 250, 251));
        }
        .dark .fia-messages { background: rgb(3 7 18 / 0.45); }
        .fia-row { display: flex; align-items: flex-end; gap: 0.5rem; }
        .fia-row-user { justify-content: flex-end; }
        .fia-avatar {
            width: 1.75rem;
            height: 1.75rem;
            border-radius: 999px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            background: rgb(var(--primary-500, 37, 99, 235));
            flex: none;
        }
        .fia-avatar img { width: 1.75rem; height: 1.75rem; border-radius: 999px; object-fit: cover; }
        .fia-bubble {
            max-width: min(28rem, 85%);
            padding: 0.65rem 0.85rem;
            border-radius: 1rem;
            font-size: 0.875rem;
            line-height: 1.45;
        }
        .fia-bubble-assistant {
            background: rgb(255 255 255);
            color: rgb(31 41 55);
            border: 1px solid rgb(var(--gray-200, 229, 231, 235));
            border-bottom-left-radius: 0.3rem;
            box-shadow: 0 1px 2px rgb(15 23 42 / 0.04);
        }
        .fia-bubble-user {
            background: rgb(var(--primary-600, 37, 99, 235));
            color: white;
            border-bottom-right-radius: 0.3rem;
        }
        .dark .fia-bubble-assistant {
            background: rgb(31 41 55);
            color: rgb(229 231 235);
            border-color: rgb(55 65 81);
        }
        .fia-error {
            margin-bottom: 0.6rem;
            padding: 0.55rem 0.75rem;
            border-radius: 0.7rem;
            background: rgb(254 226 226);
            color: rgb(153 27 27);
            font-size: 0.8rem;
        }
        .dark .fia-error { background: rgb(127 29 29 / 0.35); color: rgb(254 202 202); }
        .fia-hint {
            margin: 0.45rem 0.2rem 0;
            font-size: 0.7rem;
            color: rgb(var(--gray-500, 107, 114, 128));
        }
        .fia-tool-status { font-size: 0.75rem; opacity: 0.75; }
        .fia-stream-text { white-space: pre-wrap; }
        .fia-typing { display: inline-flex; align-items: center; gap: 0.28rem; min-height: 1.1rem; }
        .fia-typing span:not(.fia-sr-only) {
            width: 0.38rem;
            height: 0.38rem;
            border-radius: 999px;
            background: currentColor;
            opacity: 0.45;
            animation: fia-dot 1s ease-in-out infinite;
        }
        .fia-typing span:nth-child(2) { animation-delay: 0.15s; }
        .fia-typing span:nth-child(3) { animation-delay: 0.3s; }
        .fia-sr-only {
            position: absolute;
            width: 1px;
            height: 1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
        }
        @keyframes fia-dot {
            0%, 80%, 100% { transform: translateY(0); opacity: 0.35; }
            40% { transform: translateY(-0.18rem); opacity: 0.9; }
        }
        .fia-caret {
            display: inline-block;
            width: 0.45rem;
            height: 0.9rem;
            margin-left: 0.15rem;
            background: currentColor;
            animation: fia-blink 1s steps(1) infinite;
            vertical-align: text-bottom;
        }
        @keyframes fia-blink { 50% { opacity: 0; } }
        .fia-composer {
            border-top: 1px solid rgb(229 231 235);
            padding: 0.75rem 0.25rem 0.25rem;
            background: inherit;
        }
        .dark .fia-composer { border-top-color: rgb(55 65 81); }
        .fia-selection {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.4rem;
            margin-bottom: 0.5rem;
            font-size: 0.75rem;
        }
        .fia-input-wrap {
            position: relative;
            display: flex;
            align-items: flex-end;
            background: rgb(243 244 246);
            border-radius: 0.9rem;
            padding: 0.45rem 2.6rem 0.45rem 0.8rem;
        }
        .dark .fia-input-wrap { background: rgb(31 41 55); color: white; }
        .fia-input-wrap textarea {
            width: 100%;
            resize: none;
            border: 0;
            background: transparent;
            outline: none;
            min-height: 44px;
            max-height: 160px;
            color: inherit;
        }
        .fia-send { position: absolute; right: 0.35rem; bottom: 0.3rem; }
        .chat-message blockquote { padding: 0.4rem 0.8rem; margin: 0.4rem 0; border-left: 3px solid rgb(156 163 175); }
        .chat-message ul { list-style: disc; padding-left: 1.1rem; }
        .chat-message ol { list-style: decimal; padding-left: 1.1rem; }
        .chat-message a { text-decoration: underline; }
        .fia-markdown p { margin: 0 0 0.4rem; }
        .fia-markdown p:last-child { margin-bottom: 0; }
    </style>

@script
    <script>
        const el = document.getElementById('messages');

        const scrollToBottom = () => {
            if (el) {
                el.scrollTop = el.scrollHeight;
            }
        };

        window.addEventListener('sendmessage', scrollToBottom);

        if (el) {
            new MutationObserver(scrollToBottom).observe(el, { childList: true, subtree: true, characterData: true });
        }
        window.addEventListener('fia-opened', () => {
            setTimeout(() => {
                scrollToBottom();
                document.querySelector('#chat-input')?.focus();
            }, 50);
            capturePageContext(@this);
        });

        document.addEventListener('mouseup', function() {
            const selectedText = window.getSelection().toString().trim();
            const selectedTextIndicator = document.getElementById('selected-text-indicator');
            const selectedTextCharacters = document.getElementById('selected-text-characters');

            if (! selectedTextIndicator) {
                return;
            }

            if (selectedText) {
                selectedTextCharacters.innerText = selectedText.length;
                selectedTextIndicator.classList.remove('fia-hidden');
                selectedTextIndicator.dataset.selectedText = selectedText;
            } else {
                selectedTextIndicator.classList.add('fia-hidden');
                selectedTextIndicator.dataset.selectedText = '';
            }
        });

        document.getElementById('add-quote-button')?.addEventListener('click', function() {
            const selectedTextIndicator = document.getElementById('selected-text-indicator');
            const selectedText = selectedTextIndicator?.dataset.selectedText;
            const textarea = document.querySelector('#chat-input');

            if (selectedText && textarea) {
                const quotedText = selectedText.split('\n').map(line => `> ${line}`).join('\n');
                @this.set('question', @this.get('question') + `\n${quotedText}\n`).then(() => {
                    textarea.style.height = `${Math.min(textarea.scrollHeight, 160)}px`;
                    scrollToBottom();
                    textarea.focus();
                    window.getSelection().removeAllRanges();
                });
                selectedTextIndicator.classList.add('fia-hidden');
                selectedTextIndicator.dataset.selectedText = '';
            }
        });

        const pageWatcherEnabled = {{ filter_var($pageWatcherEnabled, FILTER_VALIDATE_BOOLEAN) ? 'true' : 'false' }};
        const pageWatcherSelector = @js($pageWatcherSelector);

        const capturePageContext = async (wire) => {
            if (! pageWatcherEnabled) {
                return;
            }

            const element = document.querySelector(pageWatcherSelector);

            if (! element) {
                return;
            }

            await wire.set('questionContext', element.innerText + "\nPage URL: " + window.location.href, false);
        };

        window.fiaSendMessage = async (wire, input, resize = null) => {
            if (! input || input.disabled) {
                return;
            }

            await capturePageContext(wire);
            const sending = wire.sendMessage();
            input.value = '';
            await sending;

            if (typeof resize === 'function') {
                resize();
            } else {
                input.style.height = '44px';
            }
        };

        document.addEventListener('livewire:initialized', function () {
            scrollToBottom();
            capturePageContext(@this);
        });
    </script>
@endscript
</div>
