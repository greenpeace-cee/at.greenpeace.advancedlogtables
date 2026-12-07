<?php

use CRM_Advancedlogtables_ExtensionUtil as E;

/**
 * The settings page (civicrm/admin/setting/advancedlogtables): applies a
 * changed table selection when it is saved.
 */
class CRM_Advancedlogtables_SettingsPage {

  /**
   * @param object $form
   */
  public static function isPage($form): bool {
    return $form instanceof CRM_Admin_Form_Generic
      && $form->getSettingPageFilter() === 'advancedlogtables';
  }

  /**
   * Adds the section of the table selection and remembers the selection
   * before it is saved.
   *
   * @see advancedlogtables_civicrm_preProcess()
   */
  public static function preProcess(CRM_Admin_Form_Generic $form): void {
    $form->sections['tables'] = [
      'title' => E::ts('Logged tables'),
      'description' => E::ts('Saving a changed selection applies it right away if detailed logging is on: missing log tables are created, all log tables brought up to date and the database triggers rebuilt. This can take a while.'),
      'weight' => 10,
    ];
    \Civi::$statics[__CLASS__]['selection'] = self::getSelection();
  }

  /**
   * Saves an empty table selection and applies a changed selection.
   *
   * @see advancedlogtables_civicrm_postProcess()
   */
  public static function postProcess(CRM_Admin_Form_Generic $form): void {
    // core doesn't save a multi-select without selection (it only handles
    // empty checkboxes)
    if (empty($form->getSubmittedValue('advancedlogtables_excludetables'))) {
      \Civi::settings()->set('advancedlogtables_excludetables', []);
    }
    if (self::getSelection() === (\Civi::$statics[__CLASS__]['selection'] ?? NULL)) {
      return;
    }
    if (\Civi::settings()->get('logging')) {
      (new CRM_Logging_Schema())->fixSchemaDifferences();
      CRM_Core_Session::setStatus(E::ts('Detailed logging now follows the table selection: log tables were brought up to date and the triggers rebuilt.'), E::ts('Logged tables'), 'success');
    }
    else {
      CRM_Core_Session::setStatus(E::ts('Detailed logging is off. The table selection applies when it is switched on.'), E::ts('Logged tables'), 'info');
    }
  }

  /**
   * The effective table selection: offered tables only (the page drops the
   * others), in a fixed order.
   */
  private static function getSelection(): array {
    $settings = \Civi::settings();
    $tables = array_values(array_intersect(
      $settings->get('advancedlogtables_excludetables') ?: [],
      CRM_Advancedlogtables_LogTables::getTableOptions()
    ));
    sort($tables);
    return [$tables, (bool) $settings->get('advancedlogtables_negate_exclusion')];
  }

}
