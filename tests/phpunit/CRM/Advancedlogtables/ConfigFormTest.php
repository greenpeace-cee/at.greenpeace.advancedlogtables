<?php

use Civi\Api4\Contact;
use Civi\Test\FormTrait;
use Civi\Test\FormWrapper;
use Civi\Test\TransactionalInterface;

/**
 * The settings form for the table exclusion, its route and navigation item.
 *
 * @group headless
 */
class CRM_Advancedlogtables_ConfigFormTest extends CRM_Advancedlogtables_Test_AdvancedlogtablesTestCase implements TransactionalInterface {

  use FormTrait;

  private const PATH = 'civicrm/admin/advancedlogtables/config';

  public function tearDown(): void {
    CRM_Core_Config::singleton()->userPermissionClass->permissions = NULL;
    CRM_Core_Session::singleton()->set('userID', NULL);
    parent::tearDown();
  }

  public function testTableOptions(): void {
    $form = $this->getForm($this->getTestForm(CRM_Advancedlogtables_Form_Config::class, [])->processForm(FormWrapper::BUILT));

    $options = array_column(array_column($form->getElement('excludedtables')->_options, 'attr'), 'value');
    $this->assertContains('civicrm_entity_tag', $options);
    $this->assertContains('civicrm_contact', $options);
    foreach (['civicrm_cache', 'civicrm_menu', 'civicrm_queue_item', 'civicrm_mailing_event_queue', 'civicrm_subscription_history'] as $table) {
      $this->assertNotContains($table, $options);
    }
  }

  public function testSubmit(): void {
    $this->getTestForm(CRM_Advancedlogtables_Form_Config::class, [
      'excludedtables' => ['civicrm_entity_tag', 'civicrm_contact'],
      'negateexclusion' => '1',
    ])->processForm();

    $this->assertSame(['civicrm_entity_tag', 'civicrm_contact'], \Civi::settings()->get('advancedlogtables_excludetables'));
    $this->assertEquals(1, \Civi::settings()->get('advancedlogtables_negate_exclusion'));

    $this->getTestForm(CRM_Advancedlogtables_Form_Config::class, [
      'excludedtables' => ['civicrm_entity_tag'],
    ])->processForm();

    $this->assertSame(['civicrm_entity_tag'], \Civi::settings()->get('advancedlogtables_excludetables'));
    $this->assertEquals(0, \Civi::settings()->get('advancedlogtables_negate_exclusion'));

    $this->getTestForm(CRM_Advancedlogtables_Form_Config::class, [])->processForm();

    $this->assertEmpty(\Civi::settings()->get('advancedlogtables_excludetables'));
  }

  public static function negateProvider(): array {
    return [
      'exclude' => ['0', FALSE],
      'include' => ['1', TRUE],
    ];
  }

  /**
   * The form shows the stored settings.
   *
   * @dataProvider negateProvider
   */
  public function testTemplate(string $negate, bool $checked): void {
    $this->setSettings(['advancedlogtables_negate_exclusion' => $negate] + self::STORED_SETTINGS);
    $controller = new CRM_Core_Controller_Simple(CRM_Advancedlogtables_Form_Config::class, NULL);
    $controller->setEmbedded(TRUE);
    $controller->run();

    $html = CRM_Core_Smarty::singleton()->fetch('CRM/Advancedlogtables/Form/Config.tpl');

    $this->assertMatchesRegularExpression('/<option[^>]+value="civicrm_entity_tag"[^>]*selected/', $html);
    $this->assertDoesNotMatchRegularExpression('/<option[^>]+value="civicrm_contact"[^>]*selected/', $html);
    preg_match('/<input[^>]+id="negateexclusion"[^>]*>/', $html, $checkbox);
    $this->assertNotEmpty($checkbox);
    $this->assertSame($checked, strpos($checkbox[0], 'checked') !== FALSE);
    // labels the script switches between
    $this->assertStringContainsString('Tables to <strong>exclude</strong> from logging', $html);
    $this->assertStringContainsString('Tables to <strong>include</strong> in logging', $html);
  }

  public function testAdminAccess(): void {
    // the route as declared in the XML, not as stored in civicrm_menu
    $items = CRM_Core_Menu::items(TRUE);
    CRM_Core_Menu::build($items);
    $item = $items[self::PATH];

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
   * The form object of a FormWrapper.
   */
  private function getForm(FormWrapper $wrapper): CRM_Advancedlogtables_Form_Config {
    return \Closure::bind(fn() => $this->form, $wrapper, FormWrapper::class)();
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
   * The attributes of the navigation item that links to the form, as the menu
   * bar builds it, with the names of its parents.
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
      if (strpos($node['attributes']['url'] ?? '', self::PATH) === 0) {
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
