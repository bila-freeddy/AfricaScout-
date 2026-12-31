<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MessagingFlowTest extends TestCase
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

    public function test_demande_contact_acceptation_et_echanges_messages(): void
    {
        $club = $this->user('club', 'club');
        $playerUser = $this->user('joueur', 'joueur');
        $intruder = $this->user('agent_recruteur', 'intruder');

        $profile = $playerUser->playerProfile()->create([
            'first_name' => 'Awa',
            'last_name' => 'Test',
        ]);

        // Le club envoie une demande de contact (joueur sans club ni agent -> destinataire = joueur)
        Sanctum::actingAs($club);
        $crId = $this->postJson('/api/v1/contact-requests', [
            'player_profile_id' => $profile->id,
            'message_initial' => 'Bonjour, intéressés par votre profil.',
        ])->assertCreated()
          ->assertJsonPath('data.status', 'en_attente')
          ->assertJsonPath('data.recipient_user_id', $playerUser->id)
          ->json('data.id');

        // Un tiers ne peut pas accepter la demande
        Sanctum::actingAs($intruder);
        $this->patchJson("/api/v1/contact-requests/{$crId}/status", [
            'status' => 'acceptee',
        ])->assertForbidden();

        // Le destinataire voit la demande et l'accepte -> ouvre la conversation
        Sanctum::actingAs($playerUser);
        $this->getJson('/api/v1/contact-requests')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.is_recipient', true);

        $this->patchJson("/api/v1/contact-requests/{$crId}/status", [
            'status' => 'acceptee',
        ])->assertOk()
          ->assertJsonPath('data.status', 'acceptee');

        $conversation = Conversation::firstOrFail();

        // Le club envoie un message
        Sanctum::actingAs($club);
        $this->postJson("/api/v1/conversations/{$conversation->id}/messages", [
            'body' => 'Disponible pour un essai ?',
        ])->assertCreated()
          ->assertJsonPath('data.body', 'Disponible pour un essai ?');

        // Le joueur lit le message -> il est marqué comme lu
        Sanctum::actingAs($playerUser);
        $this->getJson("/api/v1/conversations/{$conversation->id}/messages")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.body', 'Disponible pour un essai ?');

        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'sender_id' => $club->id,
            'is_read' => true,
        ]);
    }
}
