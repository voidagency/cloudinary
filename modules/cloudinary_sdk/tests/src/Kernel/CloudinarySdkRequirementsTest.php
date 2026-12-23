<?php

namespace Drupal\Tests\cloudinary_sdk\Kernel;

use Cloudinary\Cloudinary;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * The status report shows the Cloudinary SDK state.
 *
 * Goes through the system manager, as the status report page does.
 *
 * @group cloudinary
 */
#[Group('cloudinary')]
#[RunTestsInSeparateProcesses]
class CloudinarySdkRequirementsTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'cloudinary_sdk',
  ];

  /**
   * Severity values (REQUIREMENT_* before Drupal 11.2, enum values since).
   */
  private const OK = 0;
  private const WARNING = 1;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['cloudinary_sdk']);
    // Schema version recorded as the module installer does: before Drupal
    // 11.2, the status report loads the .install file (and its
    // hook_requirements()) of the modules that have one.
    $this->container->get('update.update_hook_registry')
      ->setInstalledVersion('cloudinary_sdk', \Drupal::CORE_MINIMUM_SCHEMA_VERSION);
  }

  /**
   * Without credentials, the report warns and links to the settings form.
   */
  public function testWarnsWithoutCredentials(): void {
    $requirement = $this->cloudinaryRequirement();

    $this->assertSame(self::WARNING, $this->severity($requirement));
    $this->assertSame('Cloudinary', (string) $requirement['title']);
    $this->assertStringContainsString("hasn't been set", (string) $requirement['description']);
  }

  /**
   * With a cloud name, the report shows the SDK version without severity.
   */
  public function testOkWithCredentials(): void {
    $this->config('cloudinary_sdk.settings')
      ->set('cloudinary_sdk_cloud_name', 'demo')
      ->set('cloudinary_sdk_api_key', 'key')
      ->set('cloudinary_sdk_api_secret', 'secret')
      ->save();

    $requirement = $this->cloudinaryRequirement();

    $this->assertSame(self::OK, $this->severity($requirement));
    $this->assertSame(Cloudinary::VERSION, $requirement['value']);
    $this->assertArrayNotHasKey('description', $requirement);
  }

  /**
   * Returns the Cloudinary line of the runtime requirements.
   */
  private function cloudinaryRequirement(): array {
    $requirements = $this->container->get('system.manager')->listRequirements();
    $this->assertArrayHasKey('cloudinary_sdk', $requirements);
    return $requirements['cloudinary_sdk'];
  }

  /**
   * Returns the severity as an integer (an enum since Drupal 11.2).
   */
  private function severity(array $requirement): int {
    $severity = $requirement['severity'];
    return $severity instanceof \BackedEnum ? $severity->value : $severity;
  }

}
