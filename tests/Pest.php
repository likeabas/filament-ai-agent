<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use LikeABas\FilamentAiAgent\Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature', 'Unit');
