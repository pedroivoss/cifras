@props(['title' => null])
@php($theme = auth()->user()?->themePreference() ?? 'light')
<!DOCTYPE html>
<html lang="pt-BR" @class(['h-full bg-slate-50', 'dark' => $theme === 'dark']) data-theme="{{ $theme }}">
<head>
    @if ($theme === 'system')
        <script>if (matchMedia('(prefers-color-scheme: dark)').matches) document.documentElement.classList.add('dark');</script>
    @endif
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    @include('layouts.favicon')
    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body {{ $attributes->merge(['class' => 'h-full font-sans text-slate-900 antialiased']) }}>
    <div id="flash" data-success="{{ session('success') }}" data-error="{{ session('error') }}" hidden></div>
    {{ $slot }}
</body>
</html>
