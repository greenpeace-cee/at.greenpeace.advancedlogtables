<?php

use Civi\Test\TransactionalInterface;

/**
 * The log table specification that hook_civicrm_alterLogTables produces from
 * the extension settings.
 *
 * @group headless
 */
class CRM_Advancedlogtables_LogTableSpecTest extends CRM_Advancedlogtables_Test_AdvancedlogtablesTestCase implements TransactionalInterface {

  public function testDefaults(): void {
    $spec = $this->getLogTableSpec();

    $this->assertArrayHasKey('civicrm_entity_tag', $spec);
    foreach ($spec as $table => $tableSpec) {
      $this->assertSame('InnoDB', $tableSpec['engine'], $table);
      $this->assertSame('ROW_FORMAT=COMPRESSED KEY_BLOCK_SIZE=4', $tableSpec['engine_config'], $table);
      $this->assertSame('log_conn_id', $tableSpec['indexes']['index_log_conn_id'], $table);
      $this->assertSame('log_date', $tableSpec['indexes']['index_log_date'], $table);
    }
    $this->assertEquals([
      'index_contact_id' => 'contact_id',
      'index_log_conn_id' => 'log_conn_id',
      'index_log_date' => 'log_date',
      'index_id' => 'id',
    ], $spec['civicrm_activity_contact']['indexes']);
    // core's trigger exceptions are kept
    $this->assertContains('last_run', $spec['civicrm_job']['exceptions']);
  }

  public static function indexSettingProvider(): array {
    $rows = [];
    foreach (['excluded tables' => FALSE, 'included tables' => TRUE] as $mode => $negated) {
      $rows += [
        "contact references, {$mode}" => ['advancedlogtables_index_contact', 'index_contact_id', $negated],
        "connection ID, {$mode}" => ['advancedlogtables_index_conn_id', 'index_log_conn_id', $negated],
        "log date, {$mode}" => ['advancedlogtables_index_log_date', 'index_log_date', $negated],
        "ID, {$mode}" => ['advancedlogtables_index_id', 'index_id', $negated],
      ];
    }
    return $rows;
  }

  /**
   * @dataProvider indexSettingProvider
   */
  public function testIndexSettingOff(string $setting, string $index, bool $negated): void {
    $settings = [$setting => '0'];
    if ($negated) {
      $settings['advancedlogtables_excludetables'] = ['civicrm_activity_contact'];
      $settings['advancedlogtables_negate_exclusion'] = '1';
    }
    $this->setSettings($settings);

    $indexes = $this->getLogTableSpec()['civicrm_activity_contact']['indexes'];
    $this->assertArrayNotHasKey($index, $indexes);
    $this->assertCount(3, $indexes);
  }

  public function testStoredSettings(): void {
    $this->setSettings(self::STORED_SETTINGS);

    $spec = $this->getLogTableSpec();
    $this->assertArrayNotHasKey('civicrm_entity_tag', $spec);
    $this->assertArrayNotHasKey('civicrm_does_not_exist', $spec);
    $this->assertSame('InnoDB', $spec['civicrm_activity_contact']['engine']);
    $this->assertSame('ROW_FORMAT=DYNAMIC `PAGE_COMPRESSED`=`ON`', $spec['civicrm_activity_contact']['engine_config']);
    $this->assertCount(4, $spec['civicrm_activity_contact']['indexes']);
  }

  /**
   * The APIs accept a list of table names only.
   */
  public function testSelectionThroughApi(): void {
    civicrm_api3('Setting', 'create', ['advancedlogtables_excludetables' => ['civicrm_entity_tag', 'civicrm_acl']]);
    $spec = $this->getLogTableSpec();
    $this->assertArrayNotHasKey('civicrm_entity_tag', $spec);
    $this->assertArrayNotHasKey('civicrm_acl', $spec);

    \Civi\Api4\Setting::set(FALSE)->addValue('advancedlogtables_excludetables', NULL)->execute();
    $this->assertSame([], \Civi::settings()->get('advancedlogtables_excludetables'));

    foreach ([
      'API3' => fn() => civicrm_api3('Setting', 'create', ['advancedlogtables_excludetables' => 'civicrm_acl']),
      'API4' => fn() => \Civi\Api4\Setting::set(FALSE)->addValue('advancedlogtables_excludetables', 'civicrm_acl')->execute(),
    ] as $api => $call) {
      try {
        $call();
        $this->fail("{$api} accepted a value that isn't a list of table names");
      }
      catch (CRM_Core_Exception $e) {
        $this->assertStringContainsString('validation failed for advancedlogtables_excludetables', $e->getMessage(), $api);
      }
    }
    $this->assertSame([], \Civi::settings()->get('advancedlogtables_excludetables'));

    // core can't report a rejected list in its error message, so directly
    $value = [['civicrm_acl']];
    $this->assertFalse(CRM_Advancedlogtables_LogTables::validateTableSelection($value));
  }

  public function testNegatedExclusion(): void {
    $this->setSettings([
      'advancedlogtables_excludetables' => ['civicrm_activity_contact', 'civicrm_job', 'civicrm_does_not_exist'],
      'advancedlogtables_negate_exclusion' => '1',
    ] + self::STORED_SETTINGS);

    $spec = $this->getLogTableSpec();
    $this->assertEqualsCanonicalizing(['civicrm_activity_contact', 'civicrm_job'], array_keys($spec));
    $this->assertSame('InnoDB', $spec['civicrm_job']['engine']);
    $this->assertSame('ROW_FORMAT=DYNAMIC `PAGE_COMPRESSED`=`ON`', $spec['civicrm_job']['engine_config']);
    $this->assertContains('last_run', $spec['civicrm_job']['exceptions']);
    $this->assertEquals([
      'index_contact_id' => 'contact_id',
      'index_log_conn_id' => 'log_conn_id',
      'index_log_date' => 'log_date',
      'index_id' => 'id',
    ], $spec['civicrm_activity_contact']['indexes']);
  }

}
