<?php

use Civi\Api4\Contact;
use Civi\Test\TransactionalInterface;

/**
 * The settings page, its route and navigation item.
 *
 * @group headless
 */
class CRM_Advancedlogtables_SettingsPageTest extends CRM_Advancedlogtables_Test_AdvancedlogtablesTestCase implements TransactionalInterface {

  public function tearDown(): void {
    CRM_Core_Config::singleton()->userPermissionClass->permissions = NULL;
    CRM_Core_Session::singleton()->set('userID', NULL);
    unset($_SERVER['REQUEST_URI']);
    parent::tearDown();
  }

  /**
   * The table selection offers the tables that detailed logging would log
   * without it.
   */
  public function testTableOptions(): void {
    $this->setSettings(self::STORED_SETTINGS);

    $options = CRM_Advancedlogtables_LogTables::getTableOptions();

    $this->assertContains('civicrm_entity_tag', $options);
    $this->assertContains('civicrm_contact', $options);
    foreach (['civicrm_cache', 'civicrm_session', 'civicrm_mailing_recipients', 'civicrm_does_not_exist'] as $table) {
      $this->assertNotContains($table, $options);
    }
    // the selection still applies afterwards
    $this->assertArrayNotHasKey('civicrm_entity_tag', $this->getLogTableSpec());
  }

  public function testPage(): void {
    $this->setSettings(['advancedlogtables_negate_exclusion' => TRUE] + self::STORED_SETTINGS);
    $this->loginWithPermissions(['access CiviCRM', 'administer CiviCRM']);

    $html = $this->renderPage();

    $this->assertMatchesRegularExpression('/<option[^>]+value="civicrm_entity_tag"[^>]*selected/', $html);
    $this->assertDoesNotMatchRegularExpression('/<option[^>]+value="civicrm_contact"[^>]*selected/', $html);
    $this->assertMatchesRegularExpression('/<input[^>]+name="advancedlogtables_storage_engine_config"[^>]+value="ROW_FORMAT=DYNAMIC `PAGE_COMPRESSED`=`ON`"/', $html);
    $this->assertMatchesRegularExpression('/<input[^>]+id="advancedlogtables_negate_exclusion"[^>]+checked/', $html);
    $this->assertStringContainsString('Saving a changed selection applies it right away', $html);
  }

  /**
   * Saving with detailed logging off. With logging on, see
   * CRM_Advancedlogtables_LogTableTest::testSettingsPageAppliesSelection().
   */
  public function testSubmit(): void {
    $messages = $this->submitSettingsPage([
      'advancedlogtables_excludetables' => ['civicrm_entity_tag', 'civicrm_contact'],
      'advancedlogtables_negate_exclusion' => '1',
      'advancedlogtables_storage_engine_config' => 'ROW_FORMAT=DYNAMIC',
      'advancedlogtables_index_id' => '0',
    ]);

    $settings = \Civi::settings();
    $this->assertSame(['civicrm_entity_tag', 'civicrm_contact'], $settings->get('advancedlogtables_excludetables'));
    $this->assertTrue((bool) $settings->get('advancedlogtables_negate_exclusion'));
    $this->assertSame('ROW_FORMAT=DYNAMIC', $settings->get('advancedlogtables_storage_engine_config'));
    $this->assertFalse((bool) $settings->get('advancedlogtables_index_id'));
    $this->assertContains('Detailed logging is off. The table selection applies when it is switched on.', $messages);

    // nothing selected, toggle off: what the browser sends
    $this->submitSettingsPage(['advancedlogtables_negate_exclusion' => '']);

    $this->assertSame([], $settings->get('advancedlogtables_excludetables'));
    $this->assertFalse((bool) $settings->get('advancedlogtables_negate_exclusion'));
  }

