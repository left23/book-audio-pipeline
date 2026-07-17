<?php

declare(strict_types=1);

namespace Drupal\book_audio_pipeline\Transcriber;

use Drupal\Core\Config\ConfigFactoryInterface;
use GuzzleHttp\ClientInterface;
use Psr\Log\LoggerInterface;

/**
 * Generic HTTP transcription adapter.
 *
 * Works out-of-the-box with Deepgram and any compatible API. Configure via
 * book_audio_pipeline.settings:
 *
 *   generic_endpoint        Full URL (query string added via generic_query_params)
 *   generic_auth_header     HTTP header name            default: Authorization
 *   generic_auth_prefix     Text before key value       default: Token
 *   generic_api_key         API key from settings override
 *   generic_response_path   Dot-notation JSON path to transcript text
 *                           Deepgram default: results.channels.0.alternatives.0.transcript
 *   generic_request_type    "body" (binary POST) or "multipart"   default: body
 *   generic_content_type    MIME type for body requests            default: audio/wav
 *   generic_query_params    Optional query string appended to endpoint
 *                           e.g. model=nova-2&language=en
 */
final class GenericTranscriber implements TranscriberInterface {

  public function __construct(
    protected ClientInterface $httpClient,
    protected ConfigFactoryInterface $configFactory,
    protected LoggerInterface $logger,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function transcribe(string $audioFilePath): string {
    $config = $this->configFactory->get('book_audio_pipeline.settings');

    $endpoint = trim((string) ($config->get('generic_endpoint') ?? ''));
    if ($endpoint === '') {
      throw new \RuntimeException('Generic transcriber: generic_endpoint is not configured.');
    }

    $query_params = trim((string) ($config->get('generic_query_params') ?? ''));
    if ($query_params !== '') {
      $endpoint .= (str_contains($endpoint, '?') ? '&' : '?') . ltrim($query_params, '?&');
    }

    $api_key = trim((string) ($config->get('generic_api_key') ?? ''));
    if ($api_key === '') {
      throw new \RuntimeException('Generic transcriber: API key is missing (set generic_api_key via settings.php or env-backed override).');
    }

    $auth_header = trim((string) ($config->get('generic_auth_header') ?? 'Authorization'));
    $auth_prefix = trim((string) ($config->get('generic_auth_prefix') ?? 'Token'));
    $auth_value  = $auth_prefix !== '' ? ($auth_prefix . ' ' . $api_key) : $api_key;

    $response_path  = trim((string) ($config->get('generic_response_path') ?? 'results.channels.0.alternatives.0.transcript'));
    $request_type   = trim((string) ($config->get('generic_request_type') ?? 'body'));
    $content_type   = trim((string) ($config->get('generic_content_type') ?? 'audio/wav'));

    if ($request_type === 'multipart') {
      $response = $this->httpClient->request('POST', $endpoint, [
        'headers' => [$auth_header => $auth_value],
        'multipart' => [
          [
            'name'     => 'file',
            'contents' => fopen($audioFilePath, 'rb'),
            'filename' => basename($audioFilePath),
          ],
        ],
        'timeout' => 120,
      ]);
    }
    else {
      // Default: stream raw binary body (Deepgram and similar APIs).
      $audio_contents = file_get_contents($audioFilePath);
      if ($audio_contents === FALSE) {
        throw new \RuntimeException('Generic transcriber: unable to read audio file.');
      }

      $response = $this->httpClient->request('POST', $endpoint, [
        'headers' => [
          $auth_header   => $auth_value,
          'Content-Type' => $content_type,
        ],
        'body'    => $audio_contents,
        'timeout' => 120,
      ]);
    }

    $payload = json_decode((string) $response->getBody(), TRUE);
    if (!is_array($payload)) {
      return '';
    }

    return $response_path !== '' ? $this->extractPath($payload, $response_path) : '';
  }

  /**
   * Extracts a value from a nested array using a dot-notation path.
   *
   * Integer-like keys (e.g. "0") are treated as array indices.
   */
  private function extractPath(array $data, string $path): string {
    $current = $data;
    foreach (explode('.', $path) as $key) {
      if (!is_array($current) || !array_key_exists($key, $current)) {
        return '';
      }
      $current = $current[$key];
    }

    return is_string($current) ? $current : (string) ($current ?? '');
  }

}
