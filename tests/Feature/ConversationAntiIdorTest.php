<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConversationAntiIdorTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_participant_gets_403_on_conversation_and_messages(): void
    {
        $u1 = User::factory()->create(['locale' => 'fr']);
        $u2 = User::factory()->create(['locale' => 'fr']);
        $outsider = User::factory()->create(['locale' => 'fr']);

        $conversation = Conversation::create([
            'participant_1_id' => $u1->id,
            'participant_2_id' => $u2->id,
        ]);

        $this->actingAs($outsider)
            ->get("/web/conversations/{$conversation->id}")
            ->assertForbidden();

        $this->actingAs($outsider)
            ->get("/web/conversations/{$conversation->id}/messages")
            ->assertForbidden();

        $this->actingAs($outsider)
            ->post("/web/conversations/{$conversation->id}/messages", [
                'body' => 'Tentative non autorisée',
            ])
            ->assertForbidden();
    }
}
