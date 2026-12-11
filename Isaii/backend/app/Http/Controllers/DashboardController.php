<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\CallLog;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function summary(Request $request)
    {
        $user = $request->user();
        $leads = Lead::query();
        $calls = CallLog::query();
        $followUps = FollowUp::query();
        if ($request->filled('from')) {
            $leads->whereDate('created_at', '>=', $request->from);
            $calls->whereDate('created_at', '>=', $request->from);
            $followUps->whereDate('created_at', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $leads->whereDate('created_at', '<=', $request->to);
            $calls->whereDate('created_at', '<=', $request->to);
            $followUps->whereDate('created_at', '<=', $request->to);
        }
        if ($user->role === 'Employee') {
            $leads->where('assigned_user_id', $user->id);
            $calls->where('user_id', $user->id);
            $followUps->where('assigned_user_id', $user->id);
        } elseif ($user->role === 'Team Leader') {
            $leads->where(function ($q) use ($user) {
                $q->where('team_id', $user->team_id)->orWhere('assigned_user_id', $user->id);
            });
            $calls->whereHas('user', fn ($q) => $q->where('team_id', $user->team_id));
            $followUps->whereHas('assignedUser', fn ($q) => $q->where('team_id', $user->team_id));
        } elseif ($user->role === 'Branch Admin') {
            $leads->where('branch_id', $user->branch_id);
            $calls->whereHas('lead', fn ($q) => $q->where('branch_id', $user->branch_id));
            $followUps->whereHas('lead', fn ($q) => $q->where('branch_id', $user->branch_id));
        }
        $total = (clone $leads)->count();
        $converted = (clone $leads)->where('status', 'Converted')->count();
        $statuses = (clone $leads)->selectRaw('status, count(*) as count')->groupBy('status')->pluck('count', 'status');
        $employeePerformance = (clone $leads)->selectRaw('COALESCE(employee, "Unassigned") as name, count(*) as leads, SUM(status = "Converted") as converted')
            ->groupBy('employee')->get();
        $sources = (clone $leads)->selectRaw('COALESCE(source, "Unknown") as name, count(*) as count')
            ->groupBy('source')->orderByDesc('count')->get();
        $recentLeads = (clone $leads)->latest()->limit(6)->get(['id', 'name', 'phone', 'source', 'status', 'employee', 'assigned_user_id', 'created_at']);
        $recentCalls = $calls->with(['lead:id,name,phone', 'user:id,name'])->latest()->limit(6)->get();
        $upcoming = (clone $followUps)->with(['lead:id,name,phone', 'assignedUser:id,name'])
            ->where('status', 'Pending')->where('scheduled_at', '>=', now())->orderBy('scheduled_at')->limit(6)->get();
        $branchPerformance = collect();
        $teamPerformance = collect();
        if ($user->role === 'Super Admin') {
            $branchPerformance = Branch::withCount('leads')->get(['id', 'name'])->map(function ($branch) {
                $branch->converted = Lead::where('branch_id', $branch->id)->where('status', 'Converted')->count();

                return $branch;
            });
            $teamPerformance = Team::withCount('members')->with('branch:id,name')->get();
        } elseif ($user->role === 'Branch Admin') {
            $branchPerformance = Branch::where('id', $user->branch_id)->withCount(['leads', 'users', 'teams'])->get();
            $teamPerformance = Team::where('branch_id', $user->branch_id)->withCount('members')->get();
        } elseif ($user->role === 'Team Leader') {
            $teamPerformance = Team::where('id', $user->team_id)->withCount('members')->get();
        }
        $scopeUsers = $user->role === 'Super Admin'
            ? User::count()
            : ($user->role === 'Branch Admin' ? User::where('branch_id', $user->branch_id)->count()
                : ($user->role === 'Team Leader' ? User::where('team_id', $user->team_id)->count() : 1));

        return response()->json([
            'total_leads' => $total,
            'new_leads' => (clone $leads)->where('status', 'New')->count(),
            'interested_leads' => (clone $leads)->where('status', 'Interested')->count(),
            'converted_leads' => $converted,
            'follow_up_leads' => (clone $leads)->where('status', 'Follow-up')->count(),
            'conversion_percentage' => $total ? round($converted / $total * 100, 1) : 0,
            'statuses' => $statuses,
            'calls' => $calls->count(),
            'upcoming_follow_ups' => (clone $followUps)->where('status', 'Pending')->where('scheduled_at', '>=', now())->count(),
            'overdue_follow_ups' => (clone $followUps)->where('status', 'Pending')->where('scheduled_at', '<', now())->count(),
            'employee_performance' => $employeePerformance,
            'sources' => $sources,
            'recent_leads' => $recentLeads,
            'recent_calls' => $recentCalls,
            'upcoming_followups' => $upcoming,
            'total_branches' => $user->role === 'Super Admin' ? Branch::count() : ($user->branch_id ? 1 : 0),
            'total_employees' => $scopeUsers,
            'branch_performance' => $branchPerformance,
            'team_performance' => $teamPerformance,
        ]);
    }
}
