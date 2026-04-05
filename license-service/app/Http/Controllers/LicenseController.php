<?php

namespace App\Http\Controllers;

use App\Models\License;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LicenseController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = License::query();

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('user_ids')) {
            $query->whereIn('user_id', explode(',', $request->user_ids));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('course_name')) {
            $query->where('course_name', 'like', '%' . $request->course_name . '%');
        }

        $allowedSortFields = ['course_name', 'progress', 'status', 'enrolled_at', 'completed_at', 'created_at'];
        $sortBy = in_array($request->input('sort_by'), $allowedSortFields) ? $request->input('sort_by') : 'created_at';
        $sortDir = $request->input('sort_dir') === 'asc' ? 'asc' : 'desc';

        // When sorting by user columns, the caller passes pre-sorted user IDs
        // Use FIELD() to preserve that order
        if ($request->filled('user_id_order')) {
            $orderedIds = array_map('intval', explode(',', $request->user_id_order));
            $placeholders = implode(',', $orderedIds);
            $query->orderByRaw("FIELD(user_id, {$placeholders})");
        } else {
            $query->orderBy($sortBy, $sortDir);
        }

        $licenses = $query->paginate($request->input('per_page', 15));

        return response()->json($licenses);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => 'required|integer',
            'course_name' => 'required|string|max:255',
            'progress' => 'sometimes|integer|min:0|max:100',
            'status' => 'sometimes|in:not_started,in_progress,completed',
            'enrolled_at' => 'sometimes|date',
            'completed_at' => 'sometimes|nullable|date',
        ]);

        $license = License::create($validated);

        return response()->json($license, 201);
    }

    public function show(License $license): JsonResponse
    {
        return response()->json($license);
    }

    public function update(Request $request, License $license): JsonResponse
    {
        $validated = $request->validate([
            'course_name' => 'sometimes|string|max:255',
            'progress' => 'sometimes|integer|min:0|max:100',
            'status' => 'sometimes|in:not_started,in_progress,completed',
            'enrolled_at' => 'sometimes|date',
            'completed_at' => 'sometimes|nullable|date',
        ]);

        $license->update($validated);

        return response()->json($license);
    }

    public function destroy(License $license): JsonResponse
    {
        $license->delete();

        return response()->json(null, 204);
    }
}
