@component('mail::message')
# Anmeldung nicht übermittelt

Eine Anmeldung von kornhaus-roetelstrasse.ch konnte auch nach allen Versuchen
nicht an liegenschaften.aporta-stiftung.ch übermittelt werden.

**Submission ID:** {{ $submissionId }}

**Grund:**
```
{{ $reason }}
```

Die Angaben liegen in `storage/app/private/json/failed/{{ $submissionId }}.json`
und in der Tabelle `failed_jobs`. Erneut senden:

```
php artisan queue:failed
php artisan queue:retry <id>
```

@endcomponent
