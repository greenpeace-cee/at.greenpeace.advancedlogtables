<?php

/**
 * Log tables and triggers created with the extension settings, and
 * System.createmissinglogentries.
 *
 * Creating log tables and triggers is DDL, which commits any open transaction,
 * so these tests are not transactional. Each test starts with logging off and
 * without the log tables it checks.
 *
 * @group headless
 */
class CRM_Advancedlogtables_LogTableTest extends CRM_Advancedlogtables_Test_AdvancedlogtablesTestCase {

  /**
   * A table without an "id" column.
   */
  private const TABLE_WITHOUT_ID = 'civicrm_advancedlogtables_test_noid';

  /**
   * Log tables the tests check, dropped before each test.
   */
  private const LOG_TABLES = [
    'log_civicrm_acl',
    'log_civicrm_activity_contact',
    'log_civicrm_entity_tag',
    'log_' . self::TABLE_WITHOUT_ID,
  ];

  public function setUp(): void {
    parent::setUp();
    $this->disableLogging();
    foreach (self::LOG_TABLES as $table) {
      CRM_Core_DAO::executeQuery("DROP TABLE IF EXISTS {$table}");
    }
    CRM_Core_DAO::executeQuery('DROP TABLE IF EXISTS ' . self::TABLE_WITHOUT_ID);
  }

  public function tearDown(): void {
    $this->disableLogging();
    CRM_Core_DAO::executeQuery('DROP TABLE IF EXISTS ' . self::TABLE_WITHOUT_ID);
    CRM_Core_DAO::executeQuery('DROP TABLE IF EXISTS log_' . self::TABLE_WITHOUT_ID);
    CRM_Core_DAO::executeQuery('DELETE FROM civicrm_acl');
    CRM_Core_DAO::executeQuery("DELETE FROM civicrm_timezone WHERE name = 'Test/Zone'");
    parent::tearDown();
  }

  public function testLogTablesWithDefaults(): void {
    $this->enableLogging();

    $createTable = $this->getCreateTable('log_civicrm_acl');
    $this->assertStringContainsString('ENGINE=InnoDB', $createTable);
    $this->assertStringContainsString('ROW_FORMAT=COMPRESSED', $createTable);
    $this->assertStringContainsString('KEY_BLOCK_SIZE=4', $createTable);
    $this->assertSame([
      'index_id' => 'id',
      'index_log_conn_id' => 'log_conn_id',
      'index_log_date' => 'log_date',
    ], $this->getIndexes('log_civicrm_acl'));
    $this->assertSame([
      'index_contact_id' => 'contact_id',
      'index_id' => 'id',
      'index_log_conn_id' => 'log_conn_id',
      'index_log_date' => 'log_date',
    ], $this->getIndexes('log_civicrm_activity_contact'));
  }

  public function testLogTablesWithStoredSettings(): void {
    if (stripos(CRM_Core_DAO::singleValueQuery('SELECT VERSION()'), 'mariadb') === FALSE) {
      $this->markTestSkipped('Page compression is MariaDB only');
    }
    $this->setSettings(self::STORED_SETTINGS);
    $this->enableLogging();

    $createTable = $this->getCreateTable('log_civicrm_acl');
    $this->assertStringContainsString('ENGINE=InnoDB', $createTable);
    $this->assertStringContainsString('ROW_FORMAT=DYNAMIC', $createTable);
    $this->assertStringContainsString("`PAGE_COMPRESSED`='ON'", $createTable);
    $this->assertCount(4, $this->getIndexes('log_civicrm_activity_contact'));
    $this->assertFalse($this->tableExists('log_civicrm_entity_tag'));
    $this->assertSame([], $this->getTriggers('civicrm_entity_tag'));
  }

  public function testExcludedTableIsNotLogged(): void {
    $this->setSettings(['advancedlogtables_excludetables' => ['civicrm_acl']]);
    $this->enableLogging();

    $this->assertFalse($this->tableExists('log_civicrm_acl'));
    $this->assertSame([], $this->getTriggers('civicrm_acl'));
    $this->assertTrue($this->tableExists('log_civicrm_activity_contact'));
    $this->assertNotEmpty($this->getTriggers('civicrm_activity_contact'));

    $this->createAcl('a');
    $result = civicrm_api3('System', 'createmissinglogentries', []);
    $this->assertArrayNotHasKey('civicrm_acl', $result['values']);
    $this->assertFalse($this->tableExists('log_civicrm_acl'));
  }

  public function testExcludingLoggedTableAfterTriggerRebuild(): void {
    $this->enableLogging();
    $this->createAcl('before');
    $this->assertSame(1, $this->countLogRows('log_civicrm_acl', 'before'));

    $this->setSettings(['advancedlogtables_excludetables' => ['civicrm_acl']]);
    Civi::rebuild(['triggers' => TRUE])->execute();

    $this->createAcl('after');
    $this->assertSame(0, $this->countLogRows('log_civicrm_acl', 'after'));
    $this->assertSame([], $this->getTriggers('civicrm_acl'));
  }

