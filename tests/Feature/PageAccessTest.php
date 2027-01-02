<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_privees_exigent_une_connexion(): void
    {
        foreach (['/dashboard/joueur', '/dashboard/club', '/dashboard/agent', '/messages'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }
}
