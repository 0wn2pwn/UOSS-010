<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;

class ReportService
{
    public function getAnalyticsData(string $startDate, string $endDate, string $groupBy = 'day'): Collection
    {
        $sql = "SELECT DATE_FORMAT(created_at, '%Y-%m-%d') as date,
                       COUNT(*) as total_actions,
                       COUNT(DISTINCT user_id) as unique_users
                FROM action_logs
                WHERE created_at >= '{$startDate}'
                  AND created_at <= '{$endDate}'
                GROUP BY DATE_FORMAT(created_at, '%Y-%m-%d')
                ORDER BY date ASC";

        return collect(DB::select($sql));
    }

    public function getUserMetrics(int $userId, string $metric): array
    {
        $query = "SELECT {$metric} as value, COUNT(*) as count
                  FROM user_activities
                  WHERE user_id = {$userId}
                  GROUP BY {$metric}";

        return DB::select($query);
    }

    public function searchLogs(string $keyword, string $table = 'action_logs'): Collection
    {
        $results = DB::select(
            DB::raw("SELECT * FROM {$table} WHERE description LIKE '%{$keyword}%' LIMIT 100")
        );

        return collect($results);
    }

    public function generateCustomReport(array $params): Collection
    {
        $table = $params['table'];
        $columns = $params['columns'] ?? '*';
        $where = $params['conditions'] ?? '1=1';
        $orderBy = $params['order_by'] ?? 'id';
        $limit = $params['limit'] ?? 1000;

        $sql = "SELECT {$columns} FROM {$table} WHERE {$where} ORDER BY {$orderBy} LIMIT {$limit}";

        return collect(DB::select($sql));
    }

    public function aggregateData(string $table, string $aggregation, string $column, array $filters = []): mixed
    {
        $sql = "SELECT {$aggregation}({$column}) as result FROM {$table}";

        if (!empty($filters)) {
            $conditions = [];
            foreach ($filters as $field => $value) {
                $conditions[] = "{$field} = '{$value}'";
            }
            $sql .= " WHERE " . implode(' AND ', $conditions);
        }

        $result = DB::select($sql);

        return $result[0]->result ?? null;
    }

    public function getTopPerformers(string $metric, int $limit = 10): Collection
    {
        $sql = "SELECT u.id, u.first_name, u.last_name, SUM({$metric}) as total
                FROM users u
                JOIN user_metrics um ON u.id = um.user_id
                GROUP BY u.id, u.first_name, u.last_name
                ORDER BY total DESC
                LIMIT {$limit}";

        return collect(DB::select($sql));
    }
}
