<?php

declare(strict_types=1);

namespace Drupal\book_audio_pipeline\EventSubscriber;

use Drupal\book_audio_pipeline\Event\BookAudioPipelineEvents;
use Drupal\book_audio_pipeline\Event\BookAudioUpdatedEvent;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Queue\QueueFactory;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Queues transcription jobs after Book audio updates.
 */
final class BookAudioSubscriber implements EventSubscriberInterface {

  public function __construct(
    protected QueueFactory $queueFactory,
    protected ConfigFactoryInterface $configFactory,
    protected EntityTypeManagerInterface $entityTypeManager,
    protected LoggerInterface $logger,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    return [
      BookAudioPipelineEvents::MEDIA_AUDIO_PENDING => 'onMediaAudioPending',
    ];
  }

  /**
   * Creates queue items for pending media and marks them as processing.
   */
  public function onMediaAudioPending(BookAudioUpdatedEvent $event): void {
    $queue_id = 'book_audio_transcription';
    $queue = $this->queueFactory->get($queue_id);
    $media_id = $event->getMediaId();
    $media = $this->entityTypeManager->getStorage('media')->load($media_id);
    if (!$media) {
      return;
    }

    $status_field = (string) ($this->configFactory->get('book_audio_pipeline.settings')->get('media_status_field') ?? 'field_transcription_status');
    if (!$media->hasField($status_field)) {
      return;
    }

    $status = strtolower(trim((string) $media->get($status_field)->value));
    if ($status !== 'pending') {
      return;
    }

    $queue->createItem([
      'media_id' => (int) $media_id,
    ]);

    $media->set($status_field, 'processing');
    $media->save();

    $this->logger->info('Queued transcription for media @mid and set status to processing.', [
      '@mid' => (int) $media_id,
    ]);
  }

}
