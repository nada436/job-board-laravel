<?php

namespace App\Http\Controllers;

use App\Models\Technology;
use App\Models\Job;
use Illuminate\Http\Request;

class TechnologyController extends Controller
{
    public function addTechnology(Request $request, string $id)
    {
        $job = Job::findOrFail($id);

        $request->validate([
            'name' => ['required', 'string', 'max:255']
        ]);

        $tech = Technology::firstOrCreate([
            'name' => $request->name
        ]);

        $job->technologies()->syncWithoutDetaching([$tech->id]);

        return response()->json([
            'message' => 'Technology added successfully',
            'data' => $job->load('technologies')
        ]);
    }

    public function removeTechnology(Request $request, string $id, string $techId)
    {
        $job = Job::findOrFail($id);

        $job->technologies()->detach($techId);

        return response()->json([
            'message' => 'Technology removed from job'
        ]);
    }
}
