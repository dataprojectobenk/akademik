<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_root_redirects_guest_to_login_and_theme_preview_renders(): void
    {
        $this->get('/')->assertRedirect(route('login'));

        $this->get('/theme-preview')->assertStatus(200);
    }
}
