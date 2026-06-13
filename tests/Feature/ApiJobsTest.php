<?php

use App\Models\User;
use App\Models\Job;
use App\Models\Category;
use App\Models\Technology;
use Laravel\Sanctum\Sanctum;

test('anyone can view approved jobs', function () {
    Job::factory()->count(3)->create(['status' => 'approved']);
    Job::factory()->pending()->create();

    $response = $this->getJson('/api/jobs');

    $response->assertStatus(200)
        ->assertJsonCount(3, 'data');
});

test('anyone can view job details', function () {
    $job = Job::factory()->create(['status' => 'approved']);

    $response = $this->getJson("/api/jobs/{$job->id}");

    $response->assertStatus(200)
        ->assertJsonPath('data.id', $job->id)
        ->assertJsonPath('data.title', $job->title);
});

test('anyone can search approved jobs', function () {
    $phpCategory = Category::factory()->create(['name' => 'Backend Development']);
    $job1 = Job::factory()->create([
        'title' => 'Senior Laravel Developer',
        'category_id' => $phpCategory->id,
        'status' => 'approved'
    ]);
    $job2 = Job::factory()->create([
        'title' => 'Frontend React Engineer',
        'status' => 'approved'
    ]);

    // Search by title
    $response = $this->getJson('/api/jobs/search?keyword=Laravel');
    $response->assertStatus(200)
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $job1->id);

    // Search by category
    $response = $this->getJson('/api/jobs/search?keyword=Backend');
    $response->assertStatus(200)
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $job1->id);
});

test('anyone can view jobs in a specific category', function () {
    $category1 = Category::factory()->create();
    $category2 = Category::factory()->create();

    Job::factory()->count(2)->create(['category_id' => $category1->id]);
    Job::factory()->create(['category_id' => $category2->id]);

    $response = $this->getJson("/api/jobs_in_Category/{$category1->id}");

    $response->assertStatus(200)
        ->assertJsonCount(2, 'data');
});

test('candidates cannot create jobs', function () {
    $candidate = User::factory()->candidate()->create();
    Sanctum::actingAs($candidate);

    $category = Category::factory()->create();

    $response = $this->postJson('/api/jobs', [
        'title' => 'Fake Job',
        'description' => 'This is a description that is at least twenty characters long.',
        'work_type' => 'remote',
        'location' => 'Cairo',
        'experience_level' => 'junior',
        'requirements' => 'Patience.',
        'category_id' => $category->id,
        'technologies' => ['PHP', 'Laravel']
    ]);

    $response->assertStatus(403);
});

test('employers can create jobs', function () {
    $employer = User::factory()->employer()->create();
    Sanctum::actingAs($employer);

    $category = Category::factory()->create();

    $response = $this->postJson('/api/jobs', [
        'title' => 'Senior Laravel Developer',
        'description' => 'This is a description that is at least twenty characters long.',
        'work_type' => 'remote',
        'location' => 'Cairo',
        'experience_level' => 'junior',
        'requirements' => 'Patience.',
        'category_id' => $category->id,
        'technologies' => ['PHP', 'Laravel'],
        'min_salary' => 50000,
        'max_salary' => 80000,
    ]);

    $response->assertStatus(201)
        ->assertJsonPath('message', 'Job created successfully')
        ->assertJsonPath('data.title', 'Senior Laravel Developer');

    $this->assertDatabaseHas('jobs', [
        'title' => 'Senior Laravel Developer',
        'employer_id' => $employer->id,
        'min_salary' => 50000,
        'max_salary' => 80000,
    ]);
});

test('employer can update their own job', function () {
    $employer = User::factory()->employer()->create();
    $job = Job::factory()->create(['employer_id' => $employer->id]);
    Sanctum::actingAs($employer);

    $response = $this->putJson("/api/jobs/{$job->id}", [
        'title' => 'Updated Title',
        'min_salary' => 60000,
    ]);

    $response->assertStatus(200)
        ->assertJsonPath('message', 'Job updated successfully')
        ->assertJsonPath('data.title', 'Updated Title');

    $this->assertDatabaseHas('jobs', [
        'id' => $job->id,
        'title' => 'Updated Title',
        'min_salary' => 60000,
    ]);
});

test('employer cannot update someone else\'s job', function () {
    $employer1 = User::factory()->employer()->create();
    $employer2 = User::factory()->employer()->create();
    $job = Job::factory()->create(['employer_id' => $employer1->id]);
    Sanctum::actingAs($employer2);

    $response = $this->putJson("/api/jobs/{$job->id}", [
        'title' => 'Malicious Update',
    ]);

    $response->assertStatus(403)
        ->assertJsonPath('message', 'Unauthorized');
});

