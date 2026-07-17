# Book Audio Pipeline

Drupal custom module that transcribes audio from Media and stores transcript/status on Media, with an on-demand button to generate the Book editorial transcript.

## What this module does

Flow:

1. Audio Media is saved.
2. If the source filename changed, status is reset to `Pending`.
3. If status is `Pending`, `BookAudioSubscriber` enqueues a queue item and sets status to `Processing`.
4. `AudioTranscriptionWorker` processes queue items.
5. `TranscriptionService` resolves the audio file path on the Media entity.
6. `GenericTranscriber` sends audio to a generic STT API (Deepgram-compatible).
7. Worker appends transcript to media `field_transcription` and sets status to `Complete` (or `Failed` on error/empty transcript).
8. On the Book edit form, click **Generate transcript from media** to populate `field_transcript` (`Transcript (editorial)`) on demand.

## Current scope

This module is for a **generic-provider** using Deepgram-compatible API pattern.

## Requirements

- Drupal 11
- Drush (recommended for queue/testing commands)

> On install, the module auto-provisions missing bundles/fields from config defaults:
>
> - Node bundle: `book`
> - Node audio media reference field: `field_audio_recording`
> - Node editorial transcript field: `field_transcript`
> - Media bundle: `audio` (source plugin: audio file)
> - Media file field: `field_media_audio_file`
> - Media transcript field: `field_transcription`
> - Media status field: `field_transcription_status`

## Installation

From project root:

```bash
drush en book_audio_pipeline -y
drush updb -y
drush cr
```

Configuration UI:

- Administration » Configuration » Media » **Book Audio Pipeline**
- Credentials (`generic_api_key`) are intentionally not exposed in UI.
  Set them in `settings.php`/`settings.local.php` (or env-backed overrides) so secrets do not end up in config exports.

## Drupal content instructions
1. Create test content in Drupal
  - Upload an audio file through your Media type.
  - Create or edit a Book node.
  - Attach the Media item to Book field `field_audio_recording`.
  - Save the Book node.

2. Run queue worker
  - Run cron or queue manually:

```bash
drush queue:run book_audio_transcription
```

3. Verify media transcript result
  - Open the Media item and check:
    - `field_transcription`
    - `field_transcription_status` (`Pending` → `Processing` → `Complete`/`Failed`)

4. Generate Book editorial transcript on demand
  - Edit the Book node.
  - Click **Generate transcript from media**.
  - Save node.
  - Verify `field_transcript`.

5. Check logs if needed

```bash
drush watchdog:show --count=30 --type=book_audio_pipeline
```

## Configuration keys

Config object: `book_audio_pipeline.settings`

### Entity/field mapping

- `book_bundle` (default: `book`)
- `audio_media_field` (default: `field_audio_recording`) — field on the Book node referencing the audio Media entity
- `media_bundle` (default: `audio`)
- `media_audio_file_field` (default: `field_media_audio_file`) — file field on the Media entity itself
- `media_transcript_field` (default: `field_transcription`)
- `media_status_field` (default: `field_transcription_status`)
- `transcript_field` (default: `field_transcript`)

### Generic provider settings

- `generic_api_key` (API key injected via settings files / environment)
- `generic_endpoint` (e.g. `https://api.deepgram.com/v1/listen`)
- `generic_auth_header` (default `Authorization`)
- `generic_auth_prefix` (default `Token`)
- `generic_request_type` (`body` or `multipart`, default `body`)
- `generic_content_type` (default `audio/wav`)
- `generic_query_params` (e.g. `model=nova-3&detect_language=true&smart_format=true`)
- `generic_response_path` (dot path to transcript in JSON, default Deepgram path)

Default response path:

```text
results.channels.0.alternatives.0.transcript
```

## Recommended secret handling

Use config overrides in `settings.php`/`settings.ddev.php`.

### DDEV local development

Set the API key as an environment variable in a local-only DDEV config file:

```yaml
# .ddev/config.local.yaml
web_environment:
  - BOOK_AUDIO_PIPELINE_API_KEY=your_real_key_here
```

Then restart DDEV:

```bash
ddev restart
```

And keep Drupal settings override as:

```php
$config['book_audio_pipeline.settings']['generic_api_key'] = getenv('BOOK_AUDIO_PIPELINE_API_KEY') ?: '';
```

Example override:

```php
$config['book_audio_pipeline.settings']['generic_endpoint'] = 'https://api.deepgram.com/v1/listen';
$config['book_audio_pipeline.settings']['generic_api_key'] = getenv('BOOK_AUDIO_PIPELINE_API_KEY') ?: '';
$config['book_audio_pipeline.settings']['generic_auth_header'] = 'Authorization';
$config['book_audio_pipeline.settings']['generic_auth_prefix'] = 'Token';
$config['book_audio_pipeline.settings']['generic_query_params'] = 'model=nova-3&detect_language=true&smart_format=true';
```



## How queue items are created

When a Media item is pending transcription, jobs are added to queue `book_audio_transcription` with payload:

```php
[
  'media_id' => (int) $media_id,
]
```

## Transcript behavior

Worker appends transcript to the existing value in the media transcript field:

- if empty → sets transcript
- if non-empty → appends `"\n\n" . $newTranscript`

Book `field_transcript` is only generated on demand via the node edit form button.

## Quick test checklist

1. Ensure config values are correct:

```bash
drush cget book_audio_pipeline.settings
```

2. Validate direct transcription call (replace with real local file path):

```bash
drush php:eval "
$svc = \Drupal::service('book_audio_pipeline.transcriber.generic');
$text = $svc->transcribe('/var/www/html/web/sites/default/files/test.wav');
print 'len=' . strlen($text) . PHP_EOL;
print substr($text, 0, 200) . PHP_EOL;
"
```

3. Queue and process a test item:

```bash
drush php:eval "\Drupal::queue('book_audio_transcription')->createItem(['media_id' => 456]);"
drush queue:run book_audio_transcription
```

4. Check transcript on the Book node and logs:

```bash
drush watchdog:show --count=30 --type=book_audio_pipeline
```

## Troubleshooting

### Queue processed but transcript stays blank

- API returned empty transcript (audio quality/silence/language mismatch).
- Verify raw API response body.
- Try known speech sample.
- Use `detect_language=true` in query params.

### 401 INVALID_AUTH

- `generic_api_key` invalid/revoked/wrong project.
- Wrong auth format; Deepgram expects `Authorization: Token <KEY>`.

### Missing API key

- Ensure `BOOK_AUDIO_PIPELINE_API_KEY` is set in the environment used by PHP.
- Ensure `settings.php` (or `settings.local.php`) includes:

```php
$config['book_audio_pipeline.settings']['generic_api_key'] = getenv('BOOK_AUDIO_PIPELINE_API_KEY') ?: '';
```

## Key files

- `book_audio_pipeline.info.yml`
- `composer.json`
- `book_audio_pipeline.services.yml`
- `book_audio_pipeline.routing.yml`
- `book_audio_pipeline.permissions.yml`
- `book_audio_pipeline.links.menu.yml`
- `book_audio_pipeline.module`
- `book_audio_pipeline.install`
- `src/Form/BookAudioPipelineSettingsForm.php`
- `src/EventSubscriber/BookAudioSubscriber.php`
- `src/Plugin/QueueWorker/AudioTranscriptionWorker.php`
- `src/Service/TranscriptionService.php`
- `src/Transcriber/GenericTranscriber.php`
- `config/install/book_audio_pipeline.settings.yml`
- `config/schema/book_audio_pipeline.schema.yml`
