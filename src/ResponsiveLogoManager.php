<?php

namespace Drupal\responsive_branding_logo;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\StreamWrapper\StreamWrapperManagerInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;

/**
 * Builds a responsive image render array for the branding block logo.
 */
class ResponsiveLogoManager {
  use StringTranslationTrait;

  public function __construct(
    protected ModuleHandlerInterface $moduleHandler,
    protected ConfigFactoryInterface $configFactory,
    protected StreamWrapperManagerInterface $streamWrapperManager,
  ) {
  }

  /**
   * Whether the responsive image integration can run.
   * 
   * @return bool
   *   TRUE if the responsive image integration can run, FALSE otherwise.
   */
  public function canBeResponsive(): bool {
    if (!$this->moduleHandler->moduleExists('responsive_image')) {
      return FALSE;
    }
    $style = $this->getConfiguredStyle();
    $logoUri = $this->getLogoUri();
    return !empty($style) && !empty($logoUri) && $this->streamWrapperManager->isValidUri($logoUri);
  }

  /**
   * Returns the configured responsive image style machine name (theme setting).
   *
   * @return string|null
   *   The theme responsive image style machine name, or NULL if unset.
   */
  public function getConfiguredStyle(): ?string {
    // theme_get_setting() already resolves per-active theme overrides.
    $style = theme_get_setting('logo_responsive_image_style');
    return is_string($style) && $style !== '' ? $style : NULL;
  }

  /**
   * Returns the active theme’s uploaded logo URI (e.g. public://logo.png), if any.
   *
   * @return string|null
   *   The uploaded logo URI, or NULL if unset.
   */
  public function getLogoUri(): ?string {
    // Only set for uploaded logos.
    $uri = theme_get_setting('logo.path');
    return is_string($uri) && $uri !== '' ? $uri : NULL;
  }

  /**
   * Returns a render array for a responsive image logo, or NULL if not possible.
   *
   * @return array|null
   *   The responsive image logo render array, or NULL if not possible.
   */
  public function buildResponsiveLogoRenderArray(): ?array {
    if (!$this->canBeResponsive()) {
      return NULL;
    }

    $logoUri     = $this->getLogoUri();
    $imageObject = \Drupal::service('image.factory')->get($logoUri);
    if (!$imageObject->isValid()) {
      return NULL;
    }

    $responsiveImageStyle = $this->getConfiguredStyle();

    // A reasonable alt: site name or a generic label.
    $altText = $this->configFactory->get('system.site')->get('name') ?: $this->t('Site logo');

    $logoResponsiveImageRenderArray = [
      '#theme' => 'responsive_image',
      '#width' => 80,
      '#height' => 80,
      '#responsive_image_style_id' => $responsiveImageStyle,
      '#uri' => $logoUri,
      '#attributes' => [
        'class' => ['brand__logo', 'brand__logo--responsive', 'jason-test'],
        'alt' => $altText,
      ],
    ];
    // Add the file entity to the cache dependencies so that the cache
    // is cleared when the logo is updated.
    $renderer = \Drupal::service('renderer');
    $renderer->addCacheableDependency($logoResponsiveImageRenderArray, $imageObject);

    return $logoResponsiveImageRenderArray;
  }

}
