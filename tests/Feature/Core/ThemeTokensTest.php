<?php

namespace Tests\Feature\Core;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

/** Round 24: theme tokens follow the system setting and the toggle, so public views need no dark: classes. */
class ThemeTokensTest extends TestCase
{
    public function test_contrast_tokens_exist_for_light_system_dark_and_chosen_dark(): void
    {
        $css = (string) file_get_contents(resource_path('css/app.css'));

        foreach (['--proof-rule', '--quiet', '--quiet-surface', '--focus', '--select-chevron'] as $token) {
            // light, :root:not([data-theme='light']) and [data-theme='dark']
            $this->assertGreaterThanOrEqual(3, preg_match_all('/^\s+'.preg_quote($token, '/').':/m', $css), $token);
        }
        $this->assertStringNotContainsStringIgnoringCase('#5db89a', $css); // green-300 awaits owner approval
    }

    public function test_the_two_cards_use_the_tokens(): void
    {
        $html = Blade::render('<x-ui.wow-vs-works />');

        $this->assertStringContainsString('border-l-[var(--proof-rule)]', $html);
        $this->assertStringContainsString('bg-[var(--quiet-surface)]', $html);
        $this->assertStringNotContainsString('border-l-green-600', $html);
        $this->assertStringNotContainsString('dark:', $html);
    }
}
