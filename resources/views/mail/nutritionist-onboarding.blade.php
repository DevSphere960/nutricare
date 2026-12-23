<x-mail::message>
# Welcome to {{ config('app.name') }}, {{ $nutritionist->name }}

An administrator has created your clinician account.

<x-mail::panel>
**Email:** {{ $nutritionist->email }}<br>
**Temporary password:** `{{ $temporaryPassword }}`
</x-mail::panel>

You will be asked to set a new password the first time you sign in.

<x-mail::button :url="$loginUrl">
Sign in to the dashboard
</x-mail::button>

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
