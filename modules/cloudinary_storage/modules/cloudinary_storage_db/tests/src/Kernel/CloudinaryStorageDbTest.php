<?php

namespace Drupal\Tests\cloudinary_storage_db\Kernel;

use Drupal\cloudinary_storage_db\CloudinaryStorageDb;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Saves, updates, loads and deletes resources in the database storage.
 *
 * @group cloudinary
 */
#[Group('cloudinary')]
#[RunTestsInSeparateProcesses]
class CloudinaryStorageDbTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'cloudinary_sdk',
    'cloudinary_stream_wrapper',
    'cloudinary_storage',
    'cloudinary_storage_db',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installSchema('cloudinary_storage_db', ['cloudinary_storage']);
  }

  /**
   * A resource is inserted, then updated in place by the merge query.
   */
  public function testSaveUpdateLoadDelete(): void {
    $resource = [
      'public_id' => 'folder/image',
      'format' => 'jpg',
      'mode' => CLOUDINARY_STREAM_WRAPPER_FILE,
      'bytes' => 100,
    ];
    $storage = new CloudinaryStorageDb($resource);
    $this->assertSame(['folder', 'image.jpg'], $storage->resourceUpdate());

    $resource['bytes'] = 200;
    (new CloudinaryStorageDb($resource))->resourceUpdate();

    $rows = \Drupal::database()->select('cloudinary_storage', 'cs')
      ->fields('cs', ['public_id', 'mode'])
      ->execute()
      ->fetchAll();
    $this->assertCount(1, $rows);
    $this->assertSame('folder/image', $rows[0]->public_id);
    $this->assertEquals(CLOUDINARY_STREAM_WRAPPER_FILE, $rows[0]->mode);

    $loaded = new CloudinaryStorageDb('folder/image', FALSE);
    $this->assertSame(200, $loaded->getResource()['bytes']);

    $loaded->resourceUpdate(FALSE);
    $this->assertSame([], (new CloudinaryStorageDb('folder/image', FALSE))->getResource());
  }

  /**
   * Uninstalling the module removes the stored resources with their table.
   *
   * Drupal 8+ never calls hook_disable(): the stored data goes with the
   * schema of the module on uninstall.
   */
  public function testUninstallRemovesStoredResources(): void {
    (new CloudinaryStorageDb([
      'public_id' => 'folder/image',
      'format' => 'jpg',
      'mode' => CLOUDINARY_STREAM_WRAPPER_FILE,
    ]))->resourceUpdate();
    $this->assertTrue(\Drupal::database()->schema()->tableExists('cloudinary_storage'));

    $this->container->get('module_installer')->uninstall(['cloudinary_storage_db']);

    $this->assertFalse(\Drupal::database()->schema()->tableExists('cloudinary_storage'));
  }

}
