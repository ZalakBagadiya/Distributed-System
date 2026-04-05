<?php

namespace App\Http\Controllers;

use App\Models\UserProgress;
use Illuminate\Http\Request;

class ProgressReportController extends Controller
{
    public function index(Request $request)
    {
        $query = UserProgress::whereNotNull('license_id');

        if ($request->filled('name')) {
            $query->where('user_name', 'like', '%' . $request->name . '%');
        }
        if ($request->filled('email')) {
            $query->where('user_email', 'like', '%' . $request->email . '%');
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('course_name')) {
            $query->where('course_name', 'like', '%' . $request->course_name . '%');
        }

        $sortBy = $request->input('sort_by', 'enrolled_at');
        $sortDir = $request->input('sort_dir', 'desc');

        $allowedSorts = [
            'user_name', 'user_email', 'course_name',
            'progress', 'status', 'enrolled_at', 'completed_at',
        ];

        $sortColumn = in_array($sortBy, $allowedSorts) ? $sortBy : 'enrolled_at';
        $query->orderBy($sortColumn, $sortDir === 'asc' ? 'asc' : 'desc');

        
        $results = $query->paginate($request->input('per_page', 15));

        $data = collect($results->items())->map(fn ($row) => [
            'user_name' => $row->user_name,
            'user_email' => $row->user_email,
            'course_name' => $row->course_name,
            'progress' => $row->progress,
            'status' => $row->status,
            'enrolled_at' => $row->enrolled_at,
            'completed_at' => $row->completed_at,
        ]);

        return response()->json([
            'data' => $data,
            'current_page' => $results->currentPage(),
            'per_page' => $results->perPage(),
            'total' => $results->total(),
            'last_page' => $results->lastPage(),
            'filters' => $request->only(['name', 'email', 'status', 'course_name']),
            'sort_by' => $sortBy,
            'sort_dir' => $sortDir,
        ]);
    }
}
