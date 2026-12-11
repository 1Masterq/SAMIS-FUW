<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class AccessControlSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            'dean_of_student_affairs' => 'Dean of Student Affairs',
            'student_affairs_officer' => 'Student Affairs Officer',
            'welfare_officer' => 'Welfare Officer',
            'counsellor' => 'Counsellor',
            'disciplinary_committee_member' => 'Disciplinary Committee Member',
            'assigned_investigator' => 'Assigned Investigator',
            'security_personnel' => 'Security Personnel',
            'student' => 'Student',
            'student_organisation_executive' => 'Student Organisation Executive',
            'system_administrator' => 'System Administrator',
        ];

        $permissionDescriptions = [
            'dashboard.view' => 'View the dashboard for the signed-in account.',
            'users.view' => 'View account records.',
            'users.create' => 'Create accounts.',
            'users.manage' => 'Activate, suspend, or deactivate accounts.',
            'users.assign_standard_roles' => 'Assign standard account roles.',
            'users.assign_sensitive_roles' => 'Assign designated professional roles.',
            'settings.manage' => 'Manage system settings.',
            'audit.view' => 'View audit events.',
            'organisations.view' => 'View organisation records.',
            'organisations.create' => 'Submit organisation registration.',
            'organisations.manage' => 'Manage organisation records.',
            'organisations.approve' => 'Approve organisation submissions.',
            'organisations.manage_own' => 'Manage permitted records for an assigned organisation.',
            'organisations.renewal.submit' => 'Submit an organisation renewal.',
            'events.view' => 'View event records.',
            'events.create' => 'Create event submissions.',
            'events.manage' => 'Manage event records.',
            'events.approve' => 'Approve event submissions.',
            'events.submit' => 'Submit events for review.',
            'disciplinary.view_all' => 'View all disciplinary records.',
            'disciplinary.view_assigned' => 'View cases assigned to the account.',
            'disciplinary.view_safety' => 'View safety details for specifically assigned cases.',
            'disciplinary.report' => 'Submit a disciplinary report.',
            'disciplinary.assign' => 'Assign disciplinary cases.',
            'disciplinary.investigate' => 'Investigate assigned cases.',
            'disciplinary.decide' => 'Record an authorized committee decision.',
            'disciplinary.finalize' => 'Finalize a committee-recommended disciplinary decision.',
            'disciplinary.appeal' => 'Submit an appeal against a case decision.',
            'disciplinary.appeal.manage' => 'Review and decide disciplinary appeals.',
            'scholarships.view' => 'View scholarship opportunities and reviews.',
            'scholarships.create' => 'Create scholarship opportunities.',
            'scholarships.apply' => 'Submit a scholarship application.',
            'scholarships.review' => 'Review scholarship applications.',
            'scholarships.approve' => 'Approve scholarship decisions.',
            'welfare.view' => 'View authorized welfare requests.',
            'welfare.request' => 'Submit a welfare request.',
            'welfare.assess' => 'Assess welfare requests.',
            'welfare.approve' => 'Approve welfare assistance.',
            'welfare.finalize' => 'Record the final welfare decision.',
            'welfare.notes.view' => 'View confidential welfare case notes.',
            'welfare.notes.manage' => 'Create confidential welfare case notes.',
            'counselling.appointments.view' => 'View authorized counselling appointments.',
            'counselling.appointments.manage' => 'Manage assigned counselling appointments.',
            'counselling.availability.manage' => 'Set counsellor appointment availability.',
            'counselling.book' => 'Request a counselling appointment.',
            'counselling.notes.view' => 'View restricted counselling notes.',
            'counselling.notes.manage' => 'Create or update restricted counselling notes.',
            'counselling.statistics.view' => 'View non-identifying counselling statistics.',
            'feedback.view' => 'View authorized feedback submissions.',
            'feedback.create' => 'Submit feedback.',
            'feedback.manage' => 'Review and resolve feedback submissions.',
            'feedback.assign' => 'Assign feedback review to an authorized staff member.',
            'documents.view' => 'View authorized document metadata.',
            'documents.upload' => 'Upload authorized documents.',
            'documents.download' => 'Download authorized documents.',
            'reports.view' => 'View authorized reports.',
            'reports.export' => 'Export authorized report data.',
            'notifications.view' => 'View account notifications.',
        ];

        $permissionIds = [];
        foreach ($permissionDescriptions as $name => $description) {
            $permissionIds[$name] = Permission::firstOrCreate(
                ['name' => $name],
                ['description' => $description],
            )->id;
        }

        $rolePermissions = [
            'dean_of_student_affairs' => [
                'dashboard.view', 'users.view', 'users.manage', 'users.assign_standard_roles',
                'users.assign_sensitive_roles', 'audit.view', 'organisations.view', 'organisations.approve',
                'events.view', 'events.approve', 'disciplinary.view_all', 'disciplinary.assign',
                'disciplinary.decide', 'disciplinary.finalize', 'disciplinary.appeal.manage',
                'scholarships.view', 'scholarships.review', 'scholarships.approve', 'welfare.view',
                'welfare.finalize', 'counselling.statistics.view', 'feedback.view', 'feedback.manage',
                'feedback.assign', 'reports.view',
                'reports.export', 'notifications.view',
            ],
            'student_affairs_officer' => [
                'dashboard.view', 'organisations.view', 'organisations.create', 'organisations.manage',
                'events.view', 'events.create', 'events.manage', 'disciplinary.view_all',
                'disciplinary.report', 'disciplinary.assign', 'disciplinary.appeal.manage',
                'scholarships.view', 'scholarships.create', 'scholarships.review',
                'welfare.view', 'feedback.view', 'feedback.manage', 'documents.view',
                'feedback.assign', 'documents.upload', 'notifications.view', 'reports.view', 'reports.export',
            ],
            'welfare_officer' => [
                'dashboard.view', 'welfare.view', 'welfare.assess', 'welfare.approve',
                'welfare.finalize', 'welfare.notes.view', 'welfare.notes.manage',
                'documents.view', 'documents.upload', 'notifications.view', 'reports.view', 'reports.export',
            ],
            'counsellor' => [
                'dashboard.view', 'counselling.appointments.view', 'counselling.appointments.manage',
                'counselling.availability.manage', 'counselling.notes.view', 'counselling.notes.manage',
                'notifications.view',
            ],
            'disciplinary_committee_member' => [
                'dashboard.view', 'disciplinary.view_assigned', 'disciplinary.decide',
                'documents.view', 'documents.download', 'notifications.view',
            ],
            'assigned_investigator' => [
                'dashboard.view', 'disciplinary.view_assigned', 'disciplinary.investigate',
                'documents.view', 'documents.upload', 'notifications.view',
            ],
            'security_personnel' => [
                'dashboard.view', 'disciplinary.view_safety', 'notifications.view',
            ],
            'student' => [
                'dashboard.view', 'organisations.view', 'organisations.create', 'events.submit',
                'disciplinary.report', 'disciplinary.appeal', 'scholarships.apply',
                'welfare.request', 'counselling.book', 'feedback.create', 'documents.upload',
                'notifications.view',
            ],
            'student_organisation_executive' => [
                'dashboard.view', 'organisations.view', 'organisations.manage_own', 'organisations.renewal.submit',
                'events.submit', 'documents.upload', 'notifications.view',
            ],
            'system_administrator' => [
                'dashboard.view', 'users.view', 'users.create', 'users.manage',
                'users.assign_standard_roles', 'settings.manage', 'audit.view',
            ],
        ];

        foreach ($roles as $name => $label) {
            $role = Role::firstOrCreate(
                ['name' => $name],
                ['label' => $label],
            );

            $role->permissions()->sync(
                array_map(
                    fn (string $permission): int => $permissionIds[$permission],
                    $rolePermissions[$name],
                ),
            );
        }
    }
}
