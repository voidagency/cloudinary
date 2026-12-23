<?php

namespace Drupal\cloudinary_sdk\Hook;

use Drupal\Core\Extension\Requirement\RequirementSeverity;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Drupal\cloudinary_sdk\CloudinarySdkConstantsInterface;

/**
 * Requirements for the Cloudinary SDK module.
 *
 * Drupal 11.2 and later invoke this hook; cloudinary_sdk_requirements() keeps
 * the same report for earlier versions.
 */
class CloudinarySdkRequirements {

  /**
   * Implements hook_runtime_requirements().
   */
  #[Hook('runtime_requirements')]
  public function runtime(): array {
    return static::build(RequirementSeverity::OK, RequirementSeverity::Warning, RequirementSeverity::Error);
  }

  /**
   * Builds the runtime requirements with the given severity values.
   *
   * @param mixed $ok
   *   Severity of a working SDK (enum, or REQUIREMENT_OK before 11.2).
   * @param mixed $warning
   *   Severity of missing credentials.
   * @param mixed $error
   *   Severity of a missing or outdated SDK.
   *
   * @return array
   *   The requirements, keyed by "cloudinary_sdk".
   */
  public static function build(mixed $ok, mixed $warning, mixed $error): array {
    [$status, $version, $error_message] = cloudinary_sdk_check(TRUE);
    $requirement = [
      'severity' => $ok,
      'title' => new TranslatableMarkup('Cloudinary'),
      'value' => $version,
    ];

    if ($status == CloudinarySdkConstantsInterface::CLOUDINARY_SDK_NOT_LOADED) {
      $requirement['severity'] = $error;
      $requirement['value'] = new TranslatableMarkup('Failed to load the Cloudinary SDK.');
      if ($error_message) {
        $requirement['value'] .= ' ' . $error_message;
      }
      $requirement['description'] = new TranslatableMarkup('Please make sure the Cloudinary SDK library is installed in the libraries directory.');
    }
    elseif ($status == CloudinarySdkConstantsInterface::CLOUDINARY_SDK_OLD_VERSION) {
      $requirement['severity'] = $error;
      $requirement['description'] = new TranslatableMarkup('Please make sure the Cloudinary SDK library installed is @version or greater. Current version is @current_version.', [
        '@version' => CloudinarySdkConstantsInterface::CLOUDINARY_SDK_MINIMUM_VERSION,
        '@current_version' => $version,
      ]);
    }
    elseif (empty(cloudinary_sdk_config_load())) {
      // The cloud name, API key and API secret are required.
      $requirement['severity'] = $warning;
      $url = Url::fromRoute('cloudinary_sdk.settings')->toString(TRUE)->getGeneratedUrl();
      $requirement['description'] = new TranslatableMarkup("The required cloud name, API key and API secret of Cloudinary hasn't been set. <a href=':url'>Configure</a>", [
        ':url' => $url,
      ]);
    }

    return ['cloudinary_sdk' => $requirement];
  }

}
