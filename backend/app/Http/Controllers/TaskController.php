<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use App\Events\TaskUpdated;

class TaskController extends Controller
{
    /**
     * Create a new TaskController instance.
     */
    public function __construct()
    {
        $this->middleware('auth:api');
    }

    /**
     * Display a listing of tasks.
     */
    public function index(Request $request)
    {
        $query = Task::with(['user', 'assignedUser', 'comments' => function ($q) {
            $q->latest()->limit(1);
        }]);

        // Non-admin users can only see their own tasks or tasks assigned to them
        if (!Auth::user()->isAdmin()) {
            $query->where(function ($q) {
                $q->where('user_id', Auth::id())
                  ->orWhere('assigned_to', Auth::id());
            });
        }

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Filter by priority
        if ($request->has('priority')) {
            $query->where('priority', $request->priority);
        }

        // Filter by assigned user
        if ($request->has('assigned_to')) {
            if ($request->assigned_to === 'me') {
                $query->where('assigned_to', Auth::id());
            } else {
                $query->where('assigned_to', $request->assigned_to);
            }
        }

        // Filter by creator
        if ($request->has('created_by')) {
            if ($request->created_by === 'me') {
                $query->where('user_id', Auth::id());
            } else {
                $query->where('user_id', $request->created_by);
            }
        }

        // Filter by due date
        if ($request->has('due_date_from')) {
            $query->where('due_date', '>=', $request->due_date_from);
        }
        if ($request->has('due_date_to')) {
            $query->where('due_date', '<=', $request->due_date_to);
        }

        // Filter overdue tasks
        if ($request->has('overdue') && $request->overdue) {
            $query->overdue();
        }

        // Search in title and description
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Sort by
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        
        if ($sortBy === 'position') {
            $query->orderBy('position', 'asc');
        } else {
            $query->orderBy($sortBy, $sortOrder);
        }

        // Paginate or get all
        $perPage = $request->get('per_page', 15);
        if ($request->has('all')) {
            $tasks = $query->get();
            return response()->json([
                'success' => true,
                'data' => $tasks
            ]);
        }

        $tasks = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $tasks
        ]);
    }

    /**
     * Store a newly created task.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'assigned_to' => 'nullable|exists:users,id',
            'status' => 'nullable|in:todo,in_progress,review,completed,cancelled',
            'priority' => 'nullable|in:low,medium,high,urgent',
            'due_date' => 'nullable|date',
            'due_time' => 'nullable|date_format:H:i',
            'tags' => 'nullable|array',
            'tags.*' => 'string|max:50',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $task = Task::create([
            'title' => $request->title,
            'description' => $request->description,
            'user_id' => Auth::id(),
            'assigned_to' => $request->assigned_to,
            'status' => $request->status ?? 'todo',
            'priority' => $request->priority ?? 'medium',
            'due_date' => $request->due_date,
            'due_time' => $request->due_time,
            'tags' => $request->tags,
        ]);

        $task->load(['user', 'assignedUser']);

        // Broadcast task created event
        broadcast(new TaskUpdated($task, 'created'))->toOthers();

        return response()->json([
            'success' => true,
            'message' => 'Task created successfully',
            'data' => $task
        ], 201);
    }

    /**
     * Display the specified task.
     */
    public function show($id)
    {
        $task = Task::find($id);
        
        if (!$task) {
            return response()->json([
                'success' => false,
                'message' => 'Task not found'
            ], 404);
        }
        
        // Check if user can view this task
        if (!Auth::user()->isAdmin()) {
            if ($task->user_id !== Auth::id() && $task->assigned_to !== Auth::id()) {
                return response()->json([
                    'success' => false,
                    'message' => 'You are not authorized to view this task'
                ], 403);
            }
        }
        
        $task->load([
            'user',
            'assignedUser',
            'comments.user',
            'activityLogs' => function ($query) {
                $query->latest()->limit(10);
            }
        ]);

        return response()->json([
            'success' => true,
            'data' => $task
        ]);
    }

    /**
     * Update the specified task.
     */
    public function update(Request $request, $id)
    {
        $task = Task::find($id);
        
        if (!$task) {
            return response()->json([
                'success' => false,
                'message' => 'Task not found'
            ], 404);
        }
        
        $validator = Validator::make($request->all(), [
            'title' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'assigned_to' => 'nullable|exists:users,id',
            'status' => 'sometimes|in:todo,in_progress,review,completed,cancelled',
            'priority' => 'sometimes|in:low,medium,high,urgent',
            'due_date' => 'nullable|date',
            'due_time' => 'nullable|date_format:H:i',
            'tags' => 'nullable|array',
            'tags.*' => 'string|max:50',
            'position' => 'sometimes|integer|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        // Check if user can update this task
        if ($task->user_id !== Auth::id() && $task->assigned_to !== Auth::id() && !Auth::user()->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'You are not authorized to update this task'
            ], 403);
        }

        $task->update($request->only([
            'title',
            'description',
            'assigned_to',
            'status',
            'priority',
            'due_date',
            'due_time',
            'tags',
            'position'
        ]));

        $task->load(['user', 'assignedUser']);

        // Broadcast task updated event
        broadcast(new TaskUpdated($task, 'updated'))->toOthers();

        return response()->json([
            'success' => true,
            'message' => 'Task updated successfully',
            'data' => $task
        ]);
    }

    /**
     * Remove the specified task.
     */
    public function destroy($id)
    {
        try {
            $task = Task::find($id);
            
            if (!$task) {
                return response()->json([
                    'success' => false,
                    'message' => 'Task not found'
                ], 404);
            }
            
            // Check if user can delete this task
            if ($task->user_id !== Auth::id() && !Auth::user()->isAdmin()) {
                return response()->json([
                    'success' => false,
                    'message' => 'You are not authorized to delete this task'
                ], 403);
            }

            $taskId = $task->id;
            
            // Log deletion activity before deleting the task
            ActivityLog::create([
                'user_id' => Auth::id(),
                'task_id' => $task->id,
                'action' => 'deleted',
                'old_values' => $task->toArray(),
            ]);
            
            // Delete related records first to avoid foreign key constraints
            $task->comments()->delete();
            $task->activityLogs()->delete();
            
            // Now delete the task
            $task->delete();

            // Broadcast task deleted event
            broadcast(new TaskUpdated(['id' => $taskId], 'deleted'))->toOthers();

            return response()->json([
                'success' => true,
                'message' => 'Task deleted successfully'
            ]);
        } catch (\Exception $e) {
            \Log::error('Task deletion failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete task',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update multiple tasks positions (for drag and drop).
     */
    public function updatePositions(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'tasks' => 'required|array',
            'tasks.*.id' => 'required|exists:tasks,id',
            'tasks.*.position' => 'required|integer|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        DB::transaction(function () use ($request) {
            foreach ($request->tasks as $taskData) {
                Task::where('id', $taskData['id'])
                    ->update(['position' => $taskData['position']]);
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Task positions updated successfully'
        ]);
    }

    /**
     * Get task statistics.
     */
    public function statistics()
    {
        $userId = Auth::id();
        $isAdmin = Auth::user()->isAdmin();
        
        // Build base query
        $baseQuery = Task::query();
        
        // Non-admin users only see their own tasks or tasks assigned to them
        if (!$isAdmin) {
            $baseQuery->where(function ($q) use ($userId) {
                $q->where('user_id', $userId)
                  ->orWhere('assigned_to', $userId);
            });
        }
        
        $stats = [
            'total' => (clone $baseQuery)->count(),
            'by_status' => (clone $baseQuery)
                ->select('status', DB::raw('count(*) as count'))
                ->groupBy('status')
                ->pluck('count', 'status'),
            'by_priority' => (clone $baseQuery)
                ->select('priority', DB::raw('count(*) as count'))
                ->groupBy('priority')
                ->pluck('count', 'priority'),
            'overdue' => (clone $baseQuery)->overdue()->count(),
            'upcoming_week' => (clone $baseQuery)->upcoming(7)->count(),
            'assigned_to_me' => Task::where('assigned_to', $userId)
                ->whereNotIn('status', ['completed', 'cancelled'])
                ->count(),
            'created_by_me' => Task::where('user_id', $userId)->count(),
            'completed_this_week' => (clone $baseQuery)
                ->where('status', 'completed')
                ->where('completed_at', '>=', now()->startOfWeek())
                ->count(),
            'completed_this_month' => (clone $baseQuery)
                ->where('status', 'completed')
                ->where('completed_at', '>=', now()->startOfMonth())
                ->count(),
        ];

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }
}
