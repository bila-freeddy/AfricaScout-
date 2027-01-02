<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardRoutesTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, string $name): User
    {
        return User::create([
            'name' => $name,
            'email' => "$name@test.local",
            'password' => 'secret12345',
            'role' => $role,
        ]);
    }

    public function test_redirections_doublons_et_espace(): void
    {
        $this->get('/player/dashboard')->assertRedirect('/dashboard/joueur');
        $this->get('/recruiter/dashboard')->assertRedirect('/dashboard/agent');
        $this->get('/club/dashboard')->assertRedirect('/dashboard/club');
        $this->get('/recruiter/signup')->assertRedirect('/inscription/agent');
        $this->get('/club/signup')->assertRedirect('/inscription/club');

        $this->actingAs($this->user('joueur', 'j1'))
            ->get('/espace')->assertRedirect('/dashboard/joueur');

        $this->actingAs($this->user('agent_recruteur', 'a1'))
            ->get('/espace')->assertRedirect('/dashboard/agent');

        $this->actingAs($this->user('club', 'c1'))
            ->get('/espace')->assertRedirect('/dashboard/club');
    }

    public function test_acces_dashboards_canoniques_par_role(): void
    {
        $this->actingAs($this->user('joueur', 'j2'))
            ->get('/dashboard/joueur')->assertOk();

        $this->actingAs($this->user('agent_recruteur', 'a2'))
            ->get('/dashboard/agent')->assertOk();

        $this->actingAs($this->user('club', 'c2'))
            ->get('/dashboard/club')->assertOk();
    }
}
