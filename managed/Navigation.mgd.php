<?php

use CRM_Advancedlogtables_ExtensionUtil as E;

return [
  [
    'name' => 'Navigation_advancedlogtables_settings',
    'entity' => 'Navigation',
    'cleanup' => 'always',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'domain_id' => 'current_domain',
        'parent_id.name' => 'System Settings',
        'name' => 'advancedlogtables_settings',
        'label' => E::ts('Advanced Log Tables Settings'),
        'url' => 'civicrm/admin/setting/advancedlogtables?reset=1',
        'permission' => ['administer CiviCRM'],
        'is_active' => TRUE,
      ],
      'match' => ['domain_id', 'name'],
    ],
  ],
];
