<?php

namespace Database\Seeders;

use App\Enums\RoleSlug;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            // Governance & Admin
            ['slug' => 'municipality.view', 'name' => 'View Municipality', 'module' => 'governance'],
            ['slug' => 'municipality.manage', 'name' => 'Manage Municipalities', 'module' => 'governance'],
            ['slug' => 'municipality.manage_users', 'name' => 'Manage Municipality Users', 'module' => 'governance'],
            ['slug' => 'municipality.manage_departments', 'name' => 'Manage Departments', 'module' => 'governance'],
            ['slug' => 'municipality.manage_wards', 'name' => 'Manage Wards', 'module' => 'governance'],
            ['slug' => 'municipality.manage_risk_policy', 'name' => 'Configure Risk Policy', 'module' => 'governance'],
            ['slug' => 'role.assign', 'name' => 'Assign User Roles', 'module' => 'governance'],

            // Department
            ['slug' => 'department.view', 'name' => 'View Department', 'module' => 'department'],

            // Incidents & Citizen Portal
            ['slug' => 'incident.report', 'name' => 'Report Infrastructure Incident', 'module' => 'incidents'],
            ['slug' => 'incident.view', 'name' => 'View Municipal Incidents', 'module' => 'incidents'],
            ['slug' => 'incident.view_own', 'name' => 'View Own Incident Reports', 'module' => 'incidents'],
            ['slug' => 'incident.assign', 'name' => 'Assign Incidents', 'module' => 'incidents'],
            ['slug' => 'incident.review_duplicates', 'name' => 'Review Duplicate Incidents', 'module' => 'incidents'],
            ['slug' => 'incident.challenge_duplicate', 'name' => 'Challenge Duplicate Association', 'module' => 'incidents'],
            ['slug' => 'incident.submit_feedback', 'name' => 'Submit Community Verification Feedback', 'module' => 'incidents'],
            ['slug' => 'incident.validate', 'name' => 'Validate, Accept, or Reject Incidents', 'module' => 'incidents'],
            ['slug' => 'incident.manage_evidence', 'name' => 'Manage Incident Evidence', 'module' => 'incidents'],
            ['slug' => 'incident.add_internal_note', 'name' => 'Add Internal Staff Notes', 'module' => 'incidents'],
            ['slug' => 'risk.view', 'name' => 'View Infrastructure Risk Assessments', 'module' => 'risk'],
            ['slug' => 'risk.configure', 'name' => 'Configure Risk Scoring Policy', 'module' => 'risk'],

            // Inspections & Work Orders
            ['slug' => 'inspection.create', 'name' => 'Perform Field Inspection', 'module' => 'operations'],
            ['slug' => 'inspection.review', 'name' => 'Review & Approve Field Inspections', 'module' => 'operations'],
            ['slug' => 'inspection.verify_work', 'name' => 'Verify Completed Work', 'module' => 'operations'],
            ['slug' => 'work_order.view', 'name' => 'View Work Orders', 'module' => 'operations'],
            ['slug' => 'work_order.view_assigned', 'name' => 'View Assigned Work Orders', 'module' => 'operations'],
            ['slug' => 'work_order.create', 'name' => 'Create Work Orders', 'module' => 'operations'],
            ['slug' => 'work_order.approve', 'name' => 'Approve Work Orders', 'module' => 'operations'],
            ['slug' => 'work_order.assign', 'name' => 'Assign Contractors to Work Orders', 'module' => 'operations'],
            ['slug' => 'work_order.start', 'name' => 'Commence Assigned Work Order', 'module' => 'operations'],
            ['slug' => 'work_order.submit_evidence', 'name' => 'Submit Completion Evidence', 'module' => 'operations'],
            ['slug' => 'contractor.view', 'name' => 'View Contractors & Performance', 'module' => 'contractors'],
            ['slug' => 'contractor.manage', 'name' => 'Manage Contractor Profiles', 'module' => 'contractors'],
            ['slug' => 'contractor.verify', 'name' => 'Verify or Suspend Contractors', 'module' => 'contractors'],

            // Infrastructure Assets
            ['slug' => 'asset.view', 'name' => 'View Infrastructure Assets', 'module' => 'assets'],
            ['slug' => 'asset.manage', 'name' => 'Manage Infrastructure Assets', 'module' => 'assets'],
            ['slug' => 'asset.archive', 'name' => 'Archive Infrastructure Assets', 'module' => 'assets'],
            ['slug' => 'asset.update_condition', 'name' => 'Update Asset Condition', 'module' => 'assets'],
            ['slug' => 'asset.view_financial', 'name' => 'View Asset Replacement Cost & Maintenance Cost', 'module' => 'assets'],
            ['slug' => 'asset.manage_documents', 'name' => 'Manage Asset Documents & Evidence', 'module' => 'assets'],
            ['slug' => 'maintenance.create', 'name' => 'Record Asset Maintenance History', 'module' => 'assets'],
            ['slug' => 'category.manage', 'name' => 'Manage Asset Categories', 'module' => 'assets'],

            // Finance
            ['slug' => 'finance.view', 'name' => 'View Financial Records', 'module' => 'finance'],
            ['slug' => 'finance.create_expenditure', 'name' => 'Record Expenditure', 'module' => 'finance'],
            ['slug' => 'finance.approve', 'name' => 'Approve Financial Expenditure', 'module' => 'finance'],
            ['slug' => 'budget.manage', 'name' => 'Manage Municipal Budgets', 'module' => 'finance'],
            ['slug' => 'budget.approve', 'name' => 'Approve Municipal Budgets', 'module' => 'finance'],

            // SLA & Escalation
            ['slug' => 'sla.view', 'name' => 'View SLA Queues & Escalations', 'module' => 'sla'],
            ['slug' => 'sla.configure', 'name' => 'Configure SLA Policies & Holidays', 'module' => 'sla'],
            ['slug' => 'sla.exception', 'name' => 'Grant SLA Pauses & Exceptions', 'module' => 'sla'],

            // Audit & Analytics
            ['slug' => 'audit.view', 'name' => 'View Audit Logs & Anomalies', 'module' => 'audit'],
            ['slug' => 'anomaly.review', 'name' => 'Review & Resolve Anomaly Flags', 'module' => 'audit'],
            ['slug' => 'analytics.view', 'name' => 'View Operational Analytics', 'module' => 'analytics'],
            ['slug' => 'analytics.export', 'name' => 'Export Operational & Financial Reports', 'module' => 'analytics'],
            ['slug' => 'intelligence.view', 'name' => 'View Predictive & Resource Intelligence', 'module' => 'analytics'],
            ['slug' => 'pwa.sync', 'name' => 'Synchronize Offline Field Operations', 'module' => 'operations'],
            ['slug' => 'allocation.approve', 'name' => 'Approve Smart Resource Allocations', 'module' => 'operations'],
            ['slug' => 'alert.manage', 'name' => 'Manage Emergency Alerts', 'module' => 'alerts'],
            ['slug' => 'alert.publish', 'name' => 'Publish & Withdraw Emergency Alerts', 'module' => 'alerts'],
            ['slug' => 'alert.acknowledge', 'name' => 'Acknowledge Emergency Alerts', 'module' => 'alerts'],
            ['slug' => 'public.view_transparency', 'name' => 'View Public Transparency Portal', 'module' => 'public'],
        ];

        $permissionMap = [];
        foreach ($permissions as $perm) {
            $model = Permission::updateOrCreate(
                ['slug' => $perm['slug']],
                [
                    'name' => $perm['name'],
                    'module' => $perm['module'],
                ]
            );
            $permissionMap[$perm['slug']] = $model->id;
        }

        $roleDefinitions = [
            RoleSlug::SUPER_ADMIN->value => [
                'name' => RoleSlug::SUPER_ADMIN->label(),
                'description' => 'Platform-wide administrator across all municipalities.',
                'permissions' => array_keys($permissionMap),
            ],
            RoleSlug::MUNICIPAL_ADMIN->value => [
                'name' => RoleSlug::MUNICIPAL_ADMIN->label(),
                'description' => 'Administrator scoped to a single authorized municipality.',
                'permissions' => [
                    'municipality.view',
                    'municipality.manage_users',
                    'municipality.manage_departments',
                    'municipality.manage_wards',
                    'municipality.manage_risk_policy',
                    'role.assign',
                    'department.view',
                    'incident.view',
                    'incident.assign',
                    'incident.review_duplicates',
                    'incident.validate',
                    'incident.manage_evidence',
                    'incident.add_internal_note',
                    'risk.view',
                    'risk.configure',
                    'work_order.view',
                    'work_order.create',
                    'work_order.approve',
                    'work_order.assign',
                    'inspection.create',
                    'inspection.review',
                    'inspection.verify_work',
                    'contractor.view',
                    'contractor.manage',
                    'contractor.verify',
                    'asset.view',
                    'asset.manage',
                    'asset.archive',
                    'asset.update_condition',
                    'asset.view_financial',
                    'asset.manage_documents',
                    'maintenance.create',
                    'category.manage',
                    'finance.view',
                    'finance.create_expenditure',
                    'finance.approve',
                    'budget.manage',
                    'budget.approve',
                    'sla.view',
                    'sla.configure',
                    'sla.exception',
                    'audit.view',
                    'anomaly.review',
                    'analytics.view',
                    'analytics.export',
                    'intelligence.view',
                    'pwa.sync',
                    'allocation.approve',
                    'alert.manage',
                    'alert.publish',
                    'alert.acknowledge',
                    'public.view_transparency',
                ],
            ],
            RoleSlug::DEPARTMENT_HEAD->value => [
                'name' => RoleSlug::DEPARTMENT_HEAD->label(),
                'description' => 'Head of a municipal department overseeing operations and budgets.',
                'permissions' => [
                    'department.view',
                    'incident.view',
                    'incident.assign',
                    'incident.validate',
                    'incident.add_internal_note',
                    'risk.view',
                    'work_order.view',
                    'work_order.create',
                    'work_order.approve',
                    'work_order.assign',
                    'inspection.create',
                    'inspection.review',
                    'contractor.view',
                    'sla.view',
                    'asset.view',
                    'asset.manage',
                    'asset.update_condition',
                    'asset.view_financial',
                    'asset.manage_documents',
                    'maintenance.create',
                    'finance.view',
                    'finance.create_expenditure',
                    'analytics.view',
                    'analytics.export',
                    'intelligence.view',
                    'pwa.sync',
                    'allocation.approve',
                    'alert.manage',
                    'alert.publish',
                    'alert.acknowledge',
                    'public.view_transparency',
                ],
            ],
            RoleSlug::FIELD_OFFICER->value => [
                'name' => RoleSlug::FIELD_OFFICER->label(),
                'description' => 'Municipal inspector verifying field conditions and contractor work.',
                'permissions' => [
                    'incident.view',
                    'incident.add_internal_note',
                    'risk.view',
                    'inspection.create',
                    'inspection.verify_work',
                    'work_order.view',
                    'work_order.create',
                    'contractor.view',
                    'sla.view',
                    'asset.view',
                    'asset.update_condition',
                    'asset.manage_documents',
                    'pwa.sync',
                    'alert.acknowledge',
                    'public.view_transparency',
                ],
            ],
            RoleSlug::CONTRACTOR->value => [
                'name' => RoleSlug::CONTRACTOR->label(),
                'description' => 'External contractor executing assigned maintenance work orders.',
                'permissions' => [
                    'work_order.view_assigned',
                    'work_order.start',
                    'work_order.submit_evidence',
                    'asset.view',
                    'public.view_transparency',
                ],
            ],
            RoleSlug::CITIZEN->value => [
                'name' => RoleSlug::CITIZEN->label(),
                'description' => 'Member of the public reporting issues and verifying community fixes.',
                'permissions' => [
                    'incident.report',
                    'incident.view_own',
                    'incident.challenge_duplicate',
                    'incident.submit_feedback',
                    'asset.view',
                    'public.view_transparency',
                ],
            ],
            RoleSlug::AUDITOR->value => [
                'name' => RoleSlug::AUDITOR->label(),
                'description' => 'Independent auditor with read-only operational and financial access.',
                'permissions' => [
                    'municipality.view',
                    'department.view',
                    'incident.view',
                    'risk.view',
                    'work_order.view',
                    'asset.view',
                    'asset.view_financial',
                    'contractor.view',
                    'sla.view',
                    'finance.view',
                    'audit.view',
                    'anomaly.review',
                    'analytics.view',
                    'analytics.export',
                    'intelligence.view',
                    'public.view_transparency',
                ],
            ],
        ];

        foreach ($roleDefinitions as $slug => $definition) {
            $role = Role::updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $definition['name'],
                    'description' => $definition['description'],
                    'is_system' => true,
                ]
            );

            $permIds = array_map(fn (string $p) => $permissionMap[$p], $definition['permissions']);
            $role->permissions()->sync($permIds);
        }
    }
}
