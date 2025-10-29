<?php

namespace Drupal\Tests\responsive_branding_logo\Functional;

use Drupal\Tests\BrowserTestBase;
use Drupal\Tests\responsive_branding_logo\Kernel\ResponsiveBrandingLogoKernelTest;

/**
 * Tests the logo responsive image style configuration field.
 *
 * @group responsive_branding_logo
 */
class ThemeSettingsTest extends BrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * Modules to enable.
   *
   * @var array
   */
  protected static $modules = [
    'system',
    'responsive_image',
    'responsive_branding_logo',
  ];

  /**
   * A user with permission to administer themes.
   *
   * @var \Drupal\user\UserInterface
   */
  protected $adminUser;

  /**
   * {@inheritdoc}
   * 
   * Rebuild container to pick up schema changes.
   * Create a responsive image style for the test theme.
   * Create a user with permission to administer themes.
   */
  protected function setUp(): void {
    parent::setUp();

    // Rebuild container to pick up schema changes.
    $this->rebuildContainer();
    
    ResponsiveBrandingLogoKernelTest::createResponsiveImageStyle();
    
    // Create a user with permission to administer themes.
    $this->adminUser = $this->drupalCreateUser([
      'administer themes',
    ]);
  }

  /**
   * Submit and verify a logo_responsive_image_style change.
   */
  private function changeLogoResponsiveImageStyle(string $responsive_image_style_id) {
    $this->submitForm(
      ['logo_responsive_image_style' => $responsive_image_style_id],
      'Save configuration'
    );
    $this->drupalGet('admin/appearance/settings');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->fieldValueEquals(
      'logo_responsive_image_style', 
      $responsive_image_style_id
    );
  }

  /**
   * Verify the logo_responsive_image_style field.
   * 
   * It is a select on the Appearance settings page.
   * It has the rb_logo_style option.
   * The default value is empty.
   * Set it to rb_logo_style and verify it is saved.
   * Set it back to empty and verify it is saved.
   */
  public function testLogoResponsiveImageStyleField() {
    // Log in as a user with admin themes permission.
    $this->drupalLogin($this->adminUser);

    // Load the appearance settings page.
    $this->drupalGet('admin/appearance/settings');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->pageTextContains('Appearance');

    // Verify the logo_responsive_image_style select exists with rb_logo_style option.
    $this->assertSession()->fieldExists('logo_responsive_image_style');
    $this->assertSession()->selectExists('logo_responsive_image_style');
    $this->assertSession()->optionExists('logo_responsive_image_style', 'rb_logo_style');

    // Verify the default value is empty.
    $this->assertSession()->fieldValueEquals('logo_responsive_image_style', '');

    // Set the value to rb_logo_style and verify it is saved.
    $this->changeLogoResponsiveImageStyle('rb_logo_style');
    
    // Set the value back to empty and verify it is saved.
    $this->changeLogoResponsiveImageStyle('');
  }

}
