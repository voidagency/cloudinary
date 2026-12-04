<?php

namespace Drupal\cloudinary_media_library_widget\Normalizer;

use Drupal\cloudinary_media_library_widget\Model\Asset;
use Drupal\cloudinary_media_library_widget\Model\Context\Custom;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;

/**
 * Denormalizes the asset data sent by the Cloudinary media library.
 *
 * The models are flat: each key of the data that matches a property of the
 * model is copied to it, the "context" key apart (its custom part becomes a
 * Custom object). The normalizer used to extend Symfony's PropertyNormalizer,
 * which is final from Symfony 7 (Drupal 11) and needs symfony/property-access,
 * not installed with Drupal core.
 */
class AssetNormalizer implements DenormalizerInterface {

  /**
   * Classes denormalized by this normalizer.
   */
  private const SUPPORTED = [Asset::class, Custom::class];

  /**
   * {@inheritdoc}
   */
  public function supportsDenormalization(mixed $data, string $type, ?string $format = NULL, array $context = []): bool {
    return is_array($data) && in_array($type, self::SUPPORTED, TRUE);
  }

  /**
   * {@inheritdoc}
   */
  public function getSupportedTypes(?string $format): array {
    return array_fill_keys(self::SUPPORTED, TRUE);
  }

  /**
   * {@inheritdoc}
   */
  public function denormalize(mixed $data, string $type, ?string $format = NULL, array $context = []): mixed {
    $object = new $type();
    $set = \Closure::bind(function (string $property, $value): void {
      $this->{$property} = $value;
    }, $object, $type);
    foreach ($data as $property => $value) {
      if ($property !== 'context' && property_exists($type, $property)) {
        $set($property, $value);
      }
    }

    if ($object instanceof Asset && isset($data['context']['custom']) && is_array($data['context']['custom'])) {
      $object->setDenormalizedCustom($this->denormalize($data['context']['custom'], Custom::class, $format, $context));
    }

    return $object;
  }

}
