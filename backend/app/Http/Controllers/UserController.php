<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class UserController extends Controller
{
    /**
     * Create a new UserController instance.
     */
    public function __construct()
    {
        $this->middleware('auth:api');
    }

    /**
     * Display a listing of users.
     * Admin only - regular users get limited data
     */
    public function index(Request $request)
    {
        // For non-admin users, only return basic user info for assignments
        if (!Auth::user()->isAdmin()) {
            // Return limited user list for task assignment dropdowns
            $users = User::select('id', 'name', 'email', 'avatar')
                ->where('is_active', true)
                ->orderBy('name')
                ->get();
                
            return response()->json([
                'success' => true,
                'data' => $users
            ]);
        }
        
        // Admin gets full user list with all details
        $query = User::withCount('tasks');

        // Search by name or email
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Filter by role
        if ($request->has('role')) {
            $query->where('role', $request->role);
        }

        // Filter by active status
        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        // Sort
        $sortBy = $request->get('sort_by', 'name');
        $sortOrder = $request->get('sort_order', 'asc');
        $query->orderBy($sortBy, $sortOrder);

        // Paginate or get all
        $perPage = $request->get('per_page', 15);
        if ($request->has('all')) {
            $users = $query->get();
            return response()->json([
                'success' => true,
                'data' => $users
            ]);
        }

        $users = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $users
        ]);
    }

    /**
     * Store a newly created user.
     * Admin only
     */
    public function store(Request $request)
    {
        // Only admin can create users
        if (!Auth::user()->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Only administrators can create users'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:6',
            'role' => 'sometimes|in:admin,user',
            'is_active' => 'sometimes|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->role ?? 'user',
            'is_active' => $request->is_active ?? true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'User created successfully',
            'data' => $user
        ]);
    }

    /**
     * Display the specified user.
     */
    public function show(User $user)
    {
        $user->load([
            'tasks' => function ($query) {
                $query->latest()->limit(10);
            },
            'assignedTasks' => function ($query) {
                $query->whereNotIn('status', ['completed', 'cancelled'])
                      ->latest()
                      ->limit(10);
            }
        ]);

        $user->stats = [
            'total_tasks' => $user->tasks()->count(),
            'assigned_tasks' => $user->assignedTasks()->count(),
            'completed_tasks' => $user->tasks()->where('status', 'completed')->count(),
            'pending_tasks' => $user->assignedTasks()
                ->whereNotIn('status', ['completed', 'cancelled'])
                ->count(),
        ];

        return response()->json([
            'success' => true,
            'data' => $user
        ]);
    }

    /**
     * Update the specified user.
     */
    public function update(Request $request, User $user)
    {
        // Check if user can update
        if (Auth::id() !== $user->id && !Auth::user()->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'You are not authorized to update this user'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|string|email|max:255|unique:users,email,' . $user->id,
            'role' => 'sometimes|in:admin,user',
            'is_active' => 'sometimes|boolean',
            'avatar' => 'sometimes|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        // Only admin can change role and active status
        if (!Auth::user()->isAdmin()) {
            unset($request['role'], $request['is_active']);
        }

        $user->update($request->only([
            'name',
            'email',
            'role',
            'is_active',
            'avatar'
        ]));

        return response()->json([
            'success' => true,
            'message' => 'User updated successfully',
            'data' => $user
        ]);
    }

    /**
     * Remove the specified user.
     */
    public function destroy(User $user)
    {
        // Only admin can delete users
        if (!Auth::user()->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'You are not authorized to delete users'
            ], 403);
        }

        // Prevent self-deletion
        if ($user->id === Auth::id()) {
            return response()->json([
                'success' => false,
                'message' => 'You cannot delete your own account'
            ], 400);
        }

        $user->delete();

        return response()->json([
            'success' => true,
            'message' => 'User deleted successfully'
        ]);
    }
}
