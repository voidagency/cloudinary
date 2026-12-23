<?php

namespace Drupal\Tests\cloudinary_video\Unit;

use Drupal\cloudinary_video\Plugin\video_embed_field\Provider\Cloudinary;
use Drupal\Tests\UnitTestCase;
use Drupal\video_embed_field\ProviderPluginInterface;
use PHPUnit\Framework\Attributes\Group;

/**
 * The Cloudinary provider loads with the installed video_embed_field.
 *
 * Its renderEmbedCode() must accept the parameters of the interface
 * (video_embed_field added $title_format and $use_title_fallback): with fewer
 * parameters, PHP stops on a fatal error as soon as the class is loaded.
 *
 * @group cloudinary
 */
#[Group('cloudinary')]
class CloudinaryProviderTest extends UnitTestCase {

  /**
   * The provider's signature matches the interface's.
   */
  public function testRenderEmbedCodeMatchesInterface(): void {
    $this->assertTrue(is_subclass_of(Cloudinary::class, ProviderPluginInterface::class));

    $interface = new \ReflectionMethod(ProviderPluginInterface::class, 'renderEmbedCode');
    $provider = new \ReflectionMethod(Cloudinary::class, 'renderEmbedCode');
    $this->assertSame($interface->getNumberOfParameters(), $provider->getNumberOfParameters());
  }

}
