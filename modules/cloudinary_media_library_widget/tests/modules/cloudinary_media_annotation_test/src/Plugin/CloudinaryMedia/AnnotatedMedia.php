<?php

namespace Drupal\cloudinary_media_annotation_test\Plugin\CloudinaryMedia;

use Drupal\cloudinary_media_library_widget\Model\Asset;
use Drupal\cloudinary_media_library_widget\Plugin\CloudinaryMediaBase;
use Drupal\cloudinary_media_library_widget\Plugin\CloudinaryMediaPluginInterface;
use Drupal\media\MediaInterface;

/**
 * A plugin of a project still declared with the annotation.
 *
 * @CloudinaryMedia(
 *   id = "cloudinary_annotated_test",
 *   label = @Translation("Annotated test media"),
 *   resource_type = "annotated_test"
 * )
 */
class AnnotatedMedia extends CloudinaryMediaBase implements CloudinaryMediaPluginInterface {

  /**
   * {@inheritdoc}
   */
  public function findMedia(Asset $asset, string $bundle): ?MediaInterface {
    return NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function createMedia(Asset $asset, string $bundle): MediaInterface {
    throw new \LogicException('Not used.');
  }

}
