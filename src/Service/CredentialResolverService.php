<?php

declare(strict_types=1);

namespace Drupal\book_audio_pipeline\Service;

use Drupal\Core\Config\ConfigFactoryInterface;

/**
 * Resolves API key from module config (typically settings.php override).
 */
final class CredentialResolverService {

  public function __construct(
    protected ConfigFactoryInterface $configFactory,
  ) {}

  /**
   * Gets the API key.
   */
  public function resolve(): string {
    $config = $this->configFactory->get('book_audio_pipeline.settings');
    return trim((string) ($config->get('generic_api_key') ?? ''));
  }

}
