<?php

use App\Models\Category;
use App\Models\Job;
use App\Models\Technology;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->employer = User::factory()->create(['role' => 'employer']);
    $this->candidate = User::factory()->create(['role' => 'candidate']);
    $this->admin = User::factory()->create(['role' => 'admin']);
    $this->category = Category::create(['name' => 'Technology']);
    $this->technology = Technology::create(['name' => 'PHP']);
});

test('authenticated employer can create job', function () {
    Sanctum::actingAs($this->employer);

    $response = $this->postJson('/api/jobs', [
        'title' => 'Senior PHP Developer',
        'description' => 'We are looking for an experienced PHP developer',
        'requirements' => '5+ years of experience',
        'category_id' => $this->category->id,
        'experience_level' => 'senior',
        'work_type' => 'remote',
        'location' => 'New York',
    ]);

    $response->assertStatus(201)
        ->assertJsonPath('message', 'Job created successfully');
});

test('non-employer cannot create job', function () {
    Sanctum::actingAs($this->candidate);

    $response = $this->postJson('/api/jobs', [
        'title' => 'Junior Developer',
        'description' => 'Entry level position',
        'requirements' => '1+ years of experience',
        'category_id' => $this->category->id,
        'experience_level' => 'junior',
        'work_type' => 'onsite',
        'location' => 'San Francisco',
    ]);

    $response->assertStatus(403);
});

test('public can list approved jobs', function () {
    Job::create([
        'title' => 'Test Job',
        'description' => 'Test description',
        'requirements' => 'Test requirements',
        'category_id' => $this->category->id,
        'employer_id' => $this->employer->id,
        'status' => 'approved',
    ]);

    $response = $this->getJson('/api/jobs');

    $response->assertStatus(200)
        ->assertJsonFragment(['title' => 'Test Job']);
});

test('public can view single job', function () {
    $job = Job::create([
        'title' => 'Test Job',
        'description' => 'Test description',
        'requirements' => 'Test requirements',
        'category_id' => $this->category->id,
        'employer_id' => $this->employer->id,
        'status' => 'approved',
    ]);

    $response = $this->getJson("/api/jobs/{$job->id}");

    $response->assertStatus(200)
        ->assertJsonPath('data.title', 'Test Job');
});

test('candidate can apply for job', function () {
    Sanctum::actingAs($this->candidate);

    $job = Job::create([
        'title' => 'Test Job',
        'description' => 'Test description',
        'requirements' => 'Test requirements',
        'category_id' => $this->category->id,
        'employer_id' => $this->employer->id,
        'status' => 'approved',
    ]);

    $response = $this->postJson('/api/applications', [
        'job_id' => $job->id,
        'cover_letter' => 'I am very interested in this position',
    ]);

    $response->assertStatus(201);
});

test('candidate cannot apply for non-approved job', function () {
    Sanctum::actingAs($this->candidate);

    $job = Job::create([
        'title' => 'Test Job',
        'description' => 'Test description',
        'requirements' => 'Test requirements',
        'category_id' => $this->category->id,
        'employer_id' => $this->employer->id,
        'status' => 'pending',
    ]);

    $response = $this->postJson('/api/applications', [
        'job_id' => $job->id,
    ]);

    $response->assertStatus(422);
});

test('candidate can view their applications', function () {
    Sanctum::actingAs($this->candidate);

    $job = Job::create([
        'title' => 'Test Job',
        'description' => 'Test description',
        'requirements' => 'Test requirements',
        'category_id' => $this->category->id,
        'employer_id' => $this->employer->id,
        'status' => 'approved',
    ]);

    $this->postJson('/api/applications', [
        'job_id' => $job->id,
    ]);

    $response = $this->getJson('/api/my-applications');

    $response->assertStatus(200);
});

test('search works by multiple criteria', function () {
    Job::create([
        'title' => 'PHP Developer',
        'description' => 'PHP job description',
        'requirements' => 'PHP requirements',
        'category_id' => $this->category->id,
        'employer_id' => $this->employer->id,
        'status' => 'approved',
        'location' => 'New York',
        'work_type' => 'remote',
        'experience_level' => 'senior',
    ]);

    $response = $this->getJson('/api/jobs/search?location=New York&work_type=remote');

    $response->assertStatus(200);
});

test('admin can update job status', function () {
    Sanctum::actingAs($this->admin);

    $job = Job::create([
        'title' => 'Test Job',
        'description' => 'Test description',
        'requirements' => 'Test requirements',
        'category_id' => $this->category->id,
        'employer_id' => $this->employer->id,
        'status' => 'pending',
    ]);

    $response = $this->patchJson("/api/jobs/{$job->id}/status", [
        'status' => 'approved',
    ]);

    $response->assertStatus(200)
        ->assertJsonPath('message', 'Job status updated successfully to approved');
});

test('non-admin cannot update job status', function () {
    Sanctum::actingAs($this->employer);

    $job = Job::create([
        'title' => 'Test Job',
        'description' => 'Test description',
        'requirements' => 'Test requirements',
        'category_id' => $this->category->id,
        'employer_id' => $this->employer->id,
        'status' => 'pending',
    ]);

    $response = $this->patchJson("/api/jobs/{$job->id}/status", [
        'status' => 'approved',
    ]);

    $response->assertStatus(403);
});