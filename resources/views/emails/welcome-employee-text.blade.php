Hi {{ trim($employee->first_name.' '.$employee->last_name) }},

HR has added your profile to {{ config('app.name', 'Workplace') }}@if($employee->department), department: {{ $employee->department }}@endif.

Employee ID: {{ $employee->employee_id }}

@if($employee->has_account)
Your account is ready.

Sign in using this email and temporary password: password

After your first sign-in attempt, a one-time verification code (OTP) will be sent to your email. Enter the OTP and immediately set a new password.
@else
If you do not yet have login access, HR will notify you when your account is ready.
@endif

{{ rtrim(config('app.url'), '/') }}/login

— {{ config('app.name', 'Workplace') }}
