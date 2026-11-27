<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Login - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-background p-6">
    <div id="toast-root" class="pointer-events-none fixed inset-x-0 top-4 z-50 flex flex-col items-center gap-2 px-4 sm:items-end sm:px-6"></div>

    <form method="post" action="{{ route('admin.login.store') }}" class="w-full max-w-md space-y-4 rounded-xl border border-border bg-surface p-8 shadow-sm">
        @csrf
        <div>
            <h1 class="text-2xl font-bold text-primary">PlayBook Admin</h1>
            <p class="mt-1 text-sm text-text-muted">Sign in to manage the operation</p>
        </div>

        <div class="space-y-1">
            <label for="login-email" class="block text-sm font-medium text-text-primary">Email</label>
            <input id="login-email" name="email" type="email" value="{{ old('email') }}" placeholder="you@example.com" required autofocus class="w-full rounded-lg border border-border p-3 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
        </div>

        <div class="space-y-1">
            <label for="login-password" class="block text-sm font-medium text-text-primary">Password</label>
            <input id="login-password" name="password" type="password" placeholder="••••••••" required class="w-full rounded-lg border border-border p-3 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
        </div>

        <label class="inline-flex items-center gap-2 text-sm">
            <input name="remember" type="checkbox" value="1" class="size-4 rounded border-border text-primary focus:ring-primary">
            Remember me
        </label>

        @if ($errors->any())
            <p class="rounded-lg border border-error/30 bg-error-light p-3 text-sm text-error" role="alert">{{ $errors->first() }}</p>
        @endif

        <div class="border-t border-border pt-4">
            <x-app-button type="submit" class="w-full">
                Sign in
            </x-app-button>
        </div>
    </form>
</body>
</html>