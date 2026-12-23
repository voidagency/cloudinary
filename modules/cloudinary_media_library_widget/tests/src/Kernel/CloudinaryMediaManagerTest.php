<?php

namespace Drupal\Tests\cloudinary_media_library_widget\Kernel;

use Drupal\cloudinary_media_annotation_test\Plugin\CloudinaryMedia\AnnotatedMedia;
use Drupal\cloudinary_media_library_widget\Plugin\CloudinaryMedia\CloudinaryFile;
use Drupal\cloudinary_media_library_widget\Plugin\CloudinaryMedia\CloudinaryImage;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Cloudinary media plugins are found by attribute and by annotation.
 *
 * Annotation-only discovery is deprecated in Drupal 11.2 and removed in 12:
 * the module's plugins use the attribute, a project's annotated plugin is
 * still found.
 *
 * @group cloudinary
 */
#[Group('cloudinary')]
#[RunTestsInSeparateProcesses]
class CloudinaryMediaManagerTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'file',
    'image',
    'field',
    'media',
    'serialization',
    'cloudinary_sdk',
    'cloudinary_stream_wrapper',
    'cloudinary_media_library_widget',
  ];

  /**
   * The module's plugins are declared with the attribute.
   */
  public function testModulePlugins(): void {
    $manager = $this->container->get('cloudinary_media_library_widget.manager.cloudinary_media');
    $definitions = $manager->getDefinitions();

    $this->assertDefinition($definitions, 'cloudinary_image', 'image', 'Cloudinary Image', CloudinaryImage::class);
    $this->assertDefinition($definitions, 'cloudinary_file', 'raw', 'Cloudinary File', CloudinaryFile::class);
    $this->assertInstanceOf(CloudinaryImage::class, $manager->createInstanceByType('image'));
  }

  /**
   * A project's plugin declared with the annotation is still found.
   *
   * @group legacy
   */
  #[IgnoreDeprecations]
  public function testAnnotatedPlugin(): void {
    // PHPUnit 11 (Drupal 11). Under PHPUnit 9 (Drupal 10), the legacy group
    // collects the deprecation.
    if (method_exists($this, 'expectUserDeprecationMessageMatches')) {
      $this->expectUserDeprecationMessageMatches('/^Using @CloudinaryMedia annotation for plugin with ID cloudinary_annotated_test is deprecated/');
    }
    $this->enableModules(['cloudinary_media_annotation_test']);
    $manager = $this->container->get('cloudinary_media_library_widget.manager.cloudinary_media');

    $this->assertDefinition($manager->getDefinitions(), 'cloudinary_annotated_test', 'annotated_test', 'Annotated test media', AnnotatedMedia::class);
    $this->assertInstanceOf(AnnotatedMedia::class, $manager->createInstanceByType('annotated_test'));
  }

  /**
   * Checks one plugin definition.
   */
  private function assertDefinition(array $definitions, string $id, string $resource_type, string $label, string $class): void {
    $this->assertArrayHasKey($id, $definitions);
    $this->assertSame($resource_type, $definitions[$id]['resource_type']);
    $this->assertInstanceOf(TranslatableMarkup::class, $definitions[$id]['label']);
    $this->assertSame($label, (string) $definitions[$id]['label']);
    $this->assertSame($class, $definitions[$id]['class']);
  }

}
