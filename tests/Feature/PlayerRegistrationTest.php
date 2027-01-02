<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlayerRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function data(array $extra = []): array
    {
        return $extra + [
            'first_name' => 'Mam', 'last_name' => 'Test', 'date_of_birth' => '2000-08-07',
            'nationality' => 'SEN', 'position' => 'CM', 'strong_foot' => 'both',
            'email' => 'mam@test.local', 'password' => 'secret12345', 'password_confirmation' => 'secret12345',
        ];
    }

    public function test_joueur_libre_sans_justificatif_est_connecte(): void
    {
        $this->post('/inscription/joueur', $this->data())->assertRedirect(route('joueur.dashboard'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('player_profiles', ['first_name' => 'Mam', 'position' => 'CM']);
    }

    public function test_moins_de_15_ans_refuse(): void
    {
        $this->post('/inscription/joueur', $this->data(['date_of_birth' => now()->subYears(10)->toDateString()]))
            ->assertSessionHasErrors('date_of_birth');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_ancienne_adresse_redirigee(): void
    {
        $this->get('/player/signup')->assertRedirect('/inscription/joueur');
    }
}
