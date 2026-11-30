@extends('emails.layouts.base')

@section('content')
    <h1 style="margin:0 0 12px;font-size:20px;line-height:28px;color:#111827;">Notifikasi cabang</h1>

    @foreach (preg_split('/\R{2,}/', trim($bodyText)) as $paragraph)
        <p style="margin:0 0 12px;font-size:14px;line-height:22px;color:#374151;white-space:pre-line;">{{ $paragraph }}</p>
    @endforeach

    <p style="margin:20px 0 0;font-size:12px;line-height:18px;color:#6b7280;">
        Email otomatis dari PlayBook. Tidak perlu dibalas.
    </p>
@endsection
