<?php

namespace Database\Seeders;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Guard: skip entirely if demo user already exists
        if (User::where('email', 'demo@chatapp.com')->exists()) {
            $this->command->warn('Database already seeded. Run [migrate:fresh --seed] to reset.');
            return;
        }

        // Create demo user
        $admin = User::factory()->create([
            'name'     => 'Demo User',
            'username' => 'demo',
            'email'    => 'demo@chatapp.com',
            'password' => bcrypt('password'),
        ]);

        // Create 10 regular users
        $users = User::factory(10)->create();

        // Create follow relationships
        foreach ($users->take(5) as $user) {
            DB::table('followers')->insertOrIgnore([
                'follower_id'  => $admin->id,
                'following_id' => $user->id,
                'created_at'   => now(),
            ]);
            DB::table('followers')->insertOrIgnore([
                'follower_id'  => $user->id,
                'following_id' => $admin->id,
                'created_at'   => now(),
            ]);
        }

        // Create conversations between demo user and first 3 users
        foreach ($users->take(3) as $peer) {
            $conversation = Conversation::create([
                'type'       => 'direct',
                'created_by' => $admin->id,
            ]);

            DB::table('conversation_participants')->insertOrIgnore([
                ['conversation_id' => $conversation->id, 'user_id' => $admin->id, 'joined_at' => now()],
                ['conversation_id' => $conversation->id, 'user_id' => $peer->id,  'joined_at' => now()],
            ]);

            for ($i = 0; $i < 5; $i++) {
                $sender = ($i % 2 === 0) ? $admin : $peer;
                Message::create([
                    'conversation_id' => $conversation->id,
                    'sender_id'       => $sender->id,
                    'body'            => fake()->sentence(),
                    'type'            => 'text',
                ]);
            }

            $conversation->update(['last_message_at' => now()]);
        }

        $this->command->info('Database seeded successfully.');
        $this->command->info('Demo login: demo@chatapp.com / password');
    }
}
