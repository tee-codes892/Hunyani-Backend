Hi {{ $user->name }},

Your password for {{ $user->email }} was changed.

If you did not make this change, contact HR or IT support immediately.

{{ config('app.url') }}

— {{ config('app.name', 'Workplace') }}
