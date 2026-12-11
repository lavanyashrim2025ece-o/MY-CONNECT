<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Http\Request;

class FollowUpController extends Controller
{
    private function scoped(Request $request)
    {
        $q = FollowUp::with(['lead:id,name,phone,status', 'assignedUser:id,name']);
        $u = $request->user();
        if ($u->role === 'Employee') {
            $q->where('assigned_user_id', $u->id);
        } elseif ($u->role === 'Team Leader') {
            $q->whereHas('assignedUser', fn ($x) => $x->where('team_id', $u->team_id));
        } elseif ($u->role === 'Branch Admin') {
            $q->whereHas('lead', fn ($x) => $x->where('branch_id', $u->branch_id));
        }

        return $q;
    }

    public function index(Request $request)
    {
        $q = $this->scoped($request);
        if ($request->boolean('overdue')) {
            $q->where('status', 'Pending')->where('scheduled_at', '<', now());
        }
        if ($request->boolean('upcoming')) {
            $q->where('status', 'Pending')->where('scheduled_at', '>=', now());
        }

        return response()->json($q->orderBy('scheduled_at')->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'lead_id' => 'required|exists:leads,id', 'assigned_user_id' => 'required|exists:users,id',
            'scheduled_at' => 'required|date', 'status' => 'sometimes|in:Pending,Completed,Cancelled,Overdue', 'notes' => 'nullable|string',
        ]);
        $u = $request->user();
        $lead = Lead::findOrFail($data['lead_id']);
        $assigned = User::findOrFail($data['assigned_user_id']);
        if ($u->role === 'Employee') {
            abort_unless($lead->assigned_user_id === $u->id, 403, 'You can only schedule follow-ups for your assigned leads.');
        } elseif ($u->role === 'Branch Admin') {
            abort_unless($lead->branch_id === $u->branch_id, 403, 'The lead is outside your branch.');
            abort_unless($assigned->branch_id === $u->branch_id, 403, 'The employee is outside your branch.');
        } elseif ($u->role === 'Team Leader') {
            abort_unless($lead->team_id === $u->team_id || $lead->assigned_user_id === $u->id, 403, 'The lead is outside your team.');
            abort_unless($assigned->team_id === $u->team_id, 403, 'The employee is outside your team.');
        }
        if ($u->role === 'Employee') {
            $data['assigned_user_id'] = $u->id;
        }

        $followUp = FollowUp::create($data);
        if ($followUp->assigned_user_id !== $u->id) {
            AppNotification::create([
                'user_id' => $followUp->assigned_user_id,
                'type' => 'follow_up',
                'title' => 'Follow-up scheduled',
                'message' => "A follow-up was scheduled for {$followUp->lead->name} at {$followUp->scheduled_at->format('d M Y, H:i')}.",
                'action_url' => '/follow-ups',
            ]);
        }

        return response()->json($followUp, 201);
    }

    public function update(Request $request, FollowUp $followUp)
    {
        $allowed = $request->user()->role === 'Super Admin';
        if (! $allowed) {
            $allowed = $request->user()->role === 'Branch Admin' && $followUp->lead->branch_id === $request->user()->branch_id;
        }
        if (! $allowed) {
            $allowed = $followUp->assigned_user_id === $request->user()->id;
        }
        if (! $allowed && $request->user()->role === 'Team Leader') {
            $allowed = $followUp->lead->team_id === $request->user()->team_id;
        }
        abort_unless($allowed, 403);
        $data = $request->validate(['status' => 'required|in:Pending,Completed,Cancelled,Overdue', 'scheduled_at' => 'sometimes|date', 'notes' => 'nullable|string']);
        $followUp->update($data);

        return response()->json($followUp);
    }

    public function destroy(Request $request, FollowUp $followUp)
    {
        $allowed = $request->user()->role === 'Super Admin';
        if (! $allowed) {
            $allowed = $request->user()->role === 'Branch Admin' && $followUp->lead->branch_id === $request->user()->branch_id;
        }
        if (! $allowed) {
            $allowed = $followUp->assigned_user_id === $request->user()->id;
        }
        if (! $allowed && $request->user()->role === 'Team Leader') {
            $allowed = $followUp->lead->team_id === $request->user()->team_id;
        }
        abort_unless($allowed, 403);
        $followUp->delete();

        return response()->json(['message' => 'Follow-up deleted']);
    }
}
