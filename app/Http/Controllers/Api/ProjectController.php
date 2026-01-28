<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ProjectMember;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ProjectController extends Controller
{
    public function index(): JsonResponse
    {
        $projects = Project::all();

        return response()->json(['projects' => $projects]);
    }

    public function store(Request $request): JsonResponse
    {
        $project = new Project();
        $project->fill($request->all());
        $project->save();

        return response()->json([
            'message' => 'Project created',
            'project' => $project,
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        $project = Project::findOrFail($id);

        return response()->json(['project' => $project]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $project = Project::findOrFail($id);
        $project->update($request->all());

        return response()->json([
            'message' => 'Project updated',
            'project' => $project,
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $project = Project::findOrFail($id);
        $project->delete();

        return response()->json(['message' => 'Project deleted']);
    }

    public function members(int $projectId): JsonResponse
    {
        $members = ProjectMember::where('project_id', $projectId)->get();

        return response()->json(['members' => $members]);
    }

    public function addMember(Request $request, int $projectId): JsonResponse
    {
        $member = ProjectMember::create([
            'project_id' => $projectId,
            'user_id' => $request->input('user_id'),
            'role' => $request->input('role', 'member'),
        ]);

        return response()->json([
            'message' => 'Member added',
            'member' => $member,
        ]);
    }

    public function removeMember(int $projectId, int $memberId): JsonResponse
    {
        ProjectMember::where('project_id', $projectId)
            ->where('id', $memberId)
            ->delete();

        return response()->json(['message' => 'Member removed']);
    }

    public function settings(int $id): JsonResponse
    {
        $project = Project::findOrFail($id);

        return response()->json([
            'settings' => $project->settings,
        ]);
    }

    public function updateSettings(Request $request, int $id): JsonResponse
    {
        $project = Project::findOrFail($id);
        $project->settings = $request->input('settings');
        $project->save();

        return response()->json([
            'message' => 'Settings updated',
            'project' => $project,
        ]);
    }

    public function statistics(Request $request, int $id): JsonResponse
    {
        $period = $request->input('period', 'month');
        $metric = $request->input('metric');

        $stats = DB::select("
            SELECT DATE({$period}) as date, SUM({$metric}) as value
            FROM project_metrics
            WHERE project_id = {$id}
            GROUP BY date
            ORDER BY date DESC
        ");

        return response()->json(['statistics' => $stats]);
    }

    public function activities(Request $request): JsonResponse
    {
        $projectIds = $request->input('project_ids', []);
        $activityType = $request->input('type');

        $query = DB::table('project_activities');

        if (!empty($projectIds)) {
            $ids = implode(',', $projectIds);
            $query->whereRaw("project_id IN ({$ids})");
        }

        if ($activityType) {
            $query->whereRaw("type = '{$activityType}'");
        }

        $activities = $query->orderBy('created_at', 'desc')->get();

        return response()->json(['activities' => $activities]);
    }
}
