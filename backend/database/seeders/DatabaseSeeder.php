<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Task;
use App\Models\Comment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Create admin user
        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        // Create regular users
        $users = [];
        for ($i = 1; $i <= 5; $i++) {
            $users[] = User::create([
                'name' => "User {$i}",
                'email' => "user{$i}@example.com",
                'password' => Hash::make('password'),
                'role' => 'user',
                'is_active' => true,
            ]);
        }

        // Create sample tasks
        $statuses = ['todo', 'in_progress', 'review', 'completed'];
        $priorities = ['low', 'medium', 'high', 'urgent'];
        $tags = [
            ['frontend', 'vue'],
            ['backend', 'laravel'],
            ['design', 'ui/ux'],
            ['testing', 'qa'],
            ['documentation'],
            ['bug-fix'],
            ['feature'],
            ['improvement'],
        ];

        foreach ($users as $user) {
            for ($i = 1; $i <= rand(5, 10); $i++) {
                $task = Task::create([
                    'title' => "Task {$i} for {$user->name}",
                    'description' => "This is a sample task description for task {$i}. It contains detailed information about what needs to be done.",
                    'user_id' => $user->id,
                    'assigned_to' => rand(0, 1) ? $users[array_rand($users)]->id : null,
                    'status' => $statuses[array_rand($statuses)],
                    'priority' => $priorities[array_rand($priorities)],
                    'due_date' => now()->addDays(rand(-5, 30)),
                    'tags' => $tags[array_rand($tags)],
                    'position' => $i,
                ]);

                // Add some comments
                for ($j = 1; $j <= rand(0, 3); $j++) {
                    Comment::create([
                        'task_id' => $task->id,
                        'user_id' => $users[array_rand($users)]->id,
                        'content' => "This is comment {$j} on the task. Adding some thoughts and updates here.",
                    ]);
                }
            }
        }

        $this->command->info('Database seeded successfully!');
        $this->command->info('Admin credentials: admin@example.com / password');
        $this->command->info('User credentials: user1@example.com / password (and user2, user3, etc.)');
    }
}
