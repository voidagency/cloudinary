<?php

namespace Drupal\Tests\cloudinary_stream_wrapper\Kernel;

use Cloudinary\Configuration\Configuration;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Native PHP access to cloudinary:// outside an HTTP request (Drush, cron).
 *
 * PHP builds the stream wrapper itself (no service container), so these tests
 * go through a native call: file_exists() on an image style path without a
 * source scheme, which the wrapper answers without calling Cloudinary.
 *
 * @group cloudinary
 */
#[Group('cloudinary')]
#[RunTestsInSeparateProcesses]
class CloudinaryStreamWrapperNativeTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'cloudinary_sdk',
    'cloudinary_stream_wrapper',
  ];

  /**
   * URI answered by the wrapper without any call to Cloudinary.
   */
  private const OFFLINE_URI = 'cloudinary://styles/thumbnail';

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    // Outside an HTTP request, cloudinary_sdk never configures the SDK: its
    // singleton is empty (or built empty by an earlier caller).
    $this->resetSdk();
    Configuration::instance();
  }

  /**
   * {@inheritdoc}
   */
  protected function tearDown(): void {
    $this->resetSdk();
    parent::tearDown();
  }

  /**
   * Opening the wrapper configures the SDK from cloudinary_sdk.settings.
   */
  public function testNativeAccessConfiguresSdk(): void {
    $this->config('cloudinary_sdk.settings')
      ->set('cloudinary_sdk_cloud_name', 'test-cloud')
      ->set('cloudinary_sdk_api_key', '123456')
      ->set('cloudinary_sdk_api_secret', 'test-secret')
      ->save();

    $this->assertFalse(file_exists(self::OFFLINE_URI));

    $cloud = Configuration::instance()->cloud;
    $this->assertSame('test-cloud', $cloud->cloudName);
    $this->assertSame('123456', $cloud->apiKey);
  }

  /**
   * Without settings, opening the wrapper raises no error.
   */
  public function testNativeAccessWithoutSettings(): void {
    $this->assertFalse(file_exists(self::OFFLINE_URI));
    $this->assertEmpty(Configuration::instance()->cloud->cloudName);
  }

  /**
   * PHP sets the wrapper's $context without a dynamic property deprecation.
   */
  public function testNativeAccessHasNoDynamicPropertyDeprecation(): void {
    $deprecations = [];
    set_error_handler(function (int $errno, string $message) use (&$deprecations): bool {
      $deprecations[] = $message;
      return TRUE;
    }, E_DEPRECATED | E_USER_DEPRECATED);
    try {
      file_exists(self::OFFLINE_URI);
    }
    finally {
      restore_error_handler();
    }
    $this->assertSame([], $deprecations);
  }

  /**
   * Empties the SDK configuration singleton.
   */
  private function resetSdk(): void {
    $property = new \ReflectionProperty(Configuration::class, 'instance');
    $property->setValue(NULL, NULL);
  }

}
