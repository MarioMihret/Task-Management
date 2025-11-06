<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'task_id',
        'action',
        'old_values',
        'new_values',
        'ip_address',
        'user_agent',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
    ];

    /**
     * The relationships that should always be loaded.
     *
     * @var array
     */
    protected $with = ['user'];

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        // Set IP address and user agent
        static::creating(function ($log) {
            if (!$log->ip_address) {
                $log->ip_address = request()->ip();
            }
            if (!$log->user_agent) {
                $log->user_agent = request()->userAgent();
            }
        });
    }

    /**
     * Get the user that owns the activity log.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the task that owns the activity log.
     */
    public function task()
    {
        return $this->belongsTo(Task::class);
    }

    /**
     * Get a human-readable description of the activity.
     */
    public function getDescriptionAttribute()
    {
        $descriptions = [
            'created' => 'created the task',
            'updated' => 'updated the task',
            'deleted' => 'deleted the task',
            'status_changed' => 'changed the status',
            'assigned' => 'assigned the task',
            'commented' => 'added a comment',
        ];

        $description = $descriptions[$this->action] ?? $this->action;

        if ($this->action === 'status_changed' && $this->new_values) {
            $description .= " to {$this->new_values['status']}";
        } elseif ($this->action === 'assigned' && $this->new_values) {
            $assignedUser = User::find($this->new_values['assigned_to']);
            if ($assignedUser) {
                $description .= " to {$assignedUser->name}";
            }
        }

        return $description;
    }
}