  /**
   * Saving other settings applies nothing: the stored selection includes a
   * table the page doesn't offer and is posted in a different order.
   */
  public function testSubmitUnchangedSelection(): void {
    $this->setSettings(['advancedlogtables_excludetables' => ['civicrm_entity_tag', 'civicrm_does_not_exist', 'civicrm_acl']] + self::STORED_SETTINGS);

    $messages = $this->submitSettingsPage([
      'advancedlogtables_excludetables' => ['civicrm_acl', 'civicrm_entity_tag'],
      'advancedlogtables_negate_exclusion' => '',
      'advancedlogtables_storage_engine' => 'MyISAM',
    ]);

    $this->assertContains('Settings Saved.', $messages);
    $this->assertNotContains('Detailed logging is off. The table selection applies when it is switched on.', $messages);
  }

  public function testOtherSettingsPageKeepsSelection(): void {
    $this->setSettings(self::STORED_SETTINGS);

    $messages = $this->submitSettingsPage(['multisite_is_enabled' => '0'], 'civicrm/admin/setting/preferences/multisite');

    $this->assertContains('Settings Saved.', $messages);
    $this->assertSame(self::STORED_SETTINGS['advancedlogtables_excludetables'], \Civi::settings()->get('advancedlogtables_excludetables'));
  }

  /**
   * The page and its menu item need "administer CiviCRM"; there is no
   * permission of the extension's own.
   */
  public function testAdminAccess(): void {
    $this->assertCount(0, \Civi\Api4\Permission::get(FALSE)->addWhere('name', 'LIKE', '%advancedlogtables%')->execute());
    // the route as declared, not as stored in civicrm_menu
    $items = CRM_Core_Menu::items(TRUE);
    CRM_Core_Menu::build($items);
    $item = $items[self::SETTINGS_PAGE];

    $this->loginWithPermissions(['access CiviCRM']);
    $this->assertFalse(CRM_Core_Permission::checkMenuItem($item));
    $this->assertFalse(CRM_Core_BAO_Navigation::checkPermission($this->findNavigationItem()));

    $this->loginWithPermissions(['access CiviCRM', 'administer CiviCRM']);
    $this->assertTrue(CRM_Core_Permission::checkMenuItem($item));
    $navigationItem = $this->findNavigationItem();
    $this->assertTrue(CRM_Core_BAO_Navigation::checkPermission($navigationItem));
    $this->assertSame(['Administer', 'System Settings'], $navigationItem['parents']);
  }

  /**
   * Opens the settings page as the logged-in user and returns its HTML.
   */
  private function renderPage(): string {
    $_GET = $_REQUEST = ['q' => self::SETTINGS_PAGE, 'reset' => 1];
    $_SERVER['REQUEST_URI'] = '/' . self::SETTINGS_PAGE . '?reset=1';
    ob_start();
    try {
      CRM_Core_Invoke::invoke(explode('/', self::SETTINGS_PAGE));
    }
    finally {
      $html = ob_get_clean();
    }
    return $html;
  }

  /**
   * Logs in a new contact with the given permissions.
   */
  private function loginWithPermissions(array $permissions): void {
    $contactId = Contact::create(FALSE)
      ->addValue('contact_type', 'Individual')
      ->addValue('first_name', 'Admin')
      ->addValue('last_name', implode(', ', $permissions))
      ->execute()
      ->single()['id'];
    CRM_Core_Session::singleton()->set('userID', $contactId);
    CRM_Core_Config::singleton()->userPermissionClass->permissions = $permissions;
  }

  /**
   * The attributes of the navigation item that links to the settings page, as
   * the menu bar builds it, with the names of its parents.
   */
  private function findNavigationItem(): array {
    $menu = CRM_Core_BAO_Navigation::buildNavigationTree();
    CRM_Utils_Hook::navigationMenu($menu);
    CRM_Core_BAO_Navigation::fixNavigationMenu($menu);
    $item = $this->searchNavigation($menu, []);
    $this->assertNotNull($item, 'navigation item');
    return $item;
  }

  private function searchNavigation(array $nodes, array $parents): ?array {
    foreach ($nodes as $node) {
      if (strpos($node['attributes']['url'] ?? '', self::SETTINGS_PAGE) === 0) {
        return $node['attributes'] + ['parents' => $parents];
      }
      if (!empty($node['child'])) {
        $found = $this->searchNavigation($node['child'], array_merge($parents, [$node['attributes']['name']]));
        if ($found) {
          return $found;
        }
      }
    }
    return NULL;
  }

}
