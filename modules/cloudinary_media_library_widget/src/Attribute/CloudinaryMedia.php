<?php

namespace Drupal\cloudinary_media_library_widget\Attribute;

use Drupal\Component\Plugin\Attribute\Plugin;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Defines a CloudinaryMedia attribute.
 *
 * Plugin namespace: Plugin\CloudinaryMedia.
 *
 * Plugins declared with the @CloudinaryMedia annotation are still discovered.
 *
 * @see \Drupal\cloudinary_media_library_widget\CloudinaryMediaManager
 * @see \Drupal\cloudinary_media_library_widget\Plugin\CloudinaryMediaPluginInterface
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
class CloudinaryMedia extends Plugin {

  /**
   * Constructs a CloudinaryMedia attribute.
   *
   * @param string $id
   *   The plugin ID.
   * @param \Drupal\Core\StringTranslation\TranslatableMarkup $label
   *   The human-readable name of the plugin.
   * @param string $resource_type
   *   The asset type from Cloudinary (image, video, raw).
   * @param class-string|null $deriver
   *   (optional) The deriver class.
   */
  public function __construct(
    public readonly string $id,
    public readonly TranslatableMarkup $label,
    public readonly string $resource_type,
    public readonly ?string $deriver = NULL,
  ) {}

}
