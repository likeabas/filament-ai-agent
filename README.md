# Filament AI Agent for Laravel Filament

Filament AI Agent is a Filament plugin that adds a chat panel for Laravel AI SDK agents. The agent can use tools, remember conversations, and read the current Filament page.

[![Latest Version on Packagist](https://img.shields.io/packagist/v/likeabas/filament-ai-agent.svg?style=flat-square)](https://packagist.org/packages/likeabas/filament-ai-agent)
[![Total Downloads](https://img.shields.io/packagist/dt/likeabas/filament-ai-agent.svg?style=flat-square)](https://packagist.org/packages/likeabas/filament-ai-agent)
[![Tests](https://github.com/likeabas/filament-ai-agent/actions/workflows/run-tests.yml/badge.svg)](https://github.com/likeabas/filament-ai-agent/actions/workflows/run-tests.yml)

## Preview:
Dark Mode:
![](https://raw.githubusercontent.com/likeabas/filament-ai-agent/main/screenshots/darkmode.png)
Select a text to quickly insert it:
![](https://raw.githubusercontent.com/likeabas/filament-ai-agent/main/screenshots/select-to-insert.png)
Light Mode:
![](https://raw.githubusercontent.com/likeabas/filament-ai-agent/main/screenshots/lightmode.png)
The agent can read the page content for extra context:
![](https://raw.githubusercontent.com/likeabas/filament-ai-agent/main/screenshots/page-watcher.png)

## Features

- **Laravel AI SDK agents**: Chat with an agent class, including tools and conversation memory.
- **Streamed replies**: Assistant tokens appear in the panel while the agent is generating.
- **Customizable Chat Interface**: Modify bot name, button text, panel width, and more.
- **Select To Insert**: Select some text on the page and insert that with one click.
- **Page Watcher**: Sends the page content and URL to the agent as extra context, without showing that dump in the chat history.
- **Configurable model**: Choose the model used for each reply.
- **Custom System Message**: Optional extra instructions added to the prompt at runtime. Prefer putting instructions on the agent.
- **Full Screen Mode**: The more space the better.
- **Dark Mode Support**: Specially tailored to night owls.

## Compatibility

| Plugin | Filament | Laravel | Livewire |
|--------|----------|---------|----------|
| 1.x | 3.x | 9-12 | 3.x |
| 2.x | 3.x, 4.x, 5.x | 12-13 | 3.x, 4.x |

## Installation

This package uses the [Laravel AI SDK](https://laravel.com/docs/ai-sdk). Install and configure `laravel/ai` first, including its conversation migrations:

```bash
composer require laravel/ai
php artisan vendor:publish --provider="Laravel\Ai\AiServiceProvider"
php artisan migrate
```

Configure your AI provider key, for example:

```dotenv
OPENAI_API_KEY=YOUR_API_KEY
```

Now install this package:

```bash
composer require likeabas/filament-ai-agent
```

## Upgrading from 1.x

Version 2.0 replaces `likeabas/filament-chatgpt-agent` 1.x.

- Install `likeabas/filament-ai-agent`. The Composer name, plugin class, and Livewire component all changed.
- Use PHP 8.3 or later and Laravel 12 or later.
- Install and configure `laravel/ai`, then publish and run its conversation migrations. Chat history is stored in those tables.
- Register an AI SDK agent with `->agent(YourAgent::class)`.
- The 1.x setup of GPT functions and `systemMessage()` without an agent class is gone. Put instructions and tools on the agent. `systemMessage()` is optional extra prompt text.

Update the plugin import to `LikeABas\FilamentAiAgent\FilamentAiAgentPlugin`, replace `->functions([...])` with tools on the agent, and use `@livewire('fi-filament-ai-agent')`. Publish tags are now `filament-ai-agent-views` and `filament-ai-agent-translations`.

## Views

Optionally, you can publish the views:

```bash
php artisan vendor:publish --tag="filament-ai-agent-views"
```

## Translations

Optionally, you can publish translations:

```bash
php artisan vendor:publish --tag="filament-ai-agent-translations"
```

## Usage

### 1. Adding the Plugin to Filament Panel

Modify your Filament [Panel Configuration](https://filamentphp.com/docs/5.x/panel-configuration) to include the plugin:


```php
use App\Ai\Agents\AdminAssistant;
use LikeABas\FilamentAiAgent\FilamentAiAgentPlugin;

public function panel(Panel $panel): Panel
{
    return $panel
        ...
        ->plugin(
            FilamentAiAgentPlugin::make()
                ->agent(AdminAssistant::class)
        )
        ...
}
```

### 2. You can customize the plugin using the available options:

Also see [all available options](#available-options) below.

```php
use App\Ai\Agents\AdminAssistant;
use LikeABas\FilamentAiAgent\FilamentAiAgentPlugin;

...

public function panel(Panel $panel): Panel
{
    return $panel
        ...
        ->plugin(
            FilamentAiAgentPlugin::make()
                ->agent(AdminAssistant::class)
                ->defaultPanelWidth('400px') // default 350px
                ->botName('AI Assistant')
                ->model('gpt-4o')
                ->buttonText('Ask AI')
                ->buttonIcon('heroicon-m-sparkles')
                // Default start message, set to false to not show a message
                ->startMessage('Hello sir! How can I help you today?')
                ->pageWatcherEnabled(true)
        )
        ...
}
```
> Other language strings can be altered in the translations file. Just [publish the translations](#translations).


See the [full list of available options](#available-options)

### 3. Blade Component Usage

After the plugin is registered on a Filament panel, you can embed the chat agent on Filament pages:

```blade
<body>
    @livewire('fi-filament-ai-agent')
</body>
```

The component reads its options from the registered Filament plugin. Filament panel assets must be loaded on the page.

## Available Options

| Option | Type | Default | Description |
|--------|------|---------|-------------|
| `enabled()` | `bool,Closure` | `auth()->check()` | Enables or disables the chat agent. |
| `botName()` | `string,Closure` | `'AI Agent'` | Sets the displayed name of the bot. |
| `buttonText()` | `string,Closure` | `'Ask AI'` | Customizes the button text. |
| `buttonIcon()` | `string,Closure` | `'heroicon-m-sparkles'` | Defines the button icon. |
| `sendingText()` | `string,Closure` | `'Sending...'` | Text displayed while sending a message. |
| `model()` | `string,Closure` | `'gpt-4o-mini'` | Defines the model used for each reply. |
| `temperature()` | `float,Closure` | `0.7` | Stored on the plugin for compatibility. Configure temperature on the agent with `#[Temperature]` or a `temperature()` method. |
| `maxTokens()` | `int,Closure` | `null` | Stored on the plugin for compatibility. Configure token limits on the agent with `#[MaxTokens]` or a `maxTokens()` method. |
| `agent()` | `string,Closure` | `null` | AI SDK agent class used for prompts. Required. The agent should use `RemembersConversations`. |
| `systemMessage()` | `string,Closure` | `''` | Optional extra instructions added to the prompt. Prefer putting instructions on the agent. |
| `defaultPanelWidth()` | `string,Closure` | `'350px'` | Sets the chat panel width. |
| `pageWatcherEnabled()` | `bool,Closure` | `false` | See the [Page Watcher](#page-watcher) option. |
| `pageWatcherSelector()` | `string,Closure` | `'.fi-page'` | Sets the CSS selector for the page watcher. |
| `pageWatcherMessage()` | `string,Closure,null` | `null` | Prompt prefix placed before the captured page text. |
| `startMessage()` | `string,bool,Closure` | `false` | Default message on panel open. Set to `false` to disable. |
| `logoUrl()` | `string,bool,Closure` | `false` | Overwrite the chat avatar / logo. Set to `false` to show the default icon. |

## Using Laravel AI SDK agents

Create an agent with the Laravel AI SDK and register it with `->agent()`. Tools on that agent replace the old GPT functions.

```php
namespace App\Ai\Agents;

use Laravel\Ai\Concerns\RemembersConversations;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Promptable;

class AdminAssistant implements Agent, Conversational, HasTools
{
    use Promptable, RemembersConversations;

    public function instructions(): string
    {
        return 'You are a helpful assistant.';
    }

    public function tools(): iterable
    {
        return [
            // App\Ai\Tools\...
        ];
    }
}
```

Refer to the [Laravel AI SDK documentation](https://laravel.com/docs/ai-sdk) for agents, tools, and conversation storage.

## Page Watcher

![](https://raw.githubusercontent.com/likeabas/filament-ai-agent/main/screenshots/page-watcher.png)

The **Page Watcher** feature allows the agent to receive additional context about the current page by including the `.innerText` of a specified page element (default: `.fi-page`, the Filament page container) along with the page URL in each prompt. This context is sent to the model, then stripped from the stored user message so it does not appear in the chat history.

### Privacy Considerations

**Use this feature with caution.** Since the entire page content (or the selected element's content) is sent to the AI provider, users should be informed of this behavior. The `pageWatcherEnabled` option supports a closure, allowing you to provide an opt-in mechanism for users.

### Enabling Page Watcher

To enable the Page Watcher feature, set the `pageWatcherEnabled` option to `true` and define a selector for the element to monitor:

```php
use App\Ai\Agents\AdminAssistant;
use LikeABas\FilamentAiAgent\FilamentAiAgentPlugin;

public function panel(Panel $panel): Panel
{
    return $panel
        ->plugin(
            FilamentAiAgentPlugin::make()
                ->agent(AdminAssistant::class)
                ->pageWatcherEnabled(true) // Enable page watcher
                ->pageWatcherSelector('.custom-content') // Specify the selector
                ->pageWatcherMessage(
                    "This is the plain text the user can see on the page, use it as additional context for the previous message:\n\n"
                ) // Optional custom prompt prefix for the captured page text
        );
}
```

Alternatively, you can use a closure to enable the feature conditionally, such as requiring users to opt-in:

```php
use App\Ai\Agents\AdminAssistant;
use LikeABas\FilamentAiAgent\FilamentAiAgentPlugin;

public function panel(Panel $panel): Panel
{
    return $panel
        ->plugin(
            FilamentAiAgentPlugin::make()
                ->agent(AdminAssistant::class)
                ->pageWatcherEnabled(fn () => auth()->user()->settings['enable_page_watcher'] ?? false) // User opt-in
                ->pageWatcherSelector('.fi-page')
        );
}
```

## Testing

```bash
composer test
```

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Security Vulnerabilities

Please review [our security policy](../../security/policy) on how to report security vulnerabilities.

## Credits

- Package created by [Bas Schleijpen](https://github.com/likeabas).
- The view and livewire component structure was inspired by [Martin Hwang](https://github.com/icetalker).
- [All Contributors](../../contributors)
