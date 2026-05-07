@extends('emails.layouts.hunyani')

@section('title', 'First-time login verification code')

@section('content')
    <p style="margin:0 0 16px;">Hi {{ $user->name }},</p>
    <p style="margin:0 0 16px;">Use the code below to complete your first-time login:</p>
    <p style="margin:0 0 16px;padding:14px 16px;background:#ecfdf5;border-radius:8px;border-left:4px solid #22c55e;font-size:22px;letter-spacing:4px;font-weight:700;color:#14532d;text-align:center;">
        {{ $code }}
    </p>
    <p style="margin:0 0 16px;">This code expires in {{ $expiresInMinutes }} minutes.</p>
    <p style="margin:0;">If you did not attempt to sign in, please contact HR immediately.</p>
@endsection
