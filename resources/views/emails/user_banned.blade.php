
@component('mail::message')
# Account Suspended 🚫

Hello **{{ $user->name }}**,

We are writing to inform you that your account on {{ config('app.name') }} has been permanently banned by the administration due to a violation of our terms of service or community guidelines. 

You will no longer be able to log in or access your account.        

---

### Believe this is a mistake?
If you believe your account was suspended in error or due to unauthorized activity, you can submit a report for review:
  
 @component('mail::button', ['url' => $reportUrl ?? '#', 'color' => 'error'])
        Report / Appeal Suspension
@endcomponent

Thanks,<br>

{{ config('app.name') }} Administration
@endcomponent