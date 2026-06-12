<?php

namespace Tests\Feature\Chat;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ChatTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private string $token;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user  = User::factory()->create();
        $this->token = $this->user->createToken('test')->plainTextToken;
    }

    public function test_user_can_create_conversation(): void
    {
        $other = User::factory()->create();

        $this->withToken($this->token)
            ->postJson('/api/conversations', ['user_id' => $other->id])
            ->assertStatus(201)
            ->assertJsonStructure(['conversation']);
    }

    public function test_creating_conversation_twice_returns_existing(): void
    {
        $other = User::factory()->create();

        $response1 = $this->withToken($this->token)
            ->postJson('/api/conversations', ['user_id' => $other->id]);

        $response2 = $this->withToken($this->token)
            ->postJson('/api/conversations', ['user_id' => $other->id]);

        $this->assertEquals(
            $response1->json('conversation.id'),
            $response2->json('conversation.id')
        );
    }

    public function test_user_can_list_conversations(): void
    {
        $other = User::factory()->create();
        $conv = Conversation::create(['type' => 'direct', 'created_by' => $this->user->id]);
        DB::table('conversation_participants')->insert([
            ['conversation_id' => $conv->id, 'user_id' => $this->user->id, 'joined_at' => now()],
            ['conversation_id' => $conv->id, 'user_id' => $other->id, 'joined_at' => now()],
        ]);

        $this->withToken($this->token)
            ->getJson('/api/conversations')
            ->assertOk()
            ->assertJsonStructure(['data']);
    }

    public function test_user_can_send_message(): void
    {
        $other = User::factory()->create();
        $conv = Conversation::create(['type' => 'direct', 'created_by' => $this->user->id]);
        DB::table('conversation_participants')->insert([
            ['conversation_id' => $conv->id, 'user_id' => $this->user->id, 'joined_at' => now()],
            ['conversation_id' => $conv->id, 'user_id' => $other->id, 'joined_at' => now()],
        ]);

        $this->withToken($this->token)
            ->postJson("/api/conversations/{$conv->id}/messages", ['body' => 'Hello!'])
            ->assertStatus(201)
            ->assertJsonPath('message.body', 'Hello!');
    }

    public function test_non_participant_cannot_send_message(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $outsider = User::factory()->create();

        $conv = Conversation::create(['type' => 'direct', 'created_by' => $userA->id]);
        DB::table('conversation_participants')->insert([
            ['conversation_id' => $conv->id, 'user_id' => $userA->id, 'joined_at' => now()],
            ['conversation_id' => $conv->id, 'user_id' => $userB->id, 'joined_at' => now()],
        ]);

        $outsiderToken = $outsider->createToken('test')->plainTextToken;

        $this->withToken($outsiderToken)
            ->postJson("/api/conversations/{$conv->id}/messages", ['body' => 'Hack!'])
            ->assertStatus(404);
    }

    public function test_user_can_fetch_messages(): void
    {
        $other = User::factory()->create();
        $conv = Conversation::create(['type' => 'direct', 'created_by' => $this->user->id]);
        DB::table('conversation_participants')->insert([
            ['conversation_id' => $conv->id, 'user_id' => $this->user->id, 'joined_at' => now()],
            ['conversation_id' => $conv->id, 'user_id' => $other->id, 'joined_at' => now()],
        ]);

        Message::factory(3)->create(['conversation_id' => $conv->id, 'sender_id' => $this->user->id]);

        $this->withToken($this->token)
            ->getJson("/api/conversations/{$conv->id}/messages")
            ->assertOk()
            ->assertJsonCount(3, 'data');
    }

    public function test_user_can_delete_own_message(): void
    {
        $other = User::factory()->create();
        $conv = Conversation::create(['type' => 'direct', 'created_by' => $this->user->id]);
        DB::table('conversation_participants')->insert([
            ['conversation_id' => $conv->id, 'user_id' => $this->user->id, 'joined_at' => now()],
            ['conversation_id' => $conv->id, 'user_id' => $other->id, 'joined_at' => now()],
        ]);

        $message = Message::factory()->create([
            'conversation_id' => $conv->id,
            'sender_id'       => $this->user->id,
        ]);

        $this->withToken($this->token)
            ->deleteJson("/api/messages/{$message->id}")
            ->assertOk();

        $this->assertSoftDeleted('messages', ['id' => $message->id]);
    }

    public function test_user_cannot_delete_others_message(): void
    {
        $other = User::factory()->create();
        $conv = Conversation::create(['type' => 'direct', 'created_by' => $this->user->id]);
        DB::table('conversation_participants')->insert([
            ['conversation_id' => $conv->id, 'user_id' => $this->user->id, 'joined_at' => now()],
            ['conversation_id' => $conv->id, 'user_id' => $other->id, 'joined_at' => now()],
        ]);

        $message = Message::factory()->create([
            'conversation_id' => $conv->id,
            'sender_id'       => $other->id,
        ]);

        $this->withToken($this->token)
            ->deleteJson("/api/messages/{$message->id}")
            ->assertStatus(403);
    }

    public function test_user_can_mark_messages_as_read(): void
    {
        $other = User::factory()->create();
        $conv = Conversation::create(['type' => 'direct', 'created_by' => $other->id]);
        DB::table('conversation_participants')->insert([
            ['conversation_id' => $conv->id, 'user_id' => $this->user->id, 'joined_at' => now()],
            ['conversation_id' => $conv->id, 'user_id' => $other->id, 'joined_at' => now()],
        ]);

        $message = Message::factory()->create([
            'conversation_id' => $conv->id,
            'sender_id'       => $other->id,
        ]);

        $this->withToken($this->token)
            ->postJson("/api/conversations/{$conv->id}/messages/read")
            ->assertOk();

        $this->assertDatabaseHas('message_reads', [
            'message_id' => $message->id,
            'user_id'    => $this->user->id,
        ]);
    }

    public function test_blocked_user_cannot_create_conversation(): void
    {
        $other = User::factory()->create();
        DB::table('blocked_users')->insert([
            'blocker_id' => $other->id,
            'blocked_id' => $this->user->id,
            'created_at' => now(),
        ]);

        $this->withToken($this->token)
            ->postJson('/api/conversations', ['user_id' => $other->id])
            ->assertStatus(403);
    }
}