test('employer can delete their own job', function () {
    $employer = User::factory()->employer()->create();
    $job = Job::factory()->create(['employer_id' => $employer->id]);
    Sanctum::actingAs($employer);

    $response = $this->deleteJson("/api/jobs/{$job->id}");

    $response->assertStatus(200)
        ->assertJsonPath('message', 'Job deleted successfully');

    $this->assertDatabaseMissing('jobs', ['id' => $job->id]);
});

test('employer can manage job technologies', function () {
    $employer = User::factory()->employer()->create();
    $job = Job::factory()->create(['employer_id' => $employer->id]);
    Sanctum::actingAs($employer);

    // Add technology
    $response = $this->postJson("/api/jobs/{$job->id}/technology", [
        'name' => 'Laravel'
    ]);

    $response->assertStatus(200)
        ->assertJsonPath('message', 'Technology added successfully');

    $tech = Technology::where('name', 'Laravel')->first();
    $this->assertNotNull($tech);
    $this->assertDatabaseHas('job_technology', [
        'job_id' => $job->id,
        'technology_id' => $tech->id
    ]);

    // Remove technology
    $response = $this->deleteJson("/api/jobs/{$job->id}/technology/{$tech->id}");
    $response->assertStatus(200)
        ->assertJsonPath('message', 'Technology removed from job');

    $this->assertDatabaseMissing('job_technology', [
        'job_id' => $job->id,
        'technology_id' => $tech->id
    ]);
});

test('users can register, login, and logout via API', function () {
    // API Register
    $response = $this->postJson('/api/register', [
        'name' => 'API User',
        'email' => 'apiuser@example.com',
        'password' => 'password123',
        'role' => 'employer'
    ]);

    $response->assertStatus(200)
        ->assertJsonStructure(['message', 'token', 'user'])
        ->assertJsonPath('message', 'Register successful');

    $this->assertDatabaseHas('users', [
        'email' => 'apiuser@example.com',
        'role' => 'employer'
    ]);

    // API Login
    $response = $this->postJson('/api/login', [
        'email' => 'apiuser@example.com',
        'password' => 'password123',
    ]);

    $response->assertStatus(200)
        ->assertJsonStructure(['message', 'token', 'user'])
        ->assertJsonPath('message', 'Login successful');

    $token = $response->json('token');

    // API Logout
    $response = $this->withHeader('Authorization', "Bearer {$token}")
        ->deleteJson('/api/logout');

    $response->assertStatus(200)
        ->assertJsonPath('message', 'Logged out successfully');
});

test('employers can view their posted jobs with statuses', function () {
    $employer = User::factory()->employer()->create();
    $otherEmployer = User::factory()->employer()->create();

    $job1 = Job::factory()->create(['employer_id' => $employer->id, 'status' => 'approved']);
    $job2 = Job::factory()->create(['employer_id' => $employer->id, 'status' => 'pending']);
    $job3 = Job::factory()->create(['employer_id' => $otherEmployer->id, 'status' => 'approved']);

    Sanctum::actingAs($employer);

    $response = $this->getJson('/api/employer/jobs');

    $response->assertStatus(200)
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.id', $job1->id)
        ->assertJsonPath('data.1.id', $job2->id);
});

test('candidates cannot view employer posted jobs', function () {
    $candidate = User::factory()->candidate()->create();
    Sanctum::actingAs($candidate);

    $response = $this->getJson('/api/employer/jobs');

    $response->assertStatus(403)
        ->assertJsonPath('message', 'Only employers can view their posted jobs.');
});

test('admins can approve a pending job', function () {
    $admin = User::factory()->admin()->create();
    $job = Job::factory()->pending()->create();

    Sanctum::actingAs($admin);

    $response = $this->patchJson("/api/jobs/{$job->id}/status", [
        'status' => 'approved'
    ]);

    $response->assertStatus(200)
        ->assertJsonPath('message', 'Job status updated successfully to approved')
        ->assertJsonPath('data.status', 'approved');

    $this->assertDatabaseHas('jobs', [
        'id' => $job->id,
        'status' => 'approved'
    ]);
});

test('admins can reject a pending job', function () {
    $admin = User::factory()->admin()->create();
    $job = Job::factory()->pending()->create();

    Sanctum::actingAs($admin);

    $response = $this->patchJson("/api/jobs/{$job->id}/status", [
        'status' => 'rejected'
    ]);

    $response->assertStatus(200)
        ->assertJsonPath('message', 'Job status updated successfully to rejected')
        ->assertJsonPath('data.status', 'rejected');

    $this->assertDatabaseHas('jobs', [
        'id' => $job->id,
        'status' => 'rejected'
    ]);
});

test('employers cannot update a job\'s status', function () {
    $employer = User::factory()->employer()->create();
    $job = Job::factory()->pending()->create(['employer_id' => $employer->id]);

    Sanctum::actingAs($employer);

    $response = $this->patchJson("/api/jobs/{$job->id}/status", [
        'status' => 'approved'
    ]);

    $response->assertStatus(403)
        ->assertJsonPath('message', 'Unauthorized. Admin role required.');
});
