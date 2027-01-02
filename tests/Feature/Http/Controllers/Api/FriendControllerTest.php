<?php

namespace Tests\Feature\Http\Controllers\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FriendControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_request_accept_and_chat_flow(): void
    {
        $abi = User::factory()->create(['name' => 'Abi']);
        $sya = User::factory()->create(['name' => 'Sya', 'email' => 'syanda@mail.com']);

        $this->actingAs($abi, 'api')->getJson('/api/users/search?q=Sy')
            ->assertOk()
            ->assertJsonPath('0.relation', 'none')
            ->assertJsonPath('0.email_masked', 'sy****@mail.com')
            ->assertJsonMissingPath('0.email');

        $this->actingAs($abi, 'api')->postJson('/api/friends/requests', ['user_id' => $sya->id])->assertCreated();
        $this->actingAs($abi, 'api')->postJson('/api/friends/requests', ['user_id' => $sya->id])->assertStatus(422);
        $this->actingAs($abi, 'api')->postJson("/api/friends/{$sya->id}/messages", ['body' => 'halo'])->assertForbidden();

        $id = $this->actingAs($sya, 'api')->getJson('/api/friends/requests')
            ->assertJsonPath('0.user.name', 'Abi')
            ->json('0.id');

        // Pengirim tidak boleh menerima request-nya sendiri
        $this->actingAs($abi, 'api')->postJson("/api/friends/requests/{$id}/accept")->assertForbidden();
        $this->actingAs($sya, 'api')->postJson("/api/friends/requests/{$id}/accept")->assertOk();

        $this->actingAs($abi, 'api')->postJson("/api/friends/{$sya->id}/messages", ['body' => 'halo'])->assertCreated();
        $this->actingAs($sya, 'api')->getJson('/api/friends')->assertJsonPath('0.unread_count', 1);
        $this->actingAs($sya, 'api')->getJson('/api/friends/updates')->assertJsonPath('unread.0.sender_name', 'Abi');
        $this->actingAs($sya, 'api')->getJson("/api/friends/{$abi->id}/messages")->assertJsonPath('0.body', 'halo');
        $this->actingAs($sya, 'api')->getJson('/api/friends')->assertJsonPath('0.unread_count', 0);
    }

    public function test_reject_removes_request_and_mutual_request_becomes_friends(): void
    {
        [$a, $b] = User::factory()->count(2)->create();

        $this->actingAs($a, 'api')->postJson('/api/friends/requests', ['user_id' => $b->id])->assertCreated();
        $id = $this->actingAs($b, 'api')->getJson('/api/friends/requests')->json('0.id');
        $this->actingAs($b, 'api')->deleteJson("/api/friends/requests/{$id}")->assertOk();
        $this->assertDatabaseCount('friendships', 0);

        $this->actingAs($a, 'api')->postJson('/api/friends/requests', ['user_id' => $b->id])->assertCreated();
        $this->actingAs($b, 'api')->postJson('/api/friends/requests', ['user_id' => $a->id])
            ->assertOk()
            ->assertJsonPath('status', 'accepted');
    }

    public function test_guest_cannot_access_friends(): void
    {
        $this->getJson('/api/friends')->assertUnauthorized();
    }
}
