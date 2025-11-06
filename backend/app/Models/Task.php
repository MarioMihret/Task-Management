<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class Task extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'title',
        'description',
        'user_id',
        'assigned_to',
        'status',
        'priority',
        'due_date',
        'due_time',
        'tags',
        'position',
        'started_at',
        'completed_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'tags' => 'array',
        'due_date' => 'date',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    /**
     * The attributes that should be appended to the model's array form.
     *
     * @var array
     */
    protected $appends = ['is_overdue', 'days_until_due'];

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        // Automatically set user_id when creating
        static::creating(function ($task) {
            if (!$task->user_id && Auth::check()) {
                $task->user_id = Auth::id();
            }
            
            // Set position for new task
            if (!$task->position) {
                $task->position = static::where('user_id', $task->user_id)->max('position') + 1;
            }
        });

        // Update timestamps based on status changes
        static::updating(function ($task) {
            if ($task->isDirty('status')) {
                if ($task->status === 'in_progress' && !$task->started_at) {
                    $task->started_at = now();
                } elseif ($task->status === 'completed' && !$task->completed_at) {
                    $task->completed_at = now();
                }
            }
        });

        // Log activity when task is created
        static::created(function ($task) {
            ActivityLog::create([
                'user_id' => Auth::id() ?? $task->user_id,
                'task_id' => $task->id,
                'action' => 'created',
                'new_values' => $task->toArray(),
            ]);
        });

        // Log activity when task is updated
        static::updated(function ($task) {
            ActivityLog::create([
                'user_id' => Auth::id() ?? $task->user_id,
                'task_id' => $task->id,
                'action' => 'updated',
                'old_values' => $task->getOriginal(),
                'new_values' => $task->getChanges(),
            ]);
        });

        // Note: Deletion logging is handled in TaskController to avoid foreign key constraints
    }

    /**
     * Get the user that created the task.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the user assigned to the task.
     */
    public function assignedUser()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * Get the comments for the task.
     */
    public function comments()
    {
        return $this->hasMany(Comment::class);
    }

    /**
     * Get the activity logs for the task.
     */
    public function activityLogs()
    {
        return $this->hasMany(ActivityLog::class);
    }

    /**
     * Check if task is overdue.
     *
     * @return bool
     */
    public function getIsOverdueAttribute()
    {
        if (!$this->due_date || in_array($this->status, ['completed', 'cancelled'])) {
            return false;
        }

        return $this->due_date->isPast();
    }

    /**
     * Get days until due date.
     *
     * @return int|null
     */
    public function getDaysUntilDueAttribute()
    {
        if (!$this->due_date || in_array($this->status, ['completed', 'cancelled'])) {
            return null;
        }

        return now()->diffInDays($this->due_date, false);
    }

    /**
     * Scope a query to only include tasks of a given status.
     */
    public function scopeStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope a query to only include tasks of a given priority.
     */
    public function scopePriority($query, $priority)
    {
        return $query->where('priority', $priority);
    }

    /**
     * Scope a query to only include overdue tasks.
     */
    public function scopeOverdue($query)
    {
        return $query->where('due_date', '<', now())
                     ->whereNotIn('status', ['completed', 'cancelled']);
    }

    /**
     * Scope a query to only include upcoming tasks.
     */
    public function scopeUpcoming($query, $days = 7)
    {
        return $query->whereBetween('due_date', [now(), now()->addDays($days)])
                     ->whereNotIn('status', ['completed', 'cancelled']);
    }
}
