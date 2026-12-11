<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Lead;
use App\Models\LeadHistory;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class LeadController extends Controller
{
    private function scopedLeads(Request $request): Builder
    {
        $query = Lead::query()->with(['assignedUser:id,name', 'branch:id,name', 'team:id,name']);
        $user = $request->user();
        if ($user->role === 'Employee') {
            $query->where('assigned_user_id', $user->id);
        } elseif ($user->role === 'Team Leader') {
            $query->where(function ($q) use ($user) {
                $q->where('team_id', $user->team_id)->orWhere('assigned_user_id', $user->id);
            });
        } elseif ($user->role === 'Branch Admin') {
            $query->where('branch_id', $user->branch_id);
        }

        return $query;
    }

    private function authorizeLead(Request $request, Lead $lead): void
    {
        $user = $request->user();
        $allowed = $user->role === 'Super Admin'
            || ($user->role === 'Branch Admin' && $lead->branch_id === $user->branch_id)
            || ($user->role === 'Team Leader' && ($lead->team_id === $user->team_id || $lead->assigned_user_id === $user->id))
            || ($user->role === 'Employee' && $lead->assigned_user_id === $user->id);
        abort_unless($allowed, 403, 'You are not authorized to access this lead.');
    }

    public function index(Request $request)
    {
        $query = $this->scopedLeads($request);
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%");
            });
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('source')) {
            $query->where('source', $request->source);
        }
        if ($request->filled('assigned_user_id')) {
            $query->where('assigned_user_id', $request->assigned_user_id);
        }
        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', $request->to);
        }

        return response()->json($query->latest()->get());
    }

    public function show(Request $request, Lead $lead)
    {
        $this->authorizeLead($request, $lead);

        return response()->json($lead->load([
            'assignedUser:id,name,email',
            'branch:id,name',
            'team:id,name',
            'followUps' => fn ($query) => $query->latest(),
            'callLogs' => fn ($query) => $query->latest(),
            'histories' => fn ($query) => $query->latest(),
        ]));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'source' => 'nullable|string',
            'employee' => 'nullable|string',
            'status' => 'nullable|in:New,Interested,Not Interested,Follow-up,Converted,Not Reachable',
            'notes' => 'nullable|string',
            'assigned_user_id' => 'nullable|exists:users,id',
            'branch_id' => 'nullable|exists:branches,id',
            'team_id' => 'nullable|exists:teams,id',
        ]);
        $user = $request->user();
        $validated['status'] ??= 'New';
        if ($user->role === 'Employee') {
            $validated['assigned_user_id'] = $user->id;
            $validated['branch_id'] = $user->branch_id;
            $validated['team_id'] = $user->team_id;
        } elseif ($user->role === 'Team Leader') {
            $validated['branch_id'] = $user->branch_id;
            $validated['team_id'] = $user->team_id;
        } elseif ($user->role === 'Branch Admin') {
            $validated['branch_id'] = $user->branch_id;
        } else {
            $validated['branch_id'] ??= $user->branch_id;
            $validated['team_id'] ??= $user->team_id;
        }
        if ($validated['assigned_user_id'] ?? null) {
            $assigned = User::find($validated['assigned_user_id']);
            if ($user->role === 'Branch Admin' && $assigned?->branch_id !== $user->branch_id) {
                abort(403, 'The employee must belong to your branch.');
            }
            if ($user->role === 'Team Leader' && $assigned?->team_id !== $user->team_id) {
                abort(403, 'The employee must belong to your team.');
            }
            $validated['employee'] = $assigned?->name;
        }
        $lead = Lead::create($validated);
        LeadHistory::create(['lead_id' => $lead->id, 'user_id' => $user->id, 'action' => 'created', 'details' => 'Lead created']);
        if (! empty($lead->assigned_user_id) && $lead->assigned_user_id !== $user->id) {
            AppNotification::create([
                'user_id' => $lead->assigned_user_id,
                'type' => 'lead_assigned',
                'title' => 'New lead assigned',
                'message' => "{$lead->name} has been assigned to you.",
                'action_url' => '/leads',
            ]);
        }
        $lead->load(['assignedUser:id,name', 'branch:id,name', 'team:id,name']);

        return response()->json($lead, 201);
    }

    public function update(Request $request, $id)
    {
        $lead = Lead::findOrFail($id);
        $this->authorizeLead($request, $lead);
        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'phone' => 'sometimes|required|string|max:20',
            'source' => 'sometimes|nullable|string',
            'status' => 'sometimes|in:New,Interested,Not Interested,Follow-up,Converted,Not Reachable',
            'notes' => 'sometimes|nullable|string',
            'assigned_user_id' => 'sometimes|nullable|exists:users,id',
            'branch_id' => 'sometimes|nullable|exists:branches,id',
            'team_id' => 'sometimes|nullable|exists:teams,id',
        ]);
        $actingUser = $request->user();
        if ($actingUser->role === 'Employee') {
            unset($validated['branch_id'], $validated['team_id'], $validated['assigned_user_id']);
        } elseif ($actingUser->role === 'Team Leader') {
            unset($validated['branch_id']);
            if (array_key_exists('team_id', $validated)) {
                abort_unless($validated['team_id'] === null || (int) $validated['team_id'] === (int) $actingUser->team_id, 403, 'The team is outside your scope.');
            }
        } elseif ($actingUser->role === 'Branch Admin') {
            if (array_key_exists('branch_id', $validated)) {
                abort_unless($validated['branch_id'] === null || (int) $validated['branch_id'] === (int) $actingUser->branch_id, 403, 'The branch is outside your scope.');
            }
        }
        if (array_key_exists('assigned_user_id', $validated)) {
            $assigned = $validated['assigned_user_id'] ? User::find($validated['assigned_user_id']) : null;
            if ($request->user()->role === 'Branch Admin' && $assigned?->branch_id !== $request->user()->branch_id) {
                abort(403, 'The employee must belong to your branch.');
            }
            if ($request->user()->role === 'Team Leader' && $assigned?->team_id !== $request->user()->team_id) {
                abort(403, 'The employee must belong to your team.');
            }
            $validated['employee'] = $validated['assigned_user_id']
                ? $assigned?->name
                : null;
        }
        $lead->update($validated);
        if (array_key_exists('assigned_user_id', $validated) && $validated['assigned_user_id'] && $validated['assigned_user_id'] !== $request->user()->id) {
            AppNotification::create([
                'user_id' => $validated['assigned_user_id'],
                'type' => 'lead_assigned',
                'title' => 'Lead reassigned',
                'message' => "{$lead->name} has been assigned to you.",
                'action_url' => '/leads',
            ]);
        }
        LeadHistory::create(['lead_id' => $lead->id, 'user_id' => $request->user()->id, 'action' => 'updated', 'details' => json_encode($validated)]);
        $lead->load(['assignedUser:id,name', 'branch:id,name', 'team:id,name']);

        return response()->json($lead);
    }

    public function destroy(Request $request, $id)
    {
        $lead = Lead::findOrFail($id);
        $this->authorizeLead($request, $lead);
        $lead->delete();

        return response()->json(['message' => 'Lead deleted successfully']);
    }

    public function import(Request $request)
    {
        $request->validate(['file' => 'required|file|mimes:csv,txt,xlsx|max:10240']);
        abort_unless(in_array($request->user()->role, ['Super Admin', 'Branch Admin', 'Team Leader']), 403);
        $path = $request->file('file')->getRealPath();
        $handle = fopen($path, 'r');
        if (! $handle) {
            return response()->json(['message' => 'Could not read CSV file'], 422);
        }
        $headers = array_map(fn ($v) => strtolower(trim((string) $v)), fgetcsv($handle) ?: []);
        $allowed = ['New', 'Interested', 'Not Interested', 'Follow-up', 'Converted', 'Not Reachable'];
        $created = 0;
        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) === 1 && trim((string) $row[0]) === '') {
                continue;
            }
            $data = array_combine($headers, array_pad($row, count($headers), null));
            $name = trim((string) ($data['name'] ?? $data['customer'] ?? ''));
            $phone = trim((string) ($data['phone'] ?? $data['mobile'] ?? $data['phone number'] ?? ''));
            if ($name === '' || $phone === '') {
                continue;
            }
            $status = trim((string) ($data['status'] ?? 'New'));
            if (! in_array($status, $allowed, true)) {
                $status = 'New';
            }
            Lead::create([
                'name' => $name, 'phone' => $phone, 'source' => trim((string) ($data['source'] ?? 'CSV Import')),
                'status' => $status, 'notes' => trim((string) ($data['notes'] ?? '')),
                'branch_id' => $request->user()->branch_id, 'team_id' => $request->user()->team_id,
            ]);
            $created++;
        }
        fclose($handle);

        return response()->json(['created' => $created, 'message' => "Imported {$created} leads"]);
    }
}
