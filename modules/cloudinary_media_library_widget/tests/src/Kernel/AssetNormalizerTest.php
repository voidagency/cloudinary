<?php

namespace Drupal\Tests\cloudinary_media_library_widget\Kernel;

use Drupal\cloudinary_media_library_widget\Model\Asset;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\Serializer\Exception\ExceptionInterface;

/**
 * The asset normalizer only takes the Cloudinary media library models.
 *
 * Registered with the "normalizer" tag and no priority, it used to support
 * every denormalization, so the serializer chose it for any type (JSON:API
 * user registration answered 500).
 *
 * @group cloudinary
 */
#[Group('cloudinary')]
#[RunTestsInSeparateProcesses]
class AssetNormalizerTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'serialization',
    'cloudinary_media_library_widget',
  ];

  /**
   * The asset model is denormalized by the module's normalizer.
   */
  public function testDenormalizesAsset(): void {
    $asset = $this->container->get('serializer')
      ->denormalize(['public_id' => 'folder/image'], Asset::class);
    $this->assertInstanceOf(Asset::class, $asset);
  }

  /**
   * Another type is not taken by the module's normalizer.
   */
  public function testOtherTypeIsNotTaken(): void {
    $this->expectException(ExceptionInterface::class);
    $this->container->get('serializer')->denormalize(['name' => 'x'], \ArrayObject::class);
  }

}
