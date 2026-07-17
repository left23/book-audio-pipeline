<?php

declare(strict_types=1);

namespace Drupal\book_audio_pipeline\Plugin\QueueWorker;

use Drupal\book_audio_pipeline\Service\TranscriptionService;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityStorageInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Queue\Attribute\QueueWorker;
use Drupal\Core\Queue\QueueWorkerBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Processes queued jobs to transcribe audio media.
 */
#[QueueWorker(
  id: 'book_audio_transcription',
  title: new TranslatableMarkup('Book audio transcription'),
  cron: ['time' => 60],
)]
final class AudioTranscriptionWorker extends QueueWorkerBase implements ContainerFactoryPluginInterface {

  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    protected EntityStorageInterface $mediaStorage,
    protected TranscriptionService $transcriptionService,
    protected ConfigFactoryInterface $configFactory,
    protected LoggerInterface $logger,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('entity_type.manager')->getStorage('media'),
      $container->get('book_audio_pipeline.transcription_service'),
      $container->get('config.factory'),
      $container->get('logger.channel.book_audio_pipeline'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function processItem($data): void {
    $media_id = isset($data['media_id']) ? (int) $data['media_id'] : 0;
    if ($media_id <= 0) {
      return;
    }

    $media = $this->mediaStorage->load($media_id);
    if (!$media) {
      return;
    }

    $settings = $this->configFactory->get('book_audio_pipeline.settings');
    $media_transcript_field = (string) ($settings->get('media_transcript_field') ?? 'field_transcription');
    $media_status_field = (string) ($settings->get('media_status_field') ?? 'field_transcription_status');

    if (!$media->hasField($media_transcript_field) || !$media->hasField($media_status_field)) {
      $this->logger->warning('Media @mid missing required transcription fields.', [
        '@mid' => $media_id,
      ]);
      return;
    }

    $media->set($media_status_field, 'processing');
    $media->save();

    $transcript = $this->transcriptionService->transcribeMedia($media);
    if ($transcript === '') {
      $media->set($media_status_field, 'failed');
      $media->save();
      $this->logger->warning('Transcription failed or empty for media @mid.', [
        '@mid' => $media_id,
      ]);
      return;
    }

    $existing = trim((string) $media->get($media_transcript_field)->value);
    $combined = $existing === '' ? $transcript : ($existing . "\n\n" . $transcript);

    $field_type = $media->getFieldDefinition($media_transcript_field)->getType();
    if (in_array($field_type, ['text', 'text_with_summary'], TRUE)) {
      $media->set($media_transcript_field, [
        'value' => $combined,
        'summary' => '',
        'format' => 'plain_text',
      ]);
    }
    else {
      $media->set($media_transcript_field, $combined);
    }

    $media->set($media_status_field, 'complete');
    $media->save();

    $this->logger->info('Transcript appended to @field for media @mid. Status set to complete.', [
      '@field' => $media_transcript_field,
      '@mid' => $media_id,
    ]);
  }

}
