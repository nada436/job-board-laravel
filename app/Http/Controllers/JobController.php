<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreJobRequest;
use App\Http\Requests\UpdateJobRequest;
use Illuminate\Http\Request;
use App\Models\Job;
use App\Models\Category;
use App\Models\Technology;
use Illuminate\Http\JsonResponse;

class JobController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $jobs = Job::with(['category', 'technologies'])
            ->where('status', 'approved')
            ->paginate($validated['per_page'] ?? 15);

        return response()->json($jobs);
    }

    public function store(StoreJobRequest $request): JsonResponse
    {
        $job = Job::create([
            'category_id' => $request->category_id,
            'title' => $request->title,
            'description' => $request->description,
            'requirements' => $request->requirements,
            'responsibilities' => $request->responsibilities,
            'benefits' => $request->benefits,
            'experience_level' => $request->experience_level,
            'location' => $request->location,
            'work_type' => $request->work_type,
            'application_deadline' => $request->application_deadline,
            'min_salary' => $request->min_salary,
            'max_salary' => $request->max_salary,
            'employer_id' => auth()->id(),
        ]);

        if ($request->has('technologies')) {
            foreach ($request->technologies as $name) {
                $tech = Technology::firstOrCreate(['name' => $name]);
                $job->technologies()->attach($tech->id);
            }
        }

        $job->load(['category', 'technologies']);

        return response()->json([
            'message' => 'Job created successfully',
            'data' => $job
        ], 201);
    }

    public function show(string $id): JsonResponse
    {
        $job = Job::with(['category', 'technologies', 'employer:id,name,email'])
            ->where('status', 'approved')
            ->findOrFail($id);

        return response()->json(['data' => $job]);
    }

    public function update(UpdateJobRequest $request, string $id): JsonResponse
    {
        $job = Job::findOrFail($id);

        $job->update($request->validated());

        if ($request->has('technologies')) {
            $techIds = [];
            foreach ($request->technologies as $name) {
                $tech = Technology::firstOrCreate(['name' => $name]);
                $techIds[] = $tech->id;
            }
            $job->technologies()->sync($techIds);
        }

        $job->load(['category', 'technologies']);

        return response()->json([
            'message' => 'Job updated successfully',
            'data' => $job
        ]);
    }

    public function destroy(string $id): JsonResponse
    {
        $job = Job::findOrFail($id);
        $job->delete();

        return response()->json([
            'message' => 'Job deleted successfully'
        ]);
    }

    public function get_jobs_bycategory(string $id): JsonResponse
    {
        Category::findOrFail($id);
        $jobs = Job::with(['category', 'technologies'])
            ->where('category_id', $id)
            ->where('status', 'approved')
            ->get();

        return response()->json([
            'data' => $jobs
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'keyword' => ['nullable', 'string'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'location' => ['nullable', 'string'],
            'work_type' => ['nullable', 'in:remote,onsite,hybrid'],
            'experience_level' => ['nullable', 'in:junior,mid,senior'],
            'min_salary' => ['nullable', 'integer', 'min:0'],
            'max_salary' => ['nullable', 'integer', 'min:0'],
            'technology' => ['nullable', 'string'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Job::query()
            ->with(['category', 'technologies'])
            ->where('status', 'approved');

        if ($validated['keyword'] ?? null) {
            $query->where(function ($q) use ($validated) {
                $q->where('title', 'like', "%{$validated['keyword']}%")
                    ->orWhereHas('category', function ($q) use ($validated) {
                        $q->where('name', 'like', "%{$validated['keyword']}%");
                    })
                    ->orWhereHas('technologies', function ($q) use ($validated) {
                        $q->where('name', 'like', "%{$validated['keyword']}%");
                    });
            });
        }

        if ($validated['category_id'] ?? null) {
            $query->where('category_id', $validated['category_id']);
        }

        if ($validated['location'] ?? null) {
            $query->where('location', 'like', "%{$validated['location']}%");
        }

        if ($validated['work_type'] ?? null) {
            $query->where('work_type', $validated['work_type']);
        }

        if ($validated['experience_level'] ?? null) {
            $query->where('experience_level', $validated['experience_level']);
        }

        if ($validated['technology'] ?? null) {
            $query->whereHas('technologies', function ($q) use ($validated) {
                $q->where('name', 'like', "%{$validated['technology']}%");
            });
        }

        if (($validated['min_salary'] ?? null) || ($validated['max_salary'] ?? null)) {
            $query->where(function ($q) use ($validated) {
                if ($validated['min_salary'] ?? null) {
                    $q->where('min_salary', '>=', $validated['min_salary'])
                        ->orWhere('max_salary', '>=', $validated['min_salary']);
                }
                if ($validated['max_salary'] ?? null) {
                    $q->where('max_salary', '<=', $validated['max_salary'])
                        ->orWhere('min_salary', '<=', $validated['max_salary'])
                        ->orWhereNull('max_salary');
                }
            });
        }

        $jobs = $query->paginate($validated['per_page'] ?? 15);

        return response()->json($jobs);
    }

    public function employerJobs(Request $request): JsonResponse
    {
        if (!$request->user()->isEmployer()) {
            return response()->json(['message' => 'Only employers can view their posted jobs.'], 403);
        }

        $jobs = Job::with(['category', 'technologies'])
            ->where('employer_id', $request->user()->id)
            ->get();

        return response()->json([
            'data' => $jobs
        ]);
    }

    public function updateStatus(Request $request, string $id): JsonResponse
    {
        if (!$request->user()->isAdmin()) {
            return response()->json(['message' => 'Unauthorized. Admin role required.'], 403);
        }

        $job = Job::findOrFail($id);

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:pending,approved,rejected'],
        ]);

        $job->update([
            'status' => $validated['status']
        ]);

        return response()->json([
            'message' => "Job status updated successfully to {$validated['status']}",
            'data' => $job->load(['category', 'technologies'])
        ]);
    }
}
