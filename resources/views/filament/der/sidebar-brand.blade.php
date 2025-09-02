@php $logoPath = public_path('img/der/logoBranca.png'); @endphp
<div class="px-4 py-3">
    <a href="{{ route('filament.admin.pages.dashboard') }}" class="flex items-center gap-3">
        @if (file_exists($logoPath))
            <img src="{{ asset('img/der/logoBranca.png') }}" class="h-7" alt="DER">
        @else
            <span class="font-bold tracking-wide">DER</span>
        @endif
        <span class="text-xs opacity-70">SGE-EPIs</span>
    </a>
</div>
