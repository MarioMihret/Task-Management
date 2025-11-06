<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Task;
use App\Events\CommentAdded;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class CommentController extends Controller
{
    /**
     * Create a new CommentController instance.
     */
    public function __construct()
    {
        $this->middleware('auth:api');
    }
    /**
     * Display a listing of comments for a task.
     */
    public function index(Task $task, Request $request)
    {
        // Check if user can view this task's comments
        if (!Auth::user()->isAdmin()) {
            if ($task->user_id !== Auth::id() && $task->assigned_to !== Auth::id()) {
                return response()->json([
                    'success' => false,
                    'message' => 'You are not authorized to view comments for this task'
                ], 403);
            }
        }
        
        $perPage = $request->get('per_page', 15);
        $query = $task->comments()->with('user')->latest();

        // Filter by user
        if ($request->has('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        // Search in content
        if ($request->has('search')) {
            $search = $request->search;
            $query->where('content', 'like', "%{$search}%");
        }

        // Filter by date range
        if ($request->has('from_date')) {
            $query->where('created_at', '>=', $request->from_date);
        }
        if ($request->has('to_date')) {
            $query->where('created_at', '<=', $request->to_date);
        }

        // Handle pagination
        if ($request->get('all', false)) {
            return response()->json([
                'success' => true,
                'data' => $query->get()
            ]);
        }

        $comments = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $comments
        ]);
    }

    /**
     * Store a newly created comment.
     */
    public function store(Task $task, Request $request)
    {
        // Check if user can comment on this task
        if (!Auth::user()->isAdmin()) {
            if ($task->user_id !== Auth::id() && $task->assigned_to !== Auth::id()) {
                return response()->json([
                    'success' => false,
                    'message' => 'You are not authorized to comment on this task'
                ], 403);
            }
        }
        
        $validator = Validator::make($request->all(), [
            'content' => 'required|string',
            'attachments' => 'nullable|array',
            'attachments.*' => 'string|url',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $comment = $task->comments()->create([
            'user_id' => Auth::id(),
            'content' => $request->content,
            'attachments' => $request->attachments,
        ]);

        $comment->load('user');

        // Broadcast comment added event
        broadcast(new CommentAdded($comment, $task))->toOthers();

        return response()->json([
            'success' => true,
            'message' => 'Comment added successfully',
            'data' => $comment
        ], 201);
    }

    /**
     * Update the specified comment.
     */
    public function update(Request $request, Task $task, Comment $comment)
    {
        // Check if comment belongs to this task
        if ($comment->task_id !== $task->id) {
            return response()->json([
                'success' => false,
                'message' => 'Comment does not belong to this task'
            ], 404);
        }

        // Check if user can update this comment
        if ($comment->user_id !== Auth::id() && !Auth::user()->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'You are not authorized to update this comment'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'content' => 'required|string',
            'attachments' => 'nullable|array',
            'attachments.*' => 'string|url',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $comment->update([
            'content' => $request->content,
            'attachments' => $request->attachments,
        ]);

        $comment->load('user');

        return response()->json([
            'success' => true,
            'message' => 'Comment updated successfully',
            'data' => $comment
        ]);
    }

    /**
     * Remove the specified comment.
     */
    public function destroy(Task $task, Comment $comment)
    {
        // Check if comment belongs to this task
        if ($comment->task_id !== $task->id) {
            return response()->json([
                'success' => false,
                'message' => 'Comment does not belong to this task'
            ], 404);
        }

        // Check if user can delete this comment
        if ($comment->user_id !== Auth::id() && !Auth::user()->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'You are not authorized to delete this comment'
            ], 403);
        }

        $comment->delete();

        return response()->json([
            'success' => true,
            'message' => 'Comment deleted successfully'
        ]);
    }
}
