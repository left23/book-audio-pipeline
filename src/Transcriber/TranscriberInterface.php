<?php

declare(strict_types=1);

namespace Drupal\book_audio_pipeline\Transcriber;

/**
 * Contract for transcription providers.
 */
interface TranscriberInterface {

  /**
   * Transcribes the given local audio file path.
   */
  public function transcribe(string $audioFilePath): string;

}
