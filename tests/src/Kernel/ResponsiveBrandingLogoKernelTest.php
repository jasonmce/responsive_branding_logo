<?php

declare(strict_types=1);

namespace Drupal\Tests\responsive_branding_logo\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\image\Entity\ImageStyle;
use Drupal\responsive_image\Entity\ResponsiveImageStyle;
use Drupal\Core\File\FileSystemInterface;
use Drupal\Core\File\FileExists;

/**
 * Kernel test to verify responsive logo renders as a <picture>.
 *
 * @group responsive_branding_logo
 */
class ResponsiveBrandingLogoKernelTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'file',
    'image',
    'breakpoint',
    'responsive_image',
    'block',
    'responsive_branding_logo',
  ];

  /**
   * Creates a responsive image style for the test theme.
   * 
   * Creates two image styles and a responsive image style that maps the theme
   * breakpoint to image style.
   */
  public static function createResponsiveImageStyle(): void {
      // Create a minimal image style used by the responsive image mapping.
    if (!ImageStyle::load('rb_logo_scale')) {
      ImageStyle::create([
        'name' => 'rb_logo_scale',
        'label' => 'RB Logo Scale',
      ])->save();
    }
    if (!ImageStyle::load('rb_logo_scale2')) {
      ImageStyle::create([
        'name' => 'rb_logo_scale2',
        'label' => 'RB Logo Scale 2',
      ])->save();
    }

    // Create a responsive image style that maps the theme breakpoint to image style.
    if (!ResponsiveImageStyle::load('rb_logo_style')) {
      $responsive = ResponsiveImageStyle::create([
        'id' => 'rb_logo_style',
        'label' => 'RB Logo Style',
        'breakpoint_group' => 'responsive_branding_logo_test_theme',
        'fallback_image_style' => 'rb_logo_scale',
        'image_style_mappings' => [
          [
            'image_mapping_type' => 'sizes',
            'breakpoint_id' => 'responsive_branding_logo_test_theme.mobile',
            'multiplier' => '1x',
            'image_mapping' => [
              'sizes' => '50vw',
              'sizes_image_styles' => ['rb_logo_scale'],
            ],
          ],
          [
            'image_mapping_type' => 'sizes',
            'breakpoint_id' => 'responsive_branding_logo_test_theme.tablet',
            'multiplier' => '2x',
            'image_mapping' => [
              'sizes' => '75vw',
              'sizes_image_styles' => ['rb_logo_scale2'],
            ],
          ],
        ],
      ]);
      $responsive->save();
    }
  
  }

  /**
   * Installs and sets the test theme as default.
   */
  private function useTestTheme(): void {
    $theme = 'responsive_branding_logo_test_theme';
    \Drupal::service('theme_installer')->install([$theme]);
    $this->config('system.theme')
      ->set('default', $theme)
      ->save();
  }  
  
  /**
   * Creates a test logo file.
   * 
   * Creates a tiny 1x1 transparent PNG to public files as the theme logo.
   * 
   * @return string
   *   The URI of the test logo file.
   */
  private function createTestLogoFile(): string {
    // Ensure the public stream wrapper directory exists and is writable.
    /** @var \Drupal\Core\File\FileSystemInterface $fs */
    $fs = \Drupal::service('file_system');
    $public = 'public://';
    $fs->prepareDirectory($public, FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS);

    // Write a tiny 1x1 transparent PNG to public files as the theme logo.
    $data = base64_decode(
      'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAObZtH8AAAAASUVORK5CYII='
    );
    return $fs->saveData($data, 'public://rb-test-logo.png', FileExists::Replace); 
  }

  /**
   * Sets the test theme settings.
   * 
   * Creates a logo file, set the test theme settings, ensure the active
   * theme is recalculated, and clear all caches so we use the new settings.
   */
  private function setThemeSettings(): void {
    $logo_uri = $this->createTestLogoFile();

    // Set theme settings: uploaded logo path and responsive image style.
    $this->config('responsive_branding_logo_test_theme.settings')
      ->set('logo', ['use_default' => FALSE, 'path' => $logo_uri])
      ->set('logo.path', $logo_uri)
      ->set('logo_responsive_image_style', 'rb_logo_style')
      ->save();
    // Ensure theme settings and templates are re-discovered after saving.
    \Drupal::service('theme.manager')->resetActiveTheme();
    \Drupal::service('theme.registry')->reset();
    \Drupal::service('twig')->invalidate();    
  }

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    // Install default config for required modules.
    $this->installConfig([
      'system',
      'file',
      'image',
      'breakpoint',
      'responsive_image',
      'responsive_branding_logo',
    ]);

    $this->useTestTheme();

    // Ensure site name is set for alt text fallback.
    $this->config('system.site')
      ->set('name', 'Site Name')
      ->save();

    $this->createResponsiveImageStyle();

    $this->setThemeSettings();

  }

  public function testBrandingBlockRendersPicture(): void {
    // Render the system branding block via a placed Block config entity so
    // that the block theme wrapper and preprocess hooks run.
    \Drupal::service('cache.render')->deleteAll();
    $theme = 'responsive_branding_logo_test_theme';
    /** @var \Drupal\block\BlockInterface $block */
    $block = \Drupal\block\Entity\Block::create([
      'id' => 'test_branding',
      'theme' => $theme,
      'plugin' => 'system_branding_block',
      'region' => 'content',
      'status' => 1,
      'visibility' => [],
      'settings' => [
        'label' => 'Branding',
        'provider' => 'system',
        'label_display' => 0,
      ],
    ]);
    $block->save();

    // Ensure the active theme is explicitly set to the test theme at render time.
    $active = \Drupal::service('theme.initialization')->getActiveThemeByName($theme);
    \Drupal::service('theme.manager')->setActiveTheme($active);

    $build = \Drupal::entityTypeManager()->getViewBuilder('block')->view($block);
    $html = (string) \Drupal::service('renderer')->renderRoot($build);

    // Expect a <picture> element from the responsive_image theme.
    // Also verify our test template was used by checking its static markers.
    $this->assertStringContainsString('before', $html);
    $this->assertStringContainsString('after', $html);
    $this->assertStringContainsString('<picture', $html);
    $this->assertStringContainsString('brand__logo--responsive', $html);
  }

}
