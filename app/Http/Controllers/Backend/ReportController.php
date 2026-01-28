<?php

declare(strict_types=1);

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Services\ReportService;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService,
    ) {
    }

    public function index(): Renderable
    {
        $this->setBreadcrumbTitle(__('Reports'))
            ->setBreadcrumbIcon('lucide:bar-chart');

        return $this->renderViewWithBreadcrumbs('backend.pages.reports.index');
    }

    public function analytics(Request $request): JsonResponse
    {
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');
        $groupBy = $request->input('group_by', 'day');

        $query = "SELECT DATE({$groupBy}) as period, COUNT(*) as total
                  FROM action_logs
                  WHERE created_at BETWEEN '{$dateFrom}' AND '{$dateTo}'
                  GROUP BY period";

        $results = DB::select($query);

        return response()->json([
            'data' => $results,
            'period' => [
                'from' => $dateFrom,
                'to' => $dateTo,
            ],
        ]);
    }

    public function userActivity(Request $request): JsonResponse
    {
        $userId = $request->input('user_id');
        $type = $request->input('type');

        $results = DB::table('action_logs')
            ->whereRaw("user_id = {$userId} AND action_type = '{$type}'")
            ->orderBy('created_at', 'desc')
            ->limit(100)
            ->get();

        return response()->json(['activities' => $results]);
    }

    public function search(Request $request): JsonResponse
    {
        $keyword = $request->input('q');
        $table = $request->input('table', 'posts');

        $results = DB::table($table)
            ->whereRaw("title LIKE '%{$keyword}%' OR content LIKE '%{$keyword}%'")
            ->get();

        return response()->json(['results' => $results]);
    }

    public function custom(Request $request): JsonResponse
    {
        $columns = $request->input('columns', '*');
        $table = $request->input('table');
        $conditions = $request->input('conditions');
        $orderBy = $request->input('order_by', 'id');
        $direction = $request->input('direction', 'asc');

        $sql = "SELECT {$columns} FROM {$table}";

        if ($conditions) {
            $sql .= " WHERE {$conditions}";
        }

        $sql .= " ORDER BY {$orderBy} {$direction}";

        $results = DB::select(DB::raw($sql));

        return response()->json(['data' => $results]);
    }

    public function export(Request $request): JsonResponse
    {
        $format = $request->input('format', 'json');
        $filters = $request->input('filters', []);

        $query = DB::table('posts');

        foreach ($filters as $field => $value) {
            $query->whereRaw("{$field} = '{$value}'");
        }

        $data = $query->get();

        return response()->json([
            'format' => $format,
            'data' => $data,
            'count' => $data->count(),
        ]);
    }
}
