@extends('emails.layouts.hunyani')

@section('title')
    @if($leaveRequest->status === 'Approved')
        Leave approved
    @else
        Leave request decision
    @endif
@endsection

@section('content')
    <p style="margin:0 0 16px;">Hi {{ $leaveRequest->employee_name }},</p>
    @if($leaveRequest->status === 'Approved')
        <p style="margin:0 0 16px;">Good news — your <strong>{{ $leaveRequest->leave_type }}</strong> leave from <strong>{{ $leaveRequest->start_date->format('M j') }}</strong> to <strong>{{ $leaveRequest->end_date->format('M j, Y') }}</strong> has been <span style="color:#0f766e;font-weight:600;">approved</span>.</p>
        @if($leaveRequest->number_of_days)
            <p style="margin:0 0 16px;font-size:14px;color:#475569;">Working days requested: <strong>{{ $leaveRequest->number_of_days }}</strong>@if($leaveRequest->new_leave_balance !== null) · Leave balance after approval: <strong>{{ $leaveRequest->new_leave_balance }}</strong>@endif</p>
        @endif
    @elseif($leaveRequest->status === 'Rejected')
        <p style="margin:0 0 16px;">Your <strong>{{ $leaveRequest->leave_type }}</strong> leave request ({{ $leaveRequest->start_date->format('M j') }} – {{ $leaveRequest->end_date->format('M j, Y') }}) was <span style="color:#b91c1c;font-weight:600;">not approved</span>.</p>
        @if($leaveRequest->rejection_reason)
            <p style="margin:0 0 16px;padding:14px 16px;background:#fef2f2;border-radius:8px;border-left:4px solid #ef4444;font-size:14px;color:#7f1d1d;"><strong>Note from HR:</strong><br>{{ $leaveRequest->rejection_reason }}</p>
        @endif
    @endif
    <p style="margin:0;font-size:13px;color:#64748b;">Processed by {{ $actedBy->name ?? $actedBy->email }}@if($leaveRequest->approved_at) · {{ $leaveRequest->approved_at->timezone(config('app.timezone'))->format('M j, Y g:i A') }}@endif</p>
@endsection

@section('cta')
    <a href="{{ config('app.url') }}" style="display:inline-block;padding:12px 22px;color:#ffffff;text-decoration:none;font-weight:600;font-size:14px;">View my requests</a>
@endsection
