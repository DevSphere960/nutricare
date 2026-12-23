<x-mail::message>
# {{ $restaurant->name }}

Merhaba {{ $account->name }},

{{ config('app.name') }} yöneticisi restoranınız için bir QR menü paneli hesabı oluşturdu. Menünüzü, fiyatlarınızı ve besin değeri bilgilerinizi bu panelden yönetebilirsiniz.

*Hello {{ $account->name }}, a {{ config('app.name') }} administrator has created a QR menu dashboard account for your restaurant. Use it to manage your menu, prices and nutrition information.*

<x-mail::panel>
**E-posta / Email:** {{ $account->email }}<br>
**Geçici şifre / Temporary password:** `{{ $temporaryPassword }}`
</x-mail::panel>

İlk girişte yeni bir şifre belirlemeniz istenecek. *You will be asked to set a new password the first time you sign in.*

<x-mail::button :url="$loginUrl">
Panele giriş yap / Sign in
</x-mail::button>

{{ config('app.name') }}
</x-mail::message>
