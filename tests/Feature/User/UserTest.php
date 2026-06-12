<?php

namespace Tests\Feature\User;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserTest extends TestCase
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

    public function test_user_can_list_users(): void
    {
        User::factory(5)->create();

        $this->withToken($this->token)
            ->getJson('/api/users')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta']);
    }

    public function test_user_can_search_users(): void
    {
        User::factory()->create(['name' => 'Alice Smith']);
        User::factory()->create(['name' => 'Bob Jones']);

        $this->withToken($this->token)
            ->getJson('/api/users?search=Alice')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_authenticated_user_is_excluded_from_people_listing(): void
    {
        User::factory(5)->create();

        $response = $this->withToken($this->token)
            ->getJson('/api/users')
            ->assertOk();

        $ids = collect($response->json('data'))->pluck('id');

        $this->assertNotContains($this->user->id, $ids->all());
    }

    public function test_authenticated_user_is_excluded_from_search_results(): void
    {
        // Give the authenticated user a distinctive, searchable name.
        $this->user->update(['name' => 'Zelda Searchable', 'username' => 'zelda_self']);
        // A different user that also matches the same search term.
        $other = User::factory()->create(['name' => 'Zelda Other', 'username' => 'zelda_other']);

        $response = $this->withToken($this->token)
            ->getJson('/api/users?search=Zelda')
            ->assertOk();

        $ids = collect($response->json('data'))->pluck('id');

        $this->assertNotContains($this->user->id, $ids->all());
        $this->assertContains($other->id, $ids->all());
        $this->assertCount(1, $ids);
    }

    public function test_pagination_total_excludes_authenticated_user(): void
    {
        // 5 other users + the authenticated user = 6 rows in the table,
        // but the People listing total must report only the 5 others.
        User::factory(5)->create();

        $this->assertSame(6, User::count());

        $response = $this->withToken($this->token)
            ->getJson('/api/users?per_page=50')
            ->assertOk();

        $this->assertSame(5, $response->json('meta.total'));
        $this->assertCount(5, $response->json('data'));
    }

    public function test_authenticated_user_excluded_across_paginated_pages(): void
    {
        // 25 other users, paginated 10 per page => the self row must never
        // appear on any page and the total stays at 25.
        User::factory(25)->create();

        $seenIds = [];
        for ($page = 1; $page <= 3; $page++) {
            $response = $this->withToken($this->token)
                ->getJson("/api/users?per_page=10&page={$page}")
                ->assertOk();

            $this->assertSame(25, $response->json('meta.total'));

            foreach ($response->json('data') as $row) {
                $seenIds[] = $row['id'];
            }
        }

        $this->assertNotContains($this->user->id, $seenIds);
        $this->assertCount(25, array_unique($seenIds));
    }

    public function test_user_can_follow_another_user(): void
    {
        $target = User::factory()->create();

        $this->withToken($this->token)
            ->postJson("/api/users/{$target->id}/follow")
            ->assertOk();

        $this->assertDatabaseHas('followers', [
            'follower_id'  => $this->user->id,
            'following_id' => $target->id,
        ]);
    }

    public function test_user_can_unfollow_another_user(): void
    {
        $target = User::factory()->create();
        $this->user->following()->attach($target->id, ['created_at' => now()]);

        $this->withToken($this->token)
            ->deleteJson("/api/users/{$target->id}/follow")
            ->assertOk();

        $this->assertDatabaseMissing('followers', [
            'follower_id'  => $this->user->id,
            'following_id' => $target->id,
        ]);
    }

    public function test_user_can_block_another_user(): void
    {
        $target = User::factory()->create();

        $this->withToken($this->token)
            ->postJson("/api/users/{$target->id}/block")
            ->assertOk();

        $this->assertDatabaseHas('blocked_users', [
            'blocker_id' => $this->user->id,
            'blocked_id' => $target->id,
        ]);
    }

    public function test_user_can_unblock(): void
    {
        $target = User::factory()->create();
        \DB::table('blocked_users')->insert([
            'blocker_id' => $this->user->id,
            'blocked_id' => $target->id,
            'created_at' => now(),
        ]);

        $this->withToken($this->token)
            ->deleteJson("/api/users/{$target->id}/block")
            ->assertOk();

        $this->assertDatabaseMissing('blocked_users', [
            'blocker_id' => $this->user->id,
            'blocked_id' => $target->id,
        ]);
    }

    public function test_blocked_user_cannot_follow_blocker(): void
    {
        $target = User::factory()->create();
        \DB::table('blocked_users')->insert([
            'blocker_id' => $this->user->id,
            'blocked_id' => $target->id,
            'created_at' => now(),
        ]);

        $targetToken = $target->createToken('test')->plainTextToken;

        $this->withToken($targetToken)
            ->postJson("/api/users/{$this->user->id}/follow")
            ->assertStatus(403);
    }

    public function test_user_can_get_followers_list(): void
    {
        $follower = User::factory()->create();
        \DB::table('followers')->insert([
            'follower_id'  => $follower->id,
            'following_id' => $this->user->id,
            'created_at'   => now(),
        ]);

        $this->withToken($this->token)
            ->getJson("/api/users/{$this->user->id}/followers")
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    // ─── Following tab (GET /api/users/me/following) ────────────────────────

    public function test_my_following_returns_only_followed_users(): void
    {
        $followed    = User::factory(3)->create();
        $notFollowed = User::factory(2)->create();

        foreach ($followed as $u) {
            $this->user->following()->attach($u->id, ['created_at' => now()]);
        }

        $response = $this->withToken($this->token)
            ->getJson('/api/users/me/following')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta'])
            ->assertJsonCount(3, 'data');

        $ids = collect($response->json('data'))->pluck('id');

        foreach ($followed as $u) {
            $this->assertContains($u->id, $ids->all());
        }
        foreach ($notFollowed as $u) {
            $this->assertNotContains($u->id, $ids->all());
        }
    }

    public function test_my_following_marks_each_user_as_following(): void
    {
        $target = User::factory()->create();
        $this->user->following()->attach($target->id, ['created_at' => now()]);

        $this->withToken($this->token)
            ->getJson('/api/users/me/following')
            ->assertOk()
            ->assertJsonPath('data.0.is_following', true);
    }

    public function test_authenticated_user_never_appears_in_their_following_list(): void
    {
        // Even if a self-follow row were somehow present, the user must not
        // appear. (Self-follow is blocked at the service layer.)
        User::factory(2)->create()->each(
            fn ($u) => $this->user->following()->attach($u->id, ['created_at' => now()])
        );

        $response = $this->withToken($this->token)
            ->getJson('/api/users/me/following')
            ->assertOk();

        $this->assertNotContains(
            $this->user->id,
            collect($response->json('data'))->pluck('id')->all()
        );
    }

    public function test_my_following_is_empty_when_following_no_one(): void
    {
        $this->withToken($this->token)
            ->getJson('/api/users/me/following')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.total', 0);
    }

    public function test_my_following_can_be_searched(): void
    {
        $alice = User::factory()->create(['name' => 'Alice Following']);
        $bob   = User::factory()->create(['name' => 'Bob Following']);
        $this->user->following()->attach($alice->id, ['created_at' => now()]);
        $this->user->following()->attach($bob->id, ['created_at' => now()]);

        $this->withToken($this->token)
            ->getJson('/api/users/me/following?search=Alice')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $alice->id);
    }

    public function test_my_following_is_paginated(): void
    {
        $followed = User::factory(25)->create();
        foreach ($followed as $u) {
            $this->user->following()->attach($u->id, ['created_at' => now()]);
        }

        $this->withToken($this->token)
            ->getJson('/api/users/me/following?per_page=10')
            ->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.total', 25)
            ->assertJsonPath('meta.last_page', 3);
    }

    public function test_my_following_excludes_soft_deleted_users(): void
    {
        $active  = User::factory()->create();
        $deleted = User::factory()->create();
        $this->user->following()->attach($active->id, ['created_at' => now()]);
        $this->user->following()->attach($deleted->id, ['created_at' => now()]);

        $deleted->delete(); // soft delete

        $response = $this->withToken($this->token)
            ->getJson('/api/users/me/following')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->assertSame($active->id, $response->json('data.0.id'));
    }

    public function test_my_following_requires_authentication(): void
    {
        $this->getJson('/api/users/me/following')->assertUnauthorized();
    }

    public function test_unfollow_removes_relationship_and_updates_following_list(): void
    {
        $target = User::factory()->create();
        $this->user->following()->attach($target->id, ['created_at' => now()]);

        $this->withToken($this->token)
            ->deleteJson("/api/users/{$target->id}/follow")
            ->assertOk();

        $this->assertDatabaseMissing('followers', [
            'follower_id'  => $this->user->id,
            'following_id' => $target->id,
        ]);

        $this->withToken($this->token)
            ->getJson('/api/users/me/following')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_user_cannot_unfollow_themselves(): void
    {
        $this->withToken($this->token)
            ->deleteJson("/api/users/{$this->user->id}/follow")
            ->assertStatus(422);
    }

    public function test_unfollowing_a_non_followed_user_is_a_safe_noop(): void
    {
        $target = User::factory()->create(); // never followed

        $this->withToken($this->token)
            ->deleteJson("/api/users/{$target->id}/follow")
            ->assertOk();

        $this->assertDatabaseMissing('followers', [
            'follower_id'  => $this->user->id,
            'following_id' => $target->id,
        ]);
    }
}
