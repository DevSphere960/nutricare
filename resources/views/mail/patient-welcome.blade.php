<x-mail::message>
# Welcome, {{ $patient->name }}

{{ $nutritionist->name }} has created your NutriCare account. Use the mobile app to log meals, follow the goals your nutritionist sets, and chat with them directly.

<x-mail::panel>
**Email:** {{ $patient->email }}<br>
**Temporary password:** `{{ $temporaryPassword }}`
</x-mail::panel>

## Getting started

1. Install the NutriCare app: [Android]({{ $androidUrl }}) · [iPhone]({{ $iosUrl }})
2. Sign in with the email and temporary password above.
3. You will be asked to choose a new password on first sign-in.
4. Allow notifications so you receive reminders and messages from your nutritionist.

If you did not expect this email, please contact your clinic.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
