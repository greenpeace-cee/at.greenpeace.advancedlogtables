<?php

require_once 'advancedlogtables.civix.php';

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

/**
 * Implements hook_civicrm_preProcess().
 */
function advancedlogtables_civicrm_preProcess($formName, &$form) {
  if (CRM_Advancedlogtables_SettingsPage::isPage($form)) {
    CRM_Advancedlogtables_SettingsPage::preProcess($form);
  }
}

/**
 * Implements hook_civicrm_postProcess().
 */
function advancedlogtables_civicrm_postProcess($formName, $form) {
  if (CRM_Advancedlogtables_SettingsPage::isPage($form)) {
    CRM_Advancedlogtables_SettingsPage::postProcess($form);
  }
}
