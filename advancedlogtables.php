<?php

require_once 'advancedlogtables.civix.php';
use CRM_Advancedlogtables_ExtensionUtil as E;

/**
 * Implements hook_civicrm_config().
 *
 * @link http://wiki.civicrm.org/confluence/display/CRMDOC/hook_civicrm_config
 */
function advancedlogtables_civicrm_config(&$config) {
  _advancedlogtables_civix_civicrm_config($config);
}

/**
 * Implements hook_civicrm_install().
 *
 * @link http://wiki.civicrm.org/confluence/display/CRMDOC/hook_civicrm_install
 */
function advancedlogtables_civicrm_install() {
  _advancedlogtables_civix_civicrm_install();
}

/**
 * Implements hook_civicrm_enable().
 *
 * @link http://wiki.civicrm.org/confluence/display/CRMDOC/hook_civicrm_enable
 */
function advancedlogtables_civicrm_enable() {
  _advancedlogtables_civix_civicrm_enable();
}

/**
 * Implements hook_civicrm_alterLogTables().
 */
function advancedlogtables_civicrm_alterLogTables(&$logTableSpec) {
  CRM_Advancedlogtables_LogTables::alterLogTableSpec($logTableSpec);
}

function advancedlogtables_civicrm_navigationMenu(&$menu) {
  $path = "Administer/System Settings";
  _advancedlogtables_civix_insert_navigation_menu($menu, $path, array(
    'label' => E::ts('Advancedlog Tables'),
    'name' => 'advancedlogtables_config',
    'url' => 'civicrm/admin/advancedlogtables/config?reset=1',
    'permission' => 'administer CiviCRM',
    'operator' => '',
    'separator' => 0,
  ));
}
