@component('mail::message')
# Password Changed Successfully 🔒

Hello **{{ $user->name }}**,

Your password for your account associated with **{{ $user->email }}** has been successfully changed.

---

### Didn't change your password?
If you did not make this change, someone else may have compromised your account. Report this unauthorized activity immediately:

@component('mail::button', ['url' => $reportUrl ?? '#', 'color' => 'error'])
Report Unauthorized Change
@endcomponent

Thanks,<br>
{{ config('app.name') }} Security Team
@endcomponent