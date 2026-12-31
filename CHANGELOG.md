# Changelog

All notable changes to `filament-ai-agent` will be documented in this file.

## 2.0.0 - 2026-12-31

- Rename the package from `likeabas/filament-chatgpt-agent` to `likeabas/filament-ai-agent`
- Replace `maltekuhr/laravel-gpt` with the Laravel AI SDK (`laravel/ai`)
- Register an AI SDK agent class on the plugin instead of GPT functions
- Persist chat history in the AI SDK conversation tables
- Add support for Laravel 12 and 13
- Add support for Filament 4 and Filament 5, while keeping Filament 3 support
- Keep Livewire 3 and Livewire 4 support
- Render the chat panel with Filament 4/5 section slots (`afterHeader`)
- Stream assistant replies into the chat panel
- Refresh the chat panel layout, dark mode, and composer interaction
- Keep page-watcher context out of the visible chat history
- Strip raw HTML and unsafe links from chat Markdown rendering
- Verify conversation ownership before loading or rewriting stored messages
- Add a Pest test suite for the plugin, chat component, and Markdown sanitizer
- Add a GitHub Actions workflow that runs Pint and Pest on PHP 8.3/8.4, Laravel 12/13, Filament 3/4/5, and Livewire 3/4
