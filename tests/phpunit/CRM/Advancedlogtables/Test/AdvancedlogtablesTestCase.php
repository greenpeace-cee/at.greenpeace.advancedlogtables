<?php

use Civi\Test\FormTrait;
use Civi\Test\FormWrapper;
use Civi\Test\HeadlessInterface;

/**
 * Base class for headless advancedlogtables tests.
 *
 * @group headless
 */
abstract class CRM_Advancedlogtables_Test_AdvancedlogtablesTestCase extends \PHPUnit\Framework\TestCase implements HeadlessInterface {

  use FormTrait;

  protected const SETTINGS_PAGE = 'civicrm/admin/setting/advancedlogtables';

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
    CRM_Core_Session::singleton()->getStatus(TRUE);
    $_GET = $_REQUEST = $_POST = [];
    parent::tearDown();
  }

  protected function revertSettings(): void {
    foreach (array_keys(self::STORED_SETTINGS) as $name) {
      \Civi::settings()->revert($name);
    }
  }

  protected function setSettings(array $settings): void {
    foreach ($settings as $name => $value) {
      \Civi::settings()->set($name, $value);
    }
  }

  /**
   * Submits a generic settings page like a browser does, including the form
   * hooks, and returns the status messages.
   */
  protected function submitSettingsPage(array $values, string $path = self::SETTINGS_PAGE): array {
    $wrapper = $this->getTestForm(CRM_Admin_Form_Generic::class, $values, ['q' => $path])
      ->processForm(FormWrapper::VALIDATED);
    $this->assertSame([], $wrapper->getValidationOutput());
    $form = \Closure::bind(fn() => $this->form, $wrapper, FormWrapper::class)();
    $form->mainProcess(FALSE);
    return array_column(CRM_Core_Session::singleton()->getStatus(TRUE) ?: [], 'text');
  }

  /**
   * Log table specification after hook_civicrm_alterLogTables.
   */
  protected function getLogTableSpec(): array {
    return (new CRM_Logging_Schema())->getLogTableSpec();
  }

}
