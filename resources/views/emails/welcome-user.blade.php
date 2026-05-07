@extends('emails.layouts.hunyani')

@section('title', 'Welcome aboard')

@section('content')
    <p style="margin:0 0 16px;">Hi {{ $user->name }},</p>
    <p style="margin:0 0 16px;">Your HR account is active. You can sign in with this email address and the password you chose during registration.</p>
    <p style="margin:0 0 16px;">From here you can manage employees, leave, notices, and the rest of your workplace tools in one place.</p>
@endsection

@section('cta')
    <a href="{{ config('app.url') }}" style="display:inline-block;padding:12px 22px;color:#ffffff;text-decoration:none;font-weight:600;font-size:14px;">Open {{ config('app.name', 'Workplace') }}</a>
@endsection
