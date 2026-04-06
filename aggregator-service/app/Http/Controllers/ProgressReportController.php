<?php

namespace App\Http\Controllers;

use App\Models\UserProgress;
use App\Services\ElasticsearchService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ProgressReportController extends Controller
{
    public function __construct(private ElasticsearchService $es) {}

    public function index(Request $request)
    {
        $filters = $request->only(['name', 'email', 'status', 'course_name']);
        $sortBy = $request->input('sort_by', 'enrolled_at');
        $sortDir = $request->input('sort_dir', 'desc');
        $perPage = (int) $request->input('per_page', 15);
        $page = (int) $request->input('page', 1);

        $allowedSorts = [
            'user_name', 'user_email', 'course_name',
            'progress', 'status', 'enrolled_at', 'completed_at',
        ];
        $sortBy = in_array($sortBy, $allowedSorts) ? $sortBy : 'enrolled_at';
        $sortDir = $sortDir === 'asc' ? 'asc' : 'desc';

        // Build version-based cache key
        $version = Cache::get('progress_report:version', 1);
        $paramsHash = md5(json_encode([$filters, $sortBy, $sortDir, $page, $perPage]));
        $cacheKey = "progress_report:v{$version}:{$paramsHash}";

        $result = Cache::remember($cacheKey, 60, function () use ($filters, $sortBy, $sortDir, $page, $perPage) {
            try {
                return $this->searchFromElasticsearch($filters, $sortBy, $sortDir, $page, $perPage);
            } catch (\Throwable $e) {
                // ES unavailable — fallback to SQLite (uncached by returning null)
                return null;
            }
        });

        // If ES failed, query SQLite directly (don't cache the fallback)
        if ($result === null) {
            Cache::forget($cacheKey);
            $result = $this->searchFromDatabase($filters, $sortBy, $sortDir, $page, $perPage);
        }

        return response()->json(array_merge($result, [
            'filters' => $filters,
            'sort_by' => $sortBy,
            'sort_dir' => $sortDir,
        ]));
    }

    private function searchFromElasticsearch(array $filters, string $sortBy, string $sortDir, int $page, int $perPage): array
    {
        $esResult = $this->es->search($filters, $sortBy, $sortDir, $page, $perPage);

        $total = $esResult['total'];
        $lastPage = max(1, (int) ceil($total / $perPage));

        $data = array_map(fn ($item) => [
            'user_name' => $item['user_name'] ?? '',
            'user_email' => $item['user_email'] ?? '',
            'course_name' => $item['course_name'] ?? '',
            'progress' => $item['progress'] ?? 0,
            'status' => $item['status'] ?? 'not_started',
            'enrolled_at' => $item['enrolled_at'] ?? null,
            'completed_at' => $item['completed_at'] ?? null,
        ], $esResult['data']);

        return [
            'data' => $data,
            'current_page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'last_page' => $lastPage,
        ];
    }

    private function searchFromDatabase(array $filters, string $sortBy, string $sortDir, int $page, int $perPage): array
    {
        $query = UserProgress::whereNotNull('license_id');

        if (!empty($filters['name'])) {
            $query->where('user_name', 'like', '%' . $filters['name'] . '%');
        }
        if (!empty($filters['email'])) {
            $query->where('user_email', 'like', '%' . $filters['email'] . '%');
        }
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (!empty($filters['course_name'])) {
            $query->where('course_name', 'like', '%' . $filters['course_name'] . '%');
        }

        $query->orderBy($sortBy, $sortDir);
        $results = $query->paginate($perPage, ['*'], 'page', $page);

        $data = collect($results->items())->map(fn ($row) => [
            'user_name' => $row->user_name,
            'user_email' => $row->user_email,
            'course_name' => $row->course_name,
            'progress' => $row->progress,
            'status' => $row->status,
            'enrolled_at' => $row->enrolled_at,
            'completed_at' => $row->completed_at,
        ])->all();

        return [
            'data' => $data,
            'current_page' => $results->currentPage(),
            'per_page' => $results->perPage(),
            'total' => $results->total(),
            'last_page' => $results->lastPage(),
        ];
    }
}
