<?php

use LikeABas\FilamentAiAgent\Support\ChatMarkdown;

it('renders markdown emphasis', function () {
    expect(ChatMarkdown::render('Hello **world**'))
        ->toContain('<strong>world</strong>');
});

it('strips raw html from chat messages', function () {
    $html = ChatMarkdown::render('<img src=x onerror=alert(1)> **Demo**');

    expect($html)
        ->toContain('<strong>Demo</strong>')
        ->not->toContain('<img')
        ->not->toContain('onerror');
});

it('strips unsafe markdown links', function () {
    $html = ChatMarkdown::render('[click me](javascript:alert(1))');

    expect($html)
        ->toContain('click me')
        ->not->toContain('javascript:');
});

it('treats null content as empty markdown', function () {
    expect(ChatMarkdown::render(null))->toBe('');
});
