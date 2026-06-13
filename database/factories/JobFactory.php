<?php

namespace Database\Factories;

use App\Models\Job;
use App\Models\User;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

class JobFactory extends Factory
{
    protected $model = Job::class;

    public function definition(): array
    {
        return [
            'title' => fake()->jobTitle(),
            'description' => fake()->paragraphs(3, true),
            'requirements' => fake()->paragraph(),
            'responsibilities' => fake()->paragraph(),
            'benefits' => fake()->paragraph(),
            'experience_level' => fake()->randomElement(['junior', 'mid', 'senior']),
            'location' => fake()->city(),
            'work_type' => fake()->randomElement(['remote', 'onsite', 'hybrid']),
            'application_deadline' => now()->addDays(30),
            'status' => 'approved',
            'employer_id' => User::factory(),
            'category_id' => Category::factory(),
            'min_salary' => fake()->numberBetween(30000, 100000),
            'max_salary' => fake()->numberBetween(50000, 150000),
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'pending',
        ]);
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'approved',
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'rejected',
        ]);
    }
}