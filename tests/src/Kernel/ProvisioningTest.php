<?php

declare(strict_types=1);

namespace Drupal\Tests\book_audio_pipeline\Kernel;

use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\KernelTests\KernelTestBase;
use Drupal\media\Entity\MediaType;
use Drupal\node\Entity\NodeType;

/**
 * Validates install-time auto-provisioning behavior.
 *
 * @group book_audio_pipeline
 */
final class ProvisioningTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'field',
    'file',
    'text',
    'options',
    'node',
    'media',
    'book_audio_pipeline',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installEntitySchema('user');
    $this->installEntitySchema('file');
    $this->installEntitySchema('node');
    $this->installEntitySchema('media');
  }

  /**
   * Ensures install hook creates required bundles and field definitions.
   */
  public function testInstallProvisioningCreatesBundlesAndFields(): void {
    $config = $this->config('book_audio_pipeline.settings');

    $book_bundle = (string) ($config->get('book_bundle') ?? 'book');
    $audio_media_field = (string) ($config->get('audio_media_field') ?? 'field_audio_recording');
    $transcript_field = (string) ($config->get('transcript_field') ?? 'field_transcript');

    $media_bundle = (string) ($config->get('media_bundle') ?? 'spoken_word');
    $media_audio_file_field = (string) ($config->get('media_audio_file_field') ?? 'field_media_audio_file');
    $media_transcript_field = (string) ($config->get('media_transcript_field') ?? 'field_transcription');
    $media_status_field = (string) ($config->get('media_status_field') ?? 'field_transcription_status');

    $this->assertNotNull(NodeType::load($book_bundle), 'Book bundle exists.');
    $this->assertNotNull(MediaType::load($media_bundle), 'Media bundle exists.');

    $this->assertSame('entity_reference', FieldStorageConfig::loadByName('node', $audio_media_field)?->getType());
    $this->assertSame('text_with_summary', FieldStorageConfig::loadByName('node', $transcript_field)?->getType());

    $this->assertSame('file', FieldStorageConfig::loadByName('media', $media_audio_file_field)?->getType());
    $this->assertSame('text_with_summary', FieldStorageConfig::loadByName('media', $media_transcript_field)?->getType());
    $this->assertSame('list_string', FieldStorageConfig::loadByName('media', $media_status_field)?->getType());

    $this->assertNotNull(FieldConfig::loadByName('node', $book_bundle, $audio_media_field), 'Node audio field is attached to bundle.');
    $this->assertNotNull(FieldConfig::loadByName('node', $book_bundle, $transcript_field), 'Node transcript field is attached to bundle.');
    $this->assertNotNull(FieldConfig::loadByName('media', $media_bundle, $media_audio_file_field), 'Media file field is attached to bundle.');
    $this->assertNotNull(FieldConfig::loadByName('media', $media_bundle, $media_transcript_field), 'Media transcript field is attached to bundle.');
    $this->assertNotNull(FieldConfig::loadByName('media', $media_bundle, $media_status_field), 'Media status field is attached to bundle.');
  }

}
