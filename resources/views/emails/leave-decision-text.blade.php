Hi {{ $leaveRequest->employee_name }},

@if($leaveRequest->status === 'Approved')
Your {{ $leaveRequest->leave_type }} leave from {{ $leaveRequest->start_date->format('Y-m-d') }} to {{ $leaveRequest->end_date->format('Y-m-d') }} has been APPROVED.
Days: {{ $leaveRequest->number_of_days }}
@if($leaveRequest->new_leave_balance !== null)
Leave balance after approval: {{ $leaveRequest->new_leave_balance }}
@endif
@elseif($leaveRequest->status === 'Rejected')
Your {{ $leaveRequest->leave_type }} leave request was not approved.
@if($leaveRequest->rejection_reason)
Reason: {{ $leaveRequest->rejection_reason }}
@endif
@endif

Processed by {{ $actedBy->name ?? $actedBy->email }}@if($leaveRequest->approved_at) at {{ $leaveRequest->approved_at->timezone(config('app.timezone'))->toIso8601String() }}@endif

{{ config('app.url') }}

— {{ config('app.name', 'Workplace') }}
