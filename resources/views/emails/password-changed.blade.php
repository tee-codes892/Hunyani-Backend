@extends('emails.layouts.hunyani')

@section('title', 'Password updated')

@section('content')
    <p style="margin:0 0 16px;">Hi {{ $user->name }},</p>
    <p style="margin:0 0 16px;">This is a quick confirmation that the password for your account (<strong>{{ $user->email }}</strong>) was just changed.</p>
    <p style="margin:0 0 16px;padding:14px 16px;background:#fffbeb;border-radius:8px;border-left:4px solid #f59e0b;font-size:14px;color:#78350f;">If you did not make this change, contact your HR administrator or IT support immediately.</p>
@endsection

@section('cta')
    <a href="{{ config('app.url') }}" style="display:inline-block;padding:12px 22px;color:#ffffff;text-decoration:none;font-weight:600;font-size:14px;">Go to sign-in</a>
@endsection
