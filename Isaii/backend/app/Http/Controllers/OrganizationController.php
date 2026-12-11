<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class OrganizationController extends Controller
{
    private function ensureManagement(Request $request): void
    {
        abort_unless(in_array($request->user()->role, ['Super Admin', 'Branch Admin', 'Team Leader']), 403);
    }

    public function branches(Request $request)
    {
        abort_unless($request->user()->role === 'Super Admin', 403);

        return response()->json(Branch::withCount(['users', 'leads', 'teams'])->latest()->get());
    }

    public function storeBranch(Request $request)
    {
        abort_unless($request->user()->role === 'Super Admin', 403);
        $data = $request->validate(['name' => 'required|string|max:255', 'code' => 'required|string|max:30|unique:branches,code', 'active' => 'sometimes|boolean']);

        return response()->json(Branch::create($data), 201);
    }

    public function updateBranch(Request $request, Branch $branch)
    {
        abort_unless($request->user()->role === 'Super Admin', 403);
        $data = $request->validate(['name' => 'required|string|max:255', 'code' => 'required|string|max:30|unique:branches,code,'.$branch->id, 'active' => 'sometimes|boolean']);
        $branch->update($data);

        return response()->json($branch);
    }

    public function destroyBranch(Request $request, Branch $branch)
    {
        abort_unless($request->user()->role === 'Super Admin', 403);
        $branch->delete();

        return response()->json(['message' => 'Branch deleted']);
    }

    public function teams(Request $request)
    {
        $this->ensureManagement($request);
        $query = Team::with(['branch:id,name', 'leader:id,name'])->withCount('members');
        if ($request->user()->role === 'Branch Admin') {
            $query->where('branch_id', $request->user()->branch_id);
        }
        if ($request->user()->role === 'Team Leader') {
            $query->where('id', $request->user()->team_id);
        }

        return response()->json($query->get());
    }

    public function storeTeam(Request $request)
    {
        abort_unless(in_array($request->user()->role, ['Super Admin', 'Branch Admin']), 403);
        $data = $request->validate(['name' => 'required|string|max:255', 'branch_id' => 'required|exists:branches,id', 'leader_id' => 'nullable|exists:users,id']);
        if ($request->user()->role === 'Branch Admin') {
            $data['branch_id'] = $request->user()->branch_id;
        }

        return response()->json(Team::create($data), 201);
    }

    public function updateTeam(Request $request, Team $team)
    {
        abort_unless(in_array($request->user()->role, ['Super Admin', 'Branch Admin']), 403);
        if ($request->user()->role === 'Branch Admin') {
            abort_unless($team->branch_id === $request->user()->branch_id, 403);
        }
        $data = $request->validate(['name' => 'required|string|max:255', 'branch_id' => 'sometimes|exists:branches,id', 'leader_id' => 'nullable|exists:users,id']);
        if ($request->user()->role === 'Branch Admin') {
            $data['branch_id'] = $request->user()->branch_id;
        }
        $team->update($data);

        return response()->json($team->load(['branch:id,name', 'leader:id,name'])->loadCount('members'));
    }

    public function destroyTeam(Request $request, Team $team)
    {
        abort_unless(in_array($request->user()->role, ['Super Admin', 'Branch Admin']), 403);
        if ($request->user()->role === 'Branch Admin') {
            abort_unless($team->branch_id === $request->user()->branch_id, 403);
        }
        $team->delete();

        return response()->json(['message' => 'Team deleted']);
    }

    public function users(Request $request)
    {
        $this->ensureManagement($request);
        $query = User::with(['branch:id,name', 'team:id,name'])->select(['id', 'name', 'email', 'role', 'branch_id', 'team_id', 'active', 'created_at']);
        $user = $request->user();
        if ($user->role === 'Branch Admin') {
            $query->where('branch_id', $user->branch_id);
        }
        if ($user->role === 'Team Leader') {
            $query->where('team_id', $user->team_id);
        }

        return response()->json($query->latest()->get());
    }

    public function storeUser(Request $request)
    {
        $this->ensureManagement($request);
        $data = $request->validate([
            'name' => 'required|string|max:255', 'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8', 'role' => 'required|in:Branch Admin,Team Leader,Employee',
            'branch_id' => 'nullable|exists:branches,id', 'team_id' => 'nullable|exists:teams,id', 'active' => 'sometimes|boolean',
        ]);
        $acting = $request->user();
        if ($acting->role === 'Branch Admin') {
            $data['branch_id'] = $acting->branch_id;
            abort_if($data['role'] === 'Branch Admin', 403);
        }
        if ($acting->role === 'Team Leader') {
            abort_if($data['role'] !== 'Employee', 403);
            $data['team_id'] = $acting->team_id;
            $data['branch_id'] = $acting->branch_id;
        }
        $data['password'] = Hash::make($data['password']);

        return response()->json(User::create($data), 201);
    }

    public function updateUser(Request $request, User $member)
    {
        $this->ensureManagement($request);
        $acting = $request->user();
        if ($acting->role === 'Branch Admin') {
            abort_unless($member->branch_id === $acting->branch_id, 403);
        }
        if ($acting->role === 'Team Leader') {
            abort_unless($member->team_id === $acting->team_id, 403);
        }
        $data = $request->validate([
            'name' => 'sometimes|required|string|max:255', 'email' => 'sometimes|required|email|unique:users,email,'.$member->id,
            'role' => 'sometimes|in:Branch Admin,Team Leader,Employee', 'branch_id' => 'sometimes|nullable|exists:branches,id',
            'team_id' => 'sometimes|nullable|exists:teams,id', 'active' => 'sometimes|boolean', 'password' => 'sometimes|string|min:8',
        ]);
        if ($acting->role === 'Branch Admin') {
            $data['branch_id'] = $acting->branch_id;
            abort_if(($data['role'] ?? $member->role) === 'Branch Admin', 403);
        }
        if ($acting->role === 'Team Leader') {
            abort_if(($data['role'] ?? $member->role) !== 'Employee', 403);
            $data['team_id'] = $acting->team_id;
            $data['branch_id'] = $acting->branch_id;
        }
        if (isset($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        }
        $member->update($data);

        return response()->json($member->load(['branch:id,name', 'team:id,name']));
    }

    public function destroyUser(Request $request, User $member)
    {
        $this->ensureManagement($request);
        $acting = $request->user();
        if ($acting->role === 'Branch Admin') {
            abort_unless($member->branch_id === $acting->branch_id, 403);
        }
        if ($acting->role === 'Team Leader') {
            abort_unless($member->team_id === $acting->team_id, 403);
        }
        abort_if($member->id === $acting->id, 403, 'You cannot delete your own account.');
        $member->delete();

        return response()->json(['message' => 'User deleted']);
    }
}