  /**
   * Saving a changed table selection on the settings page creates missing log
   * tables and rebuilds the triggers.
   */
  public function testSettingsPageAppliesSelection(): void {
    $this->setSettings(['advancedlogtables_excludetables' => ['civicrm_acl']]);
    $this->enableLogging();
    $this->assertFalse($this->tableExists('log_civicrm_acl'));

    $messages = $this->submitSettingsPage(['advancedlogtables_negate_exclusion' => '']);

    $this->assertContains('Detailed logging now follows the table selection: log tables were brought up to date and the triggers rebuilt.', $messages);
    $this->assertTrue($this->tableExists('log_civicrm_acl'));
    $this->createAcl('included');
    $this->assertSame(1, $this->countLogRows('log_civicrm_acl', 'included'));

    $this->submitSettingsPage([
      'advancedlogtables_excludetables' => ['civicrm_acl'],
      'advancedlogtables_negate_exclusion' => '',
    ]);

    $this->assertSame([], $this->getTriggers('civicrm_acl'));
    $this->createAcl('excluded');
    $this->assertSame(0, $this->countLogRows('log_civicrm_acl', 'excluded'));
  }

  public function testUpdateLogTables(): void {
    $this->enableLogging();

    // a changed engine config needs updateChangedEngineConfig
    $this->setSettings(['advancedlogtables_storage_engine_config' => 'ROW_FORMAT=COMPRESSED KEY_BLOCK_SIZE=8']);
    civicrm_api3('System', 'updatelogtables', []);
    $this->assertStringContainsString('KEY_BLOCK_SIZE=4', $this->getCreateTable('log_civicrm_acl'));

    civicrm_api3('System', 'updatelogtables', ['updateChangedEngineConfig' => 1]);
    $this->assertStringContainsString('KEY_BLOCK_SIZE=8', $this->getCreateTable('log_civicrm_acl'));
    $this->assertSame(0, civicrm_api3('System', 'updatelogtables', ['updateChangedEngineConfig' => 1])['values']);

    // a changed engine doesn't
    $this->setSettings(['advancedlogtables_storage_engine' => 'MyISAM']);
    civicrm_api3('System', 'updatelogtables', []);
    $this->assertStringContainsString('ENGINE=MyISAM', $this->getCreateTable('log_civicrm_acl'));

    // back to the defaults for all log tables
    $this->revertSettings();
    civicrm_api3('System', 'updatelogtables', ['updateChangedEngineConfig' => 1]);
  }

  public function testCreateMissingLogEntries(): void {
    $this->enableLogging();
    $this->createAcl('a');
    $this->createAcl('b');
    CRM_Core_DAO::executeQuery("DELETE FROM log_civicrm_acl WHERE name = 'b'");
    // more rows than one batch
    CRM_Core_DAO::executeQuery('DELETE FROM log_civicrm_state_province');
    $stateCount = (int) CRM_Core_DAO::singleValueQuery('SELECT COUNT(*) FROM civicrm_state_province');
    $this->assertGreaterThan(1000, $stateCount);

    $result = civicrm_api3('System', 'createmissinglogentries', []);

    $this->assertSame(1, (int) $result['values']['civicrm_acl']);
    $this->assertSame($stateCount, (int) $result['values']['civicrm_state_province']);
    $this->assertSame(1, $this->countLogRows('log_civicrm_acl', 'a'));
    $logRow = CRM_Core_DAO::executeQuery("SELECT * FROM log_civicrm_acl WHERE name = 'b'")->fetchAll();
    $this->assertCount(1, $logRow);
    $this->assertSame('Initialization', $logRow[0]['log_action']);
    $this->assertSame('View', $logRow[0]['operation']);
    $this->assertNotEmpty($logRow[0]['log_conn_id']);
    $this->assertSame(CRM_Core_DAO::singleValueQuery('SELECT @uniqueID'), $logRow[0]['log_conn_id']);
    $this->assertSame($stateCount, (int) CRM_Core_DAO::singleValueQuery("SELECT COUNT(*) FROM log_civicrm_state_province WHERE log_action = 'Initialization'"));

    $result = civicrm_api3('System', 'createmissinglogentries', []);
    $this->assertArrayNotHasKey('civicrm_acl', $result['values']);
    $this->assertArrayNotHasKey('civicrm_state_province', $result['values']);
  }

