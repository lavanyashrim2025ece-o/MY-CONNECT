<?php

namespace Database\Seeders;

use App\Models\AppNotification;
use App\Models\Branch;
use App\Models\CallLog;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $headOffice = Branch::firstOrCreate(['code' => 'HQ'], ['name' => 'Head Office', 'active' => true]);
        $central = Branch::firstOrCreate(['code' => 'CEN'], ['name' => 'Central Branch', 'active' => true]);
        $north = Branch::firstOrCreate(['code' => 'NTH'], ['name' => 'North Branch', 'active' => true]);

        $team = Team::firstOrCreate(['name' => 'Sales Alpha', 'branch_id' => $central->id], ['leader_id' => null]);
        $northTeam = Team::firstOrCreate(['name' => 'North Star', 'branch_id' => $north->id], ['leader_id' => null]);
        $enterpriseTeam = Team::firstOrCreate(['name' => 'Enterprise Prospects', 'branch_id' => $headOffice->id], ['leader_id' => null]);

        $super = User::firstOrCreate(['email' => 'super@myconnect.local'], [
            'name' => 'Super Admin', 'password' => Hash::make('demo1234'), 'role' => 'Super Admin', 'branch_id' => $headOffice->id, 'active' => true,
        ]);
        $branchAdmin = User::firstOrCreate(['email' => 'branch@myconnect.local'], [
            'name' => 'Branch Admin', 'password' => Hash::make('demo1234'), 'role' => 'Branch Admin', 'branch_id' => $central->id, 'team_id' => null, 'active' => true,
        ]);
        $leader = User::firstOrCreate(['email' => 'leader@myconnect.local'], [
            'name' => 'Team Leader', 'password' => Hash::make('demo1234'), 'role' => 'Team Leader', 'branch_id' => $central->id, 'team_id' => $team->id, 'active' => true,
        ]);
        $employee = User::firstOrCreate(['email' => 'employee@myconnect.local'], [
            'name' => 'Rahul Kumar', 'password' => Hash::make('demo1234'), 'role' => 'Employee', 'branch_id' => $central->id, 'team_id' => $team->id, 'active' => true,
        ]);
        $employeeTwo = User::firstOrCreate(['email' => 'priya@myconnect.local'], [
            'name' => 'Priya Sharma', 'password' => Hash::make('demo1234'), 'role' => 'Employee', 'branch_id' => $central->id, 'team_id' => $team->id, 'active' => true,
        ]);
        $northLeader = User::firstOrCreate(['email' => 'northleader@myconnect.local'], [
            'name' => 'Arjun Mehta', 'password' => Hash::make('demo1234'), 'role' => 'Team Leader', 'branch_id' => $north->id, 'team_id' => $northTeam->id, 'active' => true,
        ]);
        $northEmployee = User::firstOrCreate(['email' => 'northemployee@myconnect.local'], [
            'name' => 'Neha Singh', 'password' => Hash::make('demo1234'), 'role' => 'Employee', 'branch_id' => $north->id, 'team_id' => $northTeam->id, 'active' => true,
        ]);
        $enterpriseLeader = User::firstOrCreate(['email' => 'enterprise@myconnect.local'], [
            'name' => 'Vikram Rao', 'password' => Hash::make('demo1234'), 'role' => 'Team Leader', 'branch_id' => $headOffice->id, 'team_id' => $enterpriseTeam->id, 'active' => true,
        ]);

        $team->update(['leader_id' => $leader->id]);
        $northTeam->update(['leader_id' => $northLeader->id]);
        $enterpriseTeam->update(['leader_id' => $enterpriseLeader->id]);

        Lead::query()->delete();
        CallLog::query()->delete();
        FollowUp::query()->delete();
        AppNotification::query()->delete();

        $leadData = [
            ['Aarav Patel', '9876543210', 'Website', 'Rahul Kumar', 'Interested', $central, $team, $employee],
            ['Diya Kapoor', '9876501234', 'Referral', 'Priya Sharma', 'Converted', $central, $team, $employeeTwo],
            ['Kabir Shah', '9811122233', 'Instagram', 'Rahul Kumar', 'Follow-up', $central, $team, $employee],
            ['Saanvi Reddy', '9898989898', 'Facebook', 'Priya Sharma', 'New', $central, $team, $employeeTwo],
            ['Vivaan Joshi', '9765432109', 'Google Ads', 'Rahul Kumar', 'Not Reachable', $central, $team, $employee],
            ['Ananya Iyer', '9887766554', 'Website', 'Priya Sharma', 'Converted', $central, $team, $employeeTwo],
            ['Aditya Verma', '9797979797', 'Cold Call', 'Rahul Kumar', 'Not Interested', $central, $team, $employee],
            ['Ishita Gupta', '9823456789', 'Referral', 'Priya Sharma', 'Interested', $central, $team, $employeeTwo],
            ['Reyansh Malhotra', '9912345678', 'LinkedIn', 'Neha Singh', 'New', $north, $northTeam, $northEmployee],
            ['Meera Nair', '9923456781', 'Website', 'Neha Singh', 'Follow-up', $north, $northTeam, $northEmployee],
            ['Arnav Bhat', '9934567892', 'Google Ads', 'Neha Singh', 'Converted', $north, $northTeam, $northEmployee],
            ['Tara Desai', '9945678913', 'Instagram', 'Neha Singh', 'Interested', $north, $northTeam, $northEmployee],
            ['Dev Arora', '9956789124', 'Referral', 'Vikram Rao', 'Interested', $headOffice, $enterpriseTeam, $enterpriseLeader],
            ['Riya Menon', '9967891235', 'LinkedIn', 'Vikram Rao', 'Converted', $headOffice, $enterpriseTeam, $enterpriseLeader],
            ['Samarth Jain', '9978912346', 'Website', 'Vikram Rao', 'Follow-up', $headOffice, $enterpriseTeam, $enterpriseLeader],
            ['Kavya Rao', '9989123457', 'Facebook', 'Vikram Rao', 'New', $headOffice, $enterpriseTeam, $enterpriseLeader],
            ['Om Khanna', '9991234568', 'Google Ads', 'Rahul Kumar', 'Interested', $central, $team, $employee],
            ['Nisha Sethi', '9801234567', 'Referral', 'Priya Sharma', 'Converted', $central, $team, $employeeTwo],
            ['Ayaan Khan', '9812345671', 'Website', 'Neha Singh', 'Not Reachable', $north, $northTeam, $northEmployee],
            ['Myra Bose', '9823456712', 'Cold Call', 'Vikram Rao', 'Interested', $headOffice, $enterpriseTeam, $enterpriseLeader],
            ['Krishna Das', '9834567123', 'Instagram', 'Rahul Kumar', 'New', $central, $team, $employee],
            ['Zara Ali', '9845671234', 'LinkedIn', 'Priya Sharma', 'Follow-up', $central, $team, $employeeTwo],
        ];

        $createdLeads = [];
        foreach ($leadData as $index => [$name, $phone, $source, $employeeName, $status, $branch, $teamName, $assignedUser]) {
            $createdLeads[] = Lead::create([
                'name' => $name,
                'phone' => $phone,
                'source' => $source,
                'employee' => $employeeName,
                'status' => $status,
                'notes' => 'Demo lead. Initial enquiry received via '.$source.'.',
                'branch_id' => $branch->id,
                'team_id' => $teamName->id,
                'assigned_user_id' => $assignedUser->id,
                'created_at' => now()->subDays(($index % 12) + 1),
                'updated_at' => now()->subHours($index % 18),
            ]);
        }

        $dispositions = ['Interested', 'Not Interested', 'Follow-up', 'Converted', 'Not Reachable'];
        foreach ($createdLeads as $index => $lead) {
            $started = now()->subDays($index % 14)->subMinutes(20);
            $duration = [45, 90, 135, 210, 300, 420][$index % 6];
            CallLog::create([
                'lead_id' => $lead->id,
                'user_id' => $lead->assigned_user_id,
                'duration_seconds' => $duration,
                'disposition' => $dispositions[$index % count($dispositions)],
                'notes' => 'Demo call completed with the customer.',
                'started_at' => $started,
                'ended_at' => $started->copy()->addSeconds($duration),
            ]);
        }

        foreach ($createdLeads as $index => $lead) {
            if (in_array($lead->status, ['Interested', 'Follow-up', 'New'], true)) {
                FollowUp::create([
                    'lead_id' => $lead->id,
                    'assigned_user_id' => $lead->assigned_user_id,
                    'scheduled_at' => now()->addDays(($index % 7) + 1)->setTime(10 + ($index % 6), 30),
                    'status' => 'Pending',
                    'notes' => 'Follow up regarding the latest enquiry.',
                ]);
            }
            if ($index % 5 === 0) {
                FollowUp::create([
                    'lead_id' => $lead->id,
                    'assigned_user_id' => $lead->assigned_user_id,
                    'scheduled_at' => now()->subDays(($index % 4) + 1)->setTime(15, 0),
                    'status' => 'Pending',
                    'notes' => 'Overdue follow-up requiring immediate attention.',
                ]);
            }
        }

        foreach ([$super, $branchAdmin, $leader, $employee, $northLeader, $northEmployee, $enterpriseLeader] as $index => $user) {
            AppNotification::create([
                'user_id' => $user->id,
                'type' => $index % 3 === 0 ? 'success' : 'info',
                'title' => ['Daily target updated', 'New lead assigned', 'Call completed', 'Follow-up reminder'][$index % 4],
                'message' => ['Your lead and call workspace is ready.', 'A new prospect has been assigned to you.', 'Review the latest call notes and next steps.', 'A customer follow-up is due soon.'][$index % 4],
                'action_url' => '/'.strtolower(['dashboard', 'leads', 'calls', 'follow-ups'][$index % 4]),
                'read_at' => $index % 2 === 0 ? now()->subHours($index) : null,
            ]);
        }
    }
}
