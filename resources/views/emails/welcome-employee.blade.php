@extends('emails.layouts.hunyani')

@section('title', 'You are on the team roster')

@section('content')
    <p style="margin:0 0 16px;">Hi {{ trim($employee->first_name.' '.$employee->last_name) }},</p>
    <p style="margin:0 0 16px;">HR has added your profile to <strong>{{ config('app.name', 'Workplace') }}</strong>@if($employee->department), in <strong>{{ $employee->department }}</strong>@endif.</p>
    @if($employee->has_account)
        <p style="margin:0 0 16px;">Your account is ready.</p>
        <p style="margin:0 0 16px;">Sign in using this email and temporary password <strong>password</strong>.</p>
        <p style="margin:0 0 16px;">After your first sign-in attempt, a one-time verification code (OTP) will be sent to your email. Enter the OTP and immediately set a new password.</p>
    @else
        <p style="margin:0 0 16px;">If you do not yet have login access, HR will send instructions when your account is ready.</p>
    @endif
    <p style="margin:0 0 16px;color:#475569;font-size:14px;">Employee ID: <strong>{{ $employee->employee_id }}</strong></p>
@endsection

@section('cta')
    <a href="{{ rtrim(config('app.url'), '/') }}/login" style="display:inline-block;padding:12px 22px;color:#ffffff;text-decoration:none;font-weight:600;font-size:14px;">Go to Login</a>
@endsection
