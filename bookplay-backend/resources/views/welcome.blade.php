<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'PlayBook') }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-background flex flex-col items-center justify-center px-4 py-12">
    <div class="w-full max-w-2xl text-center">
        <div class="mb-8">
            <svg class="mx-auto size-16 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z" />
            </svg>
        </div>
        <h1 class="mb-4 text-4xl font-bold text-text-primary">PlayBook</h1>
        <p class="mb-8 text-lg text-text-muted">Sewa ruang bermain PlayStation favoritmu dengan mudah dan nyaman.</p>
        <div class="flex flex-col sm:flex-row gap-4 justify-center">
            <a href="{{ route('admin.login') }}" class="rounded-lg bg-primary px-6 py-3 text-base font-medium text-white hover:bg-primary/90 transition-colors">
                Admin Dashboard
            </a>
            <a href="#" class="rounded-lg border border-border bg-surface px-6 py-3 text-base font-medium text-text-primary hover:bg-surface-variant transition-colors">
                Download Android App
            </a>
        </div>
        <p class="mt-8 text-sm text-text-muted">Booking ruangan, pesan F&B, dan nikmati pengalaman bermain terbaik.</p>
    </div>
</body>
</html>