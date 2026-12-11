<?php

namespace App\Http\Controllers;

use App\Models\CallLog;
use App\Models\Lead;
use App\Models\LeadHistory;
use Illuminate\Http\Request;

class CallController extends Controller
{
    public function index(Request $request)
    {
        $q = CallLog::with(['lead:id,name,phone', 'user:id,name']);
        $u = $request->user();
        if ($u->role === 'Employee') {
            $q->where('user_id', $u->id);
        } elseif ($u->role === 'Team Leader') {
            $q->whereHas('user', fn ($x) => $x->where('team_id', $u->team_id));
        } elseif ($u->role === 'Branch Admin') {
            $q->whereHas('lead', fn ($x) => $x->where('branch_id', $u->branch_id));
        }

        return response()->json($q->latest()->get());
    }

    public function complete(Request $request)
    {
        $data = $request->validate([
            'lead_id' => 'required|exists:leads,id', 'duration_seconds' => 'required|integer|min:0|max:86400',
            'disposition' => 'required|in:Interested,Not Interested,Follow-up,Converted,Not Reachable',
            'notes' => 'nullable|string', 'started_at' => 'nullable|date', 'ended_at' => 'nullable|date',
        ]);
        $lead = Lead::findOrFail($data['lead_id']);
        $u = $request->user();
        $allowed = $u->role === 'Super Admin'
            || ($u->role === 'Employee' && $lead->assigned_user_id === $u->id)
            || ($u->role === 'Branch Admin' && $lead->branch_id === $u->branch_id)
            || ($u->role === 'Team Leader' && ($lead->team_id === $u->team_id || $lead->assigned_user_id === $u->id));
        abort_unless($allowed, 403, 'You are not authorized to call this lead.');
        $call = CallLog::create([...$data, 'user_id' => $u->id, 'started_at' => $data['started_at'] ?? now()->subSeconds($data['duration_seconds']), 'ended_at' => $data['ended_at'] ?? now()]);
        $lead->update(['status' => $data['disposition'], 'notes' => $data['notes'] ?? $lead->notes]);
        LeadHistory::create(['lead_id' => $lead->id, 'user_id' => $u->id, 'action' => 'call_completed', 'details' => json_encode(['disposition' => $data['disposition'], 'duration_seconds' => $data['duration_seconds'], 'notes' => $data['notes'] ?? null])]);

        return response()->json(['call' => $call->load('lead'), 'lead' => $lead->fresh()], 201);
    }
}
