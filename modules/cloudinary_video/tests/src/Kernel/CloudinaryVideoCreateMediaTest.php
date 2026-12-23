<?php

namespace Drupal\Tests\cloudinary_video\Kernel;

use Drupal\cloudinary_media_library_widget\Model\Asset;
use Drupal\file\FileInterface;
use Drupal\KernelTests\KernelTestBase;
use Drupal\media\Entity\MediaType;
use Drupal\media\MediaTypeInterface;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * The video plugin fills the source field the way its media type expects.
 *
 * A media type with a file source field (video_file) gets a file entity on the
 * asset URI; a video_embed_field source gets the URI itself.
 *
 * @group cloudinary
 */
#[Group('cloudinary')]
#[RunTestsInSeparateProcesses]
class CloudinaryVideoCreateMediaTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'field',
    'file',
    'image',
    'media',
    'serialization',
    'video_embed_field',
    'video_embed_media',
    'cloudinary_sdk',
    'cloudinary_media_library_widget',
    'cloudinary_video',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('file');
    $this->installEntitySchema('media');
    $this->installSchema('file', ['file_usage']);
    $this->installConfig(['field', 'file', 'media']);
  }

  /**
   * A video_file media type gets a permanent file on the asset URI.
   */
  public function testFileSourceGetsFileEntity(): void {
    $this->createMediaType('video_file', 'remote_video_file');

    $media = $this->createMedia('remote_video_file');

    $file = $media->get('field_media_video_file')->entity;
    $this->assertInstanceOf(FileInterface::class, $file);
    $this->assertSame('cloudinary://folder/clip.mp4', $file->getFileUri());
    $this->assertSame('clip.mp4', $file->getFilename());
    $this->assertTrue($file->isPermanent());
  }

  /**
   * A video_embed_field media type keeps the asset URI as its value.
   */
  public function testEmbedSourceGetsUri(): void {
    $this->createMediaType('video_embed_field', 'embed_video');

    $media = $this->createMedia('embed_video');

    $this->assertSame('cloudinary://folder/clip.mp4', $media->get('field_media_video_embed_field')->value);
  }

  /**
   * Creates the media through the plugin used by the media library widget.
   */
  protected function createMedia(string $bundle) {
    $asset = $this->container->get('serializer')->denormalize([
      'public_id' => 'folder/clip',
      'resource_type' => 'video',
      'format' => 'mp4',
    ], Asset::class);

    /** @var \Drupal\cloudinary_media_library_widget\Plugin\CloudinaryMediaPluginInterface $plugin */
    $plugin = $this->container->get('cloudinary_media_library_widget.manager.cloudinary_media')
      ->createInstance('cloudinary_video');

    return $plugin->createMedia($asset, $bundle);
  }

  /**
   * Creates a media type with its source field.
   */
  protected function createMediaType(string $source, string $id): MediaTypeInterface {
    $media_type = MediaType::create([
      'id' => $id,
      'label' => $id,
      'source' => $source,
    ]);
    $media_type->save();
    $field = $media_type->getSource()->createSourceField($media_type);
    $field->getFieldStorageDefinition()->save();
    $field->save();
    $media_type->set('source_configuration', ['source_field' => $field->getName()])->save();

    return $media_type;
  }

}
