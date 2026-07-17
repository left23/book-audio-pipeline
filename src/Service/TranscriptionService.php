<?php

declare(strict_types=1);

namespace Drupal\book_audio_pipeline\Service;

use Drupal\book_audio_pipeline\Transcriber\GenericTranscriber;
use Drupal\media\MediaInterface;
use Psr\Log\LoggerInterface;

/**
 * Transcribes media audio using the generic provider adapter.
 */
final class TranscriptionService {

  public function __construct(
    protected \Drupal\Core\Config\ConfigFactoryInterface $configFactory,
    protected LoggerInterface $logger,
    protected GenericTranscriber $genericTranscriber,
  ) {}

  /**
   * Transcribes a media entity using the generic transcriber.
   */
  public function transcribeMedia(MediaInterface $media): string {
    $audio_path = $this->extractAudioPath($media);
    if ($audio_path === NULL) {
      $this->logger->warning('No audio file found on media @mid.', [
        '@mid' => (int) $media->id(),
      ]);
      return '';
    }

    try {
      return trim($this->genericTranscriber->transcribe($audio_path));
    }
    catch (\Throwable $exception) {
      $this->logger->error('Transcription failed for media @mid: @message', [
        '@mid' => (int) $media->id(),
        '@message' => $exception->getMessage(),
      ]);
      return '';
    }
  }

  /**
   * Finds the first audio file path from file fields on media.
   */
  protected function extractAudioPath(MediaInterface $media): ?string {
    $configured_field = (string) ($this->configFactory->get('book_audio_pipeline.settings')->get('media_audio_file_field') ?? 'field_media_audio_file');
    if ($configured_field !== '' && $media->hasField($configured_field) && !$media->get($configured_field)->isEmpty()) {
      $file = $media->get($configured_field)->entity;
      if ($file) {
        $real_path = \Drupal::service('file_system')->realpath($file->getFileUri());
        if ($real_path !== FALSE && is_string($real_path) && file_exists($real_path)) {
          return $real_path;
        }
      }
    }

    foreach (array_keys($media->getFieldDefinitions()) as $field_name) {
      if (!$media->hasField($field_name) || $media->get($field_name)->isEmpty()) {
        continue;
      }

      $definition = $media->getFieldDefinition($field_name);
      if ($definition->getType() !== 'file') {
        continue;
      }

      $file = $media->get($field_name)->entity;
      if (!$file) {
        continue;
      }

      $real_path = \Drupal::service('file_system')->realpath($file->getFileUri());
      if ($real_path !== FALSE && is_string($real_path) && file_exists($real_path)) {
        return $real_path;
      }
    }

    return NULL;
  }

}
