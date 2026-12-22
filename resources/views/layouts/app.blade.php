{{-- ========================================================================
     Base Application Layout
     - Shared HTML shell for Livewire + Flux UI pages
     - Loads Vite assets, Livewire styles/scripts, and Flux toast container
     ======================================================================== --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    {{-- ====================================================================
         Document Metadata & Security Tokens
         ==================================================================== --}}
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'The BMA Student Email Lookup' }}</title>

    {{-- ====================================================================
         Brand Icons
         ==================================================================== --}}
    <link rel="icon" type="image/png" href="{{ asset('images/BMA_Logo.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/BMA_Logo.png') }}">

    {{-- ====================================================================
         Compiled Styles, Livewire & Flux Appearance
         ==================================================================== --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    @fluxAppearance

    {{-- Prevent Alpine.js elements marked `x-cloak` from flashing on load --}}
    <style>
        [x-cloak] { display: none !important; }
    </style>

    @stack('styles')
</head>
<body class="min-h-screen antialiased">
    {{-- ====================================================================
         Main Page Content Slot
         ==================================================================== --}}
    {{ $slot }}

    {{-- ====================================================================
         Global Flux Toast Notification Container
         ==================================================================== --}}
    <flux:toast />

    {{-- ====================================================================
         Core Runtime Scripts (Load before page-specific stacked scripts)
         ==================================================================== --}}
    @livewireScripts
    @fluxScripts
    @stack('scripts')
</body>
</html>