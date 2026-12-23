<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\GoalResource;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

#[Group('Goals', 'Daily, per-meal and weekly targets set by the nutritionist. Meals are scored against these.', weight: 3)]
class GoalController extends Controller
{
    /**
     * Get Goals.
     *
     * The active daily, per-meal and weekly goals.
     *
     * `data` is null when the nutritionist has not set goals yet.
     */
    public function show(Request $request): JsonResponse|GoalResource
    {
        $goal = $request->user()->activeGoal()->with('setter')->first();

        return $goal ? new GoalResource($goal) : response()->json(['data' => null]);
    }
}
