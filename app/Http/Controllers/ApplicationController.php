<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreApplicationRequest;
use App\Models\Application;
use App\Models\Job;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApplicationController extends Controller
{
    public function store(StoreApplicationRequest $request): JsonResponse
    {
        $job = Job::findOrFail($request->validated()['job_id']);
        if ($job->status !== 'approved') {
            return response()->json(['message' => 'Job is not accepting applications'], 422);
        }

        $existingApplication = Application::where('job_id', $request->validated()['job_id'])
            ->where('candidate_id', $request->user()->id)
            ->first();

        if ($existingApplication) {
            return response()->json(['message' => 'You have already applied for this job'], 422);
        }

        $resumePath = null;
        if ($request->hasFile('resume')) {
            $resumePath = $request->file('resume')->store('resumes', 'public');
        }

        $application = Application::create([
            'job_id' => $request->validated()['job_id'],
            'candidate_id' => $request->user()->id,
            'cover_letter' => $request->validated()['cover_letter'] ?? null,
            'resume' => $resumePath,
        ]);

        return response()->json([
            'message' => 'Application submitted successfully',
            'data' => $application->load('job')
        ], 201);
    }

    public function withdraw(Request $request, string $id): JsonResponse
    {
        $application = Application::where('id', $id)
            ->where('candidate_id', $request->user()->id)
            ->firstOrFail();

        if ($application->status !== 'pending') {
            return response()->json(['message' => 'Cannot withdraw application after it has been reviewed'], 422);
        }

        $application->delete();

        return response()->json(['message' => 'Application withdrawn successfully']);
    }

    public function myApplications(Request $request): JsonResponse
    {
        if (!$request->user()->isCandidate()) {
            return response()->json(['message' => 'Only candidates can view their applications'], 403);
        }

        $validated = $request->validate([
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $applications = Application::with(['job.category', 'job.technologies'])
            ->where('candidate_id', $request->user()->id)
            ->paginate($validated['per_page'] ?? 15);

        return response()->json($applications);
    }

    public function jobApplications(Request $request, string $jobId): JsonResponse
    {
        if (!$request->user()->isEmployer()) {
            return response()->json(['message' => 'Only employers can view applications for their jobs'], 403);
        }

        $job = Job::findOrFail($jobId);

        if ($job->employer_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $applications = Application::with('candidate')
            ->where('job_id', $jobId)
            ->paginate($validated['per_page'] ?? 15);

        return response()->json($applications);
    }

    public function updateStatus(Request $request, string $id): JsonResponse
    {
        $application = Application::with('job')->findOrFail($id);

        if (!$request->user()->isEmployer()) {
            return response()->json(['message' => 'Only employers can update application status'], 403);
        }

        if ($application->job->employer_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'status' => ['required', 'in:accepted,rejected'],
        ]);

        $application->update([
            'status' => $validated['status']
        ]);

        return response()->json([
            'message' => "Application {$validated['status']} successfully",
            'data' => $application->load('candidate')
        ]);
    }
}