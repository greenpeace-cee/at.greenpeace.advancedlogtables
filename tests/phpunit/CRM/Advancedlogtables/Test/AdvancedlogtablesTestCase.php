<?php

use Civi\Test\HeadlessInterface;

/**
 * Base class for headless advancedlogtables tests.
 *
 * @group headless
 */
abstract class CRM_Advancedlogtables_Test_AdvancedlogtablesTestCase extends \PHPUnit\Framework\TestCase implements HeadlessInterface {

  /**
   * Settings as an existing site stores them: booleans as strings, the
   * exclusion list as an array (including a table that doesn't exist), and
   * MariaDB page compression as engine configuration.
   */
  protected const STORED_SETTINGS = [
    'advancedlogtables_storage_engine' => 'InnoDB',
    'advancedlogtables_storage_engine_config' => 'ROW_FORMAT=DYNAMIC `PAGE_COMPRESSED`=`ON`',
    'advancedlogtables_index_contact' => '1',
    'advancedlogtables_index_conn_id' => '1',
    'advancedlogtables_index_log_date' => '1',
    'advancedlogtables_index_id' => '1',
    'advancedlogtables_excludetables' => [
      'civicrm_entity_tag',
      'civicrm_does_not_exist',
    ],
    'advancedlogtables_negate_exclusion' => '0',
  ];

  public function setUpHeadless() {
    return \Civi\Test::headless()
      ->installMe(__DIR__)
      ->apply();
  }

  public function setUp(): void {
    parent::setUp();
    // Tests that change the schema commit their settings.
    $this->revertSettings();
  }

  public function tearDown(): void {
    $this->revertSettings();
    parent::tearDown();
  }

  protected function revertSettings(): void {
    foreach (array_keys(self::STORED_SETTINGS) as $name) {
      \Civi::settings()->revert($name);
    }
    $this->resetConfig();
  }

  /**
   * Sets extension settings, as a new request would see them.
   */
  protected function setSettings(array $settings): void {
    foreach ($settings as $name => $value) {
      \Civi::settings()->set($name, $value);
    }
    $this->resetConfig();
  }

  /**
   * Clears the configuration object, which is kept in a static property and
   * in the cache.
   */
  protected function resetConfig(): void {
    $reset = function () {
      self::$_singleton = NULL;
    };
    \Closure::bind($reset, NULL, CRM_Advancedlogtables_Config::class)();
    \CRM_Utils_Cache::singleton()->delete('CRM_Advancedlogtables_Config');
  }

  /**
   * Log table specification after hook_civicrm_alterLogTables.
   */
  protected function getLogTableSpec(): array {
    return (new CRM_Logging_Schema())->getLogTableSpec();
  }

}
