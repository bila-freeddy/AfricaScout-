<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $name): User
    {
        return User::create([
            'name' => $name,
            'email' => "$name@test.local",
            'password' => 'secret12345',
            'role' => 'club',
        ]);
    }

    public function test_liste_marquage_lu_et_isolation(): void
    {
        $alice = $this->user('alice');
        $bob = $this->user('bob');

        $n1 = Notification::create([
            'user_id' => $alice->id,
            'type' => 'contact_request',
            'title' => 'Nouvelle demande',
            'body' => 'Un agent souhaite vous contacter.',
        ]);

        $n2 = Notification::create([
            'user_id' => $alice->id,
            'type' => 'message',
            'title' => 'Nouveau message',
            'body' => 'Vous avez reçu un message.',
        ]);

        Notification::create([
            'user_id' => $bob->id,
            'type' => 'message',
            'title' => 'Message privé Bob',
        ]);

        Sanctum::actingAs($alice);
        $this->getJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('unread_count', 2);

        $this->patchJson("/api/v1/notifications/{$n1->id}/read")
            ->assertOk()
            ->assertJsonPath('data.is_read', true);

        $this->getJson('/api/v1/notifications?unread_only=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $n2->id);

        $this->postJson('/api/v1/notifications/read-all')
            ->assertOk()
            ->assertJsonPath('updated_count', 1);

        $this->getJson('/api/v1/notifications?unread_only=1')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        Sanctum::actingAs($bob);
        $this->patchJson("/api/v1/notifications/{$n1->id}/read")->assertNotFound();
    }
}
