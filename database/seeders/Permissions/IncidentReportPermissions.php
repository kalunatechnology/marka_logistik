<?php

namespace Database\Seeders\Permissions;

class IncidentReportPermissions
{
    public const DATA = [
        'group' => 'incident_report_management',
        'sub_group' => [
            [
                'name' => 'incident_report_management',
                'permission' => [
                    [
                        'name' => 'view_incident_report_management',
                        'label' => 'View Incident Report',
                    ]
                ]
            ]
        ]
    ];
}
