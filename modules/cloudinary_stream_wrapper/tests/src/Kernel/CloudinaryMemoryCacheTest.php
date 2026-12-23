<?php

namespace Drupal\Tests\cloudinary_stream_wrapper\Kernel;

use Drupal\image\Entity\ImageStyle;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * The info hooks of the module run once per request (memory cache bins).
 *
 * The storages, the effects and the transformations of an image style were
 * kept with drupal_static(), deprecated in drupal:11.5.0; they are kept now in
 * a memory cache bin of their module (Redmine #73045).
 *
 * @group cloudinary
 */
#[Group('cloudinary')]
#[RunTestsInSeparateProcesses]
class CloudinaryMemoryCacheTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'image',
    'cloudinary_sdk',
    'cloudinary_stream_wrapper',
    'cloudinary_storage',
    'cloudinary_memory_cache_test',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $GLOBALS['cloudinary_memory_cache_test_calls'] = [
      'storage' => 0,
      'transformation' => 0,
      'scale' => 0,
    ];
  }

  /**
   * Storages: invalid classes dropped, hook invoked once, bin kept.
   */
  public function testStorageInfo(): void {
    $expected = ['test_storage' => ['class' => 'Drupal\Core\Session\AnonymousUserSession']];
    $this->assertSame($expected, cloudinary_storage_info());
    $this->assertSame($expected, cloudinary_storage_info());
    $this->assertSame(1, $GLOBALS['cloudinary_memory_cache_test_calls']['storage']);

    $cached = $this->container->get('cache.cloudinary_storage_memory')
      ->get('cloudinary_storage_info');
    $this->assertSame($expected, $cached->data);

    // Emptying the bin (cache rebuild) invokes the hook again.
    $this->container->get('cache.cloudinary_storage_memory')->deleteAll();
    $this->assertSame($expected, cloudinary_storage_info());
    $this->assertSame(2, $GLOBALS['cloudinary_memory_cache_test_calls']['storage']);
  }

  /**
   * Transformations of an image style: computed once per style.
   */
  public function testTransformation(): void {
    $style = ImageStyle::create(['name' => 'cloudinary_test', 'label' => 'Test']);
    $style->addImageEffect([
      'id' => 'image_scale',
      'weight' => 0,
      'data' => ['width' => 120, 'height' => NULL, 'upscale' => FALSE],
    ]);
    $style->save();

    $info = cloudinary_stream_wrapper_transformation_info();
    $this->assertSame(['image_scale'], array_keys($info));

    $expected = ['width' => 120, 'crop' => 'scale'];
    $resource = ['public_id' => 'sample'];
    $this->assertSame($expected, cloudinary_stream_wrapper_transformation('cloudinary_test', $resource));
    $this->assertSame($expected, cloudinary_stream_wrapper_transformation('cloudinary_test', $resource));

    $calls = $GLOBALS['cloudinary_memory_cache_test_calls'];
    $this->assertSame(1, $calls['transformation']);
    $this->assertSame(1, $calls['scale']);

    $bin = $this->container->get('cache.cloudinary_stream_wrapper_memory');
    $this->assertSame(['cloudinary_test' => $expected], $bin->get('cloudinary_stream_wrapper_transformation')->data);
    $this->assertSame($info, $bin->get('cloudinary_stream_wrapper_transformation_info')->data);
  }

}
