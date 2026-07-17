<?php

declare(strict_types=1);

namespace Drupal\book_audio_pipeline\Form;

use Drupal\Component\Utility\Html;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Configuration form for Book Audio Pipeline.
 */
final class BookAudioPipelineSettingsForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'book_audio_pipeline_settings_form';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames(): array {
    return ['book_audio_pipeline.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $config = $this->config('book_audio_pipeline.settings');

    $form['entity_mapping'] = [
      '#type' => 'details',
      '#title' => $this->t('Entity and field mapping'),
      '#open' => TRUE,
    ];

    $form['entity_mapping']['book_bundle'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Book content type machine name'),
      '#default_value' => (string) ($config->get('book_bundle') ?? 'book'),
      '#required' => TRUE,
    ];

    $form['entity_mapping']['audio_media_field'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Book audio media reference field'),
      '#default_value' => (string) ($config->get('audio_media_field') ?? 'field_audio_recording'),
      '#required' => TRUE,
      '#description' => $this->t('Field on the Book node that references audio Media entities.'),
    ];

    $form['entity_mapping']['transcript_field'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Book editorial transcript field'),
      '#default_value' => (string) ($config->get('transcript_field') ?? 'field_transcript'),
      '#required' => TRUE,
    ];

    $form['entity_mapping']['media_bundle'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Audio media type machine name'),
      '#default_value' => (string) ($config->get('media_bundle') ?? 'spoken_word'),
      '#required' => TRUE,
    ];

    $form['entity_mapping']['media_audio_file_field'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Media audio file field'),
      '#default_value' => (string) ($config->get('media_audio_file_field') ?? 'field_media_audio_file'),
      '#required' => TRUE,
    ];

    $form['entity_mapping']['media_transcript_field'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Media transcript field'),
      '#default_value' => (string) ($config->get('media_transcript_field') ?? 'field_transcription'),
      '#required' => TRUE,
    ];

    $form['entity_mapping']['media_status_field'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Media transcription status field'),
      '#default_value' => (string) ($config->get('media_status_field') ?? 'field_transcription_status'),
      '#required' => TRUE,
    ];

    $form['provider'] = [
      '#type' => 'details',
      '#title' => $this->t('Generic transcription provider'),
      '#open' => TRUE,
    ];

    $settings_example = <<<'PHP'
  $config['book_audio_pipeline.settings']['generic_api_key'] = getenv('BOOK_AUDIO_PIPELINE_API_KEY') ?: '';
PHP;

    $form['provider']['credentials_note'] = [
      '#type' => 'item',
      '#title' => $this->t('Credential handling'),
      '#markup' => '<p>' . $this->t('For safety, credentials are not editable on this form. Define them in settings.php, settings.local.php, or environment-backed overrides.') . '</p><pre>' . Html::escape($settings_example) . '</pre>',
    ];

    $form['provider']['generic_endpoint'] = [
      '#type' => 'url',
      '#title' => $this->t('Endpoint URL'),
      '#default_value' => (string) ($config->get('generic_endpoint') ?? ''),
      '#required' => FALSE,
    ];

    $form['provider']['generic_auth_header'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Auth header name'),
      '#default_value' => (string) ($config->get('generic_auth_header') ?? 'Authorization'),
      '#required' => TRUE,
    ];

    $form['provider']['generic_auth_prefix'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Auth value prefix'),
      '#default_value' => (string) ($config->get('generic_auth_prefix') ?? 'Token'),
      '#description' => $this->t('Common values: Token, Bearer, or empty.'),
    ];

    $form['provider']['generic_request_type'] = [
      '#type' => 'select',
      '#title' => $this->t('Request type'),
      '#default_value' => (string) ($config->get('generic_request_type') ?? 'body'),
      '#options' => [
        'body' => $this->t('Raw binary body'),
        'multipart' => $this->t('Multipart form-data'),
      ],
      '#required' => TRUE,
    ];

    $form['provider']['generic_content_type'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Content-Type for body requests'),
      '#default_value' => (string) ($config->get('generic_content_type') ?? 'audio/wav'),
      '#states' => [
        'visible' => [
          ':input[name="generic_request_type"]' => ['value' => 'body'],
        ],
      ],
    ];

    $form['provider']['generic_query_params'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Query parameters'),
      '#default_value' => (string) ($config->get('generic_query_params') ?? ''),
      '#description' => $this->t('Example: model=nova-3&detect_language=true&smart_format=true'),
    ];

    $form['provider']['generic_response_path'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Response transcript path'),
      '#default_value' => (string) ($config->get('generic_response_path') ?? 'results.channels.0.alternatives.0.transcript'),
      '#required' => TRUE,
      '#description' => $this->t('Dot notation path inside the JSON response.'),
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $this->configFactory->getEditable('book_audio_pipeline.settings')
      ->set('book_bundle', trim((string) $form_state->getValue('book_bundle')))
      ->set('audio_media_field', trim((string) $form_state->getValue('audio_media_field')))
      ->set('media_bundle', trim((string) $form_state->getValue('media_bundle')))
      ->set('media_audio_file_field', trim((string) $form_state->getValue('media_audio_file_field')))
      ->set('media_transcript_field', trim((string) $form_state->getValue('media_transcript_field')))
      ->set('media_status_field', trim((string) $form_state->getValue('media_status_field')))
      ->set('transcript_field', trim((string) $form_state->getValue('transcript_field')))
      ->set('generic_api_key', '')
      ->set('generic_endpoint', trim((string) $form_state->getValue('generic_endpoint')))
      ->set('generic_auth_header', trim((string) $form_state->getValue('generic_auth_header')))
      ->set('generic_auth_prefix', trim((string) $form_state->getValue('generic_auth_prefix')))
      ->set('generic_request_type', trim((string) $form_state->getValue('generic_request_type')))
      ->set('generic_content_type', trim((string) $form_state->getValue('generic_content_type')))
      ->set('generic_query_params', trim((string) $form_state->getValue('generic_query_params')))
      ->set('generic_response_path', trim((string) $form_state->getValue('generic_response_path')))
      ->save();

    parent::submitForm($form, $form_state);
  }

}
