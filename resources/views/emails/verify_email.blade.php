@component('mail::layout')

@slot('header')
@endslot

{{-- MAIN CONTENT --}}
# Verify Your Email Address

Hello **{{ $user->name }}**,

Thank you for registering on our platform! Please confirm your email address by clicking the button below:

@component('mail::button', ['url' => $verificationUrl])
Verify Email Address
@endcomponent

<span style="color: red;">⚠️ Important:</span> This link will expire in 60 minutes.

---

### Didn't create this account?
If you did not register on {{ config('app.name') }}, someone may have used your email address without permission. You can report this unauthorized activity:

@component('mail::button', ['url' => $reportUrl ?? '#', 'color' => 'error'])
Report Unauthorized Registration
@endcomponent

Thanks,<br>
{{ config('app.name') }}

@slot('footer')
@component('mail::footer')
    © {{ date('Y') }} {{ config('app.name') }}. All rights reserved.
@endcomponent
@endslot

@endcomponent