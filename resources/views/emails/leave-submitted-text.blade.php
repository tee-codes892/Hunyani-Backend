Leave request — review needed

{{ $leaveRequest->employee_name }} submitted leave.

Type: {{ $leaveRequest->leave_type }}
Dates: {{ $leaveRequest->start_date->format('Y-m-d') }} to {{ $leaveRequest->end_date->format('Y-m-d') }}
Days: {{ $leaveRequest->number_of_days }}
@if($leaveRequest->department)
Department: {{ $leaveRequest->department }}
@endif
@if($leaveRequest->employee_email)
Email: {{ $leaveRequest->employee_email }}
@endif
@if($leaveRequest->reason)
Reason: {{ $leaveRequest->reason }}
@endif

{{ config('app.url') }}

— {{ config('app.name', 'Workplace') }}
