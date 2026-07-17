<?php

declare(strict_types=1);

namespace Drupal\book_audio_pipeline\Event;

/**
 * Defines events for Book Audio Pipeline.
 */
final class BookAudioPipelineEvents {

  /**
   * Fired when a media item is pending transcription.
   */
  public const MEDIA_AUDIO_PENDING = 'book_audio_pipeline.media_audio_pending';

}
