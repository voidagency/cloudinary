<?php

namespace Drupal\cloudinary_video\Plugin\CloudinaryMedia;

use Drupal\cloudinary_media_library_widget\Attribute\CloudinaryMedia;
use Drupal\cloudinary_media_library_widget\Model\Asset;
use Drupal\cloudinary_media_library_widget\Plugin\CloudinaryMediaBase;
use Drupal\cloudinary_media_library_widget\Plugin\CloudinaryMediaPluginInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\file\FileInterface;
use Drupal\media\MediaInterface;

/**
 * Defines a Cloudinary video plugin.
 */
#[CloudinaryMedia(
  id: 'cloudinary_video',
  label: new TranslatableMarkup('Cloudinary Video'),
  resource_type: 'video',
)]
class CloudinaryVideo extends CloudinaryMediaBase implements CloudinaryMediaPluginInterface {

  /**
   * {@inheritdoc}
   */
  public function findMedia(Asset $asset, string $bundle): ?MediaInterface {
    /** @var \Drupal\media\MediaInterface[] $entities */
    $entities = $this->entityTypeManager
      ->getStorage('media')
      ->loadByProperties([
        'name' => $asset->getPublicId(),
        'bundle' => $bundle,
      ]);

    $media = current($entities);

    return ($media instanceof MediaInterface) ? $media : NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function createMedia(Asset $asset, string $bundle, ?FileInterface $file = NULL): MediaInterface {
    if ($media = $this->findMedia($asset, $bundle)) {
      return $media;
    }

    $field_name = $this->getMediaSourceFieldName($bundle);
    $media_data = [
      'bundle' => $bundle,
      'name' => $asset->getPublicId(),
      $field_name => $this->getSourceFieldValue($asset, $bundle),
    ];

    /** @var \Drupal\media\MediaInterface $media */
    $media = $this->entityTypeManager->getStorage('media')->create($media_data);
    $media->save();

    return $media;
  }

  /**
   * Builds the source field value of the media for the asset.
   *
   * A media type whose source field is a file field (video_file source, as
   * in the Vactory profile) takes a file entity on the asset URI. Any other
   * source field (video_embed_field) takes the asset URI.
   *
   * @param \Drupal\cloudinary_media_library_widget\Model\Asset $asset
   *   Cloudinary asset.
   * @param string $bundle
   *   The media bundle name.
   *
   * @return string|int
   *   The file ID or the asset URI.
   */
  protected function getSourceFieldValue(Asset $asset, string $bundle) {
    $uri = $asset->getAssetUri($asset);

    /** @var \Drupal\media\MediaTypeInterface $media_type */
    $media_type = $this->entityTypeManager->getStorage('media_type')->load($bundle);
    $definition = $media_type->getSource()->getSourceFieldDefinition($media_type);
    if ($definition->getSetting('target_type') !== 'file') {
      return $uri;
    }

    /** @var \Drupal\file\FileInterface $file */
    $file = $this->entityTypeManager->getStorage('file')->create([
      'uid' => \Drupal::currentUser()->id(),
      'filename' => basename(explode('://', $uri)[1]),
      'uri' => $uri,
      'status' => 1,
    ]);
    $file->save();

    return $file->id();
  }

}
