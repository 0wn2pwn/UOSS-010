<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TaskController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $status = $request->query('status');
        $assignee = $request->query('assignee');

        $query = Task::query();

        if ($status) {
            $query->where('status', $status);
        }

        if ($assignee) {
            $query->where('assignee_id', $assignee);
        }

        $tasks = $query->get();

        return response()->json(['tasks' => $tasks]);
    }

    public function store(Request $request): JsonResponse
    {
        $task = Task::create($request->all());

        return response()->json([
            'message' => 'Task created',
            'task' => $task,
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        $task = Task::findOrFail($id);

        return response()->json(['task' => $task]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $task = Task::findOrFail($id);
        $task->update($request->all());

        return response()->json([
            'message' => 'Task updated',
            'task' => $task,
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $task = Task::findOrFail($id);
        $task->delete();

        return response()->json(['message' => 'Task deleted']);
    }

    public function assign(Request $request, int $id): JsonResponse
    {
        $task = Task::findOrFail($id);
        $task->assignee_id = $request->input('assignee_id');
        $task->save();

        return response()->json([
            'message' => 'Task assigned',
            'task' => $task,
        ]);
    }

    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $task = Task::findOrFail($id);
        $task->status = $request->input('status');
        $task->save();

        return response()->json([
            'message' => 'Status updated',
            'task' => $task,
        ]);
    }

    public function comments(int $taskId): JsonResponse
    {
        $task = Task::findOrFail($taskId);

        return response()->json(['comments' => $task->comments]);
    }

    public function addComment(Request $request, int $taskId): JsonResponse
    {
        $task = Task::findOrFail($taskId);

        $comment = $task->comments()->create([
            'content' => $request->input('content'),
            'user_id' => Auth::id(),
        ]);

        return response()->json([
            'message' => 'Comment added',
            'comment' => $comment,
        ]);
    }

    public function bulk(Request $request): JsonResponse
    {
        $taskData = $request->input('tasks', []);
        $created = [];

        foreach ($taskData as $data) {
            $task = new Task();
            $task->fill($data);
            $task->save();
            $created[] = $task;
        }

        return response()->json([
            'message' => 'Tasks created',
            'tasks' => $created,
        ]);
    }
}
