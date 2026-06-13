<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Category;
use App\Models\Technology;
use App\Models\Job;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Create categories
        $categories = [
            'Technology',
            'Marketing',
            'Sales',
            'Design',
            'Finance'
        ];

        foreach ($categories as $categoryName) {
            Category::create(['name' => $categoryName]);
        }

        // Create technologies
        $technologies = [
            'PHP', 'Laravel', 'Vue.js', 'React', 'Node.js', 
            'Python', 'Django', 'Java', 'Spring', 'Angular'
        ];

        foreach ($technologies as $techName) {
            Technology::create(['name' => $techName]);
        }

        // Create test users
        $employer = User::create([
            'name' => 'Employer User',
            'email' => 'employer@example.com',
            'password' => bcrypt('password'),
            'role' => 'employer',
            'email_verified_at' => now(),
        ]);

        $candidate = User::create([
            'name' => 'Candidate User',
            'email' => 'candidate@example.com',
            'password' => bcrypt('password'),
            'role' => 'candidate',
            'email_verified_at' => now(),
        ]);

        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        // Create sample jobs
        $job1 = Job::create([
            'title' => 'Senior Laravel Developer',
            'description' => 'We are looking for an experienced Laravel developer',
            'requirements' => '5+ years of Laravel experience',
            'category_id' => 1,
            'employer_id' => $employer->id,
            'status' => 'approved',
            'experience_level' => 'senior',
            'work_type' => 'remote',
            'location' => 'New York',
            'min_salary' => 70000,
            'max_salary' => 120000,
        ]);

        $job1->technologies()->attach([1, 2]); // PHP, Laravel

        $job2 = Job::create([
            'title' => 'Frontend React Developer',
            'description' => 'Join our frontend team',
            'requirements' => '3+ years of React experience',
            'category_id' => 1,
            'employer_id' => $employer->id,
            'status' => 'approved',
            'experience_level' => 'mid',
            'work_type' => 'onsite',
            'location' => 'San Francisco',
            'min_salary' => 60000,
            'max_salary' => 100000,
        ]);

        $job2->technologies()->attach([3]); // Vue.js
    }
}