  /**
   * civicrm_timezone has a column named "offset", a reserved word in MariaDB.
   */
  public function testCreateMissingLogEntriesWithReservedColumnName(): void {
    $this->enableLogging();
    CRM_Core_DAO::executeQuery("INSERT INTO civicrm_timezone (name, abbreviation, gmt, `offset`, country_id) SELECT 'Test/Zone', 'TZ', 'GMT+01:00', 1, MIN(id) FROM civicrm_country");
    CRM_Core_DAO::executeQuery('DELETE FROM log_civicrm_timezone');

    $result = civicrm_api3('System', 'createmissinglogentries', []);

    $this->assertSame(1, (int) $result['values']['civicrm_timezone']);
    $this->assertSame(1, (int) CRM_Core_DAO::singleValueQuery("SELECT `offset` FROM log_civicrm_timezone WHERE name = 'Test/Zone'"));
  }

  public function testCreateMissingLogEntriesSkipsTablesWithoutLogTable(): void {
    $this->enableLogging();
    $this->createAcl('a');
    CRM_Core_DAO::executeQuery('DROP TABLE log_civicrm_acl');
    CRM_Core_DAO::executeQuery('DELETE FROM log_civicrm_state_province WHERE id = (SELECT MIN(id) FROM civicrm_state_province)');

    $result = civicrm_api3('System', 'createmissinglogentries', []);

    $this->assertArrayNotHasKey('civicrm_acl', $result['values']);
    $this->assertSame(1, (int) $result['values']['civicrm_state_province']);
    $this->assertFalse($this->tableExists('log_civicrm_acl'));
  }

  public function testTableWithoutId(): void {
    CRM_Core_DAO::executeQuery('CREATE TABLE ' . self::TABLE_WITHOUT_ID . ' (name VARCHAR(64)) ENGINE=InnoDB');
    $this->enableLogging();
    CRM_Core_DAO::executeQuery('INSERT INTO ' . self::TABLE_WITHOUT_ID . " (name) VALUES ('a')");
    CRM_Core_DAO::executeQuery('DELETE FROM log_' . self::TABLE_WITHOUT_ID);

    $this->assertSame([
      'index_log_conn_id' => 'log_conn_id',
      'index_log_date' => 'log_date',
    ], $this->getIndexes('log_' . self::TABLE_WITHOUT_ID));
    $result = civicrm_api3('System', 'createmissinglogentries', []);
    $this->assertArrayNotHasKey(self::TABLE_WITHOUT_ID, $result['values']);
    $this->assertSame(0, (int) CRM_Core_DAO::singleValueQuery('SELECT COUNT(*) FROM log_' . self::TABLE_WITHOUT_ID));
  }

  private function enableLogging(): void {
    \Civi::settings()->set('logging', TRUE);
  }

  private function disableLogging(): void {
    \Civi::settings()->set('logging', FALSE);
    // core caches column specs of log tables
    unset(\Civi::$statics['CRM_Logging_Schema']);
  }

  private function createAcl(string $name): void {
    CRM_Core_DAO::executeQuery("
      INSERT INTO civicrm_acl (name, deny, entity_table, operation, object_table, is_active)
      VALUES (%1, 0, 'civicrm_acl_role', 'View', 'civicrm_group', 1)
    ", [1 => [$name, 'String']]);
  }

  private function countLogRows(string $logTable, string $name): int {
    return (int) CRM_Core_DAO::singleValueQuery("SELECT COUNT(*) FROM {$logTable} WHERE name = %1", [1 => [$name, 'String']]);
  }

  private function getCreateTable(string $table): string {
    $dao = CRM_Core_DAO::executeQuery("SHOW CREATE TABLE {$table}");
    $dao->fetch();
    return $dao->Create_Table;
  }

  private function tableExists(string $table): bool {
    return (bool) CRM_Core_DAO::singleValueQuery(
      'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = %1',
      [1 => [$table, 'String']]
    );
  }

  /**
   * Single-column indexes of a table other than the primary key, by name.
   */
  private function getIndexes(string $table): array {
    $dao = CRM_Core_DAO::executeQuery(
      "SELECT index_name, column_name FROM information_schema.statistics
       WHERE table_schema = DATABASE() AND table_name = %1 AND index_name <> 'PRIMARY'
       ORDER BY index_name",
      [1 => [$table, 'String']]
    );
    $indexes = [];
    while ($dao->fetch()) {
      $indexes[$dao->index_name] = $dao->column_name;
    }
    return $indexes;
  }

  /**
   * Names of the triggers on a table.
   */
  private function getTriggers(string $table): array {
    return array_column(
      CRM_Core_DAO::executeQuery(
        'SELECT trigger_name FROM information_schema.triggers WHERE trigger_schema = DATABASE() AND event_object_table = %1',
        [1 => [$table, 'String']]
      )->fetchAll(),
      'trigger_name'
    );
  }

}
