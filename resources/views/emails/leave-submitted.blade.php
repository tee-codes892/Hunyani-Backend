@extends('emails.layouts.hunyani')

@section('title', 'Leave request needs review')

@section('content')
    <p style="margin:0 0 16px;"><strong>{{ $leaveRequest->employee_name }}</strong> submitted a leave request.</p>
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:16px 0;border-collapse:collapse;background:#f1f5f9;border-radius:8px;overflow:hidden;">
        <tr>
            <td style="padding:12px 16px;border-bottom:1px solid #e2e8f0;font-size:13px;color:#64748b;width:38%;">Type</td>
            <td style="padding:12px 16px;border-bottom:1px solid #e2e8f0;font-size:14px;color:#0f172a;">{{ $leaveRequest->leave_type }}</td>
        </tr>
        <tr>
            <td style="padding:12px 16px;border-bottom:1px solid #e2e8f0;font-size:13px;color:#64748b;">Dates</td>
            <td style="padding:12px 16px;border-bottom:1px solid #e2e8f0;font-size:14px;color:#0f172a;">{{ $leaveRequest->start_date->format('M j, Y') }} → {{ $leaveRequest->end_date->format('M j, Y') }}</td>
        </tr>
        <tr>
            <td style="padding:12px 16px;border-bottom:1px solid #e2e8f0;font-size:13px;color:#64748b;">Days</td>
            <td style="padding:12px 16px;border-bottom:1px solid #e2e8f0;font-size:14px;color:#0f172a;">{{ $leaveRequest->number_of_days }}</td>
        </tr>
        @if($leaveRequest->department)
        <tr>
            <td style="padding:12px 16px;border-bottom:1px solid #e2e8f0;font-size:13px;color:#64748b;">Department</td>
            <td style="padding:12px 16px;border-bottom:1px solid #e2e8f0;font-size:14px;color:#0f172a;">{{ $leaveRequest->department }}</td>
        </tr>
        @endif
        @if($leaveRequest->employee_email)
        <tr>
            <td style="padding:12px 16px;font-size:13px;color:#64748b;">Applicant email</td>
            <td style="padding:12px 16px;font-size:14px;color:#0f172a;">{{ $leaveRequest->employee_email }}</td>
        </tr>
        @endif
    </table>
    @if($leaveRequest->reason)
        <p style="margin:16px 0 0;font-size:14px;color:#475569;"><strong>Reason:</strong> {{ $leaveRequest->reason }}</p>
    @endif
    <p style="margin:20px 0 0;font-size:14px;color:#64748b;">Please review and approve or reject this request in HR tools.</p>
@endsection

@section('cta')
    <a href="{{ config('app.url') }}" style="display:inline-block;padding:12px 22px;color:#ffffff;text-decoration:none;font-weight:600;font-size:14px;">Review in dashboard</a>
@endsection
