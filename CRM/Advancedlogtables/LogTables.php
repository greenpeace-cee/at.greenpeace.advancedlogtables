<?php

/**
 * Applies the extension settings to the log table specification of detailed
 * logging.
 */
class CRM_Advancedlogtables_LogTables {

  /**
   * Sets engine, engine configuration and indexes of the log tables, and
   * removes the tables that are not to be logged.
   *
   * @see advancedlogtables_civicrm_alterLogTables()
   */
  public static function alterLogTableSpec(array &$logTableSpec): void {
    if (!empty(\Civi::$statics[__CLASS__]['skip'])) {
      return;
    }
    $settings = \Civi::settings();
    $selectedTables = $settings->get('advancedlogtables_excludetables') ?: [];
    $logSelectedOnly = (bool) $settings->get('advancedlogtables_negate_exclusion');
    $contactReferences = $settings->get('advancedlogtables_index_contact') ? CRM_Dedupe_Merger::cidRefs() : [];
    $tablesWithId = $settings->get('advancedlogtables_index_id') ? self::getTablesWithId() : [];

    foreach (array_keys($logTableSpec) as $table) {
      if (in_array($table, $selectedTables, TRUE) !== $logSelectedOnly) {
        unset($logTableSpec[$table]);
        continue;
      }
      $logTableSpec[$table]['engine'] = $settings->get('advancedlogtables_storage_engine');
      $logTableSpec[$table]['engine_config'] = $settings->get('advancedlogtables_storage_engine_config');
      foreach ($contactReferences[$table] ?? [] as $column) {
        $logTableSpec[$table]['indexes']['index_' . $column] = $column;
      }
      if ($settings->get('advancedlogtables_index_conn_id')) {
        $logTableSpec[$table]['indexes']['index_log_conn_id'] = 'log_conn_id';
      }
      if ($settings->get('advancedlogtables_index_log_date')) {
        $logTableSpec[$table]['indexes']['index_log_date'] = 'log_date';
      }
      if (isset($tablesWithId[$table])) {
        $logTableSpec[$table]['indexes']['index_id'] = 'id';
      }
    }
  }

  /**
   * Options for the table selection: the tables detailed logging would log
   * without this extension's selection, including changes made by other
   * extensions.
   */
  public static function getTableOptions(): array {
    $skip = \Civi::$statics[__CLASS__]['skip'] ?? FALSE;
    \Civi::$statics[__CLASS__]['skip'] = TRUE;
    try {
      $tables = array_keys((new CRM_Logging_Schema())->getLogTableSpec());
    }
    finally {
      \Civi::$statics[__CLASS__]['skip'] = $skip;
    }
    sort($tables);
    return array_combine($tables, $tables);
  }

  /**
   * Validates the table selection: a list of table names. An empty value
   * becomes an empty list.
   *
   * @param mixed $value
   *
   * @return bool
   */
  public static function validateTableSelection(&$value): bool {
    if ($value === NULL || $value === '') {
      $value = [];
    }
    if (!is_array($value)) {
      return FALSE;
    }
    foreach ($value as $table) {
      if (!is_string($table)) {
        return FALSE;
      }
    }
    return TRUE;
  }

  /**
   * Tables in the CiviCRM database that have an "id" column, as keys.
   */
  private static function getTablesWithId(): array {
    $dao = CRM_Core_DAO::executeQuery("
      SELECT TABLE_NAME FROM INFORMATION_SCHEMA.COLUMNS
      WHERE TABLE_SCHEMA = DATABASE() AND COLUMN_NAME = 'id'
    ");
    $tables = [];
    while ($dao->fetch()) {
      $tables[$dao->TABLE_NAME] = TRUE;
    }
    return $tables;
  }

}
