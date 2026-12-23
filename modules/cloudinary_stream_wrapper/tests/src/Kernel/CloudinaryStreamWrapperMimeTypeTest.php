<?php

namespace Drupal\Tests\cloudinary_stream_wrapper\Kernel;

use Drupal\cloudinary_stream_wrapper\StreamWrapper\CloudinaryStreamWrapper;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Guesses the MIME type sent to Cloudinary when a file is written.
 *
 * @group cloudinary
 */
#[Group('cloudinary')]
#[RunTestsInSeparateProcesses]
class CloudinaryStreamWrapperMimeTypeTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'cloudinary_sdk',
    'cloudinary_stream_wrapper',
  ];

  /**
   * The core MIME type guesser is used when no mapping is given.
   */
  public function testGetMimeType(): void {
    $this->assertSame('image/jpeg', CloudinaryStreamWrapper::getMimeType('cloudinary://folder/image.jpg'));
    $this->assertSame('application/pdf', CloudinaryStreamWrapper::getMimeType('cloudinary://folder/file.pdf'));
    $this->assertSame('application/octet-stream', CloudinaryStreamWrapper::getMimeType('cloudinary://folder/file'));
  }

  /**
   * An explicit mapping is still honoured.
   */
  public function testGetMimeTypeWithMapping(): void {
    $mapping = [
      'mimetypes' => ['application/x-custom'],
      'extensions' => ['custom' => 0],
    ];
    $this->assertSame('application/x-custom', CloudinaryStreamWrapper::getMimeType('cloudinary://folder/file.custom', $mapping));
  }

}
