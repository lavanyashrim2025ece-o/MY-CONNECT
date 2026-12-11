<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lead extends Model
{
    protected $fillable = [
        'name',
        'phone',
        'source',
        'employee',
        'status',
        'notes',
        'branch_id',
        'team_id',
        'assigned_user_id',
    ];

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function team()
    {
        return $this->belongsTo(Team::class);
    }

    public function assignedUser()
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function followUps()
    {
        return $this->hasMany(FollowUp::class);
    }

    public function callLogs()
    {
        return $this->hasMany(CallLog::class);
    }

    public function histories()
    {
        return $this->hasMany(LeadHistory::class);
    }
}
