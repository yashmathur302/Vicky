@component('mail::layout')

# Email Verified Successfully
Hello **{{ $user->name }}**,

Congratulations! Your email address has been successfully verified. 
You now have full access to all the features of your account on our platform. 

---

### Didn't verify this email?
If you did not perform this verification, someone else may have accessed your account. Please report this unauthorized activity immediately:

@component('mail::button', ['url' => $reportUrl ?? '#', 'color' => 'error'])
          
          Report
@endcomponent

Thanks,<br>
{{ config('app.name') }}



@slot('footer')

@component('mail::footer')

    © {{ date('Y') }} {{ config('app.name') }}. All rights reserved.
@endcomponent
@endslot

@endcomponent



