<?php

declare(strict_types=1);

namespace Drupal\book_audio_pipeline\Event;

use Symfony\Contracts\EventDispatcher\Event;

/**
 * Event payload for pending media transcription.
 */
final class BookAudioUpdatedEvent extends Event {

  public function __construct(protected int $mediaId) {}

  public function getMediaId(): int {
    return $this->mediaId;
  }

}
