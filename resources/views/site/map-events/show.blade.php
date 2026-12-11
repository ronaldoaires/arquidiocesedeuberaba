@extends('site.layouts.app')
@section('content')
<article class="site-container py-12">
    <div class="mx-auto max-w-5xl">
        <a href="{{ route('site.map-events.index') }}" class="text-sm font-bold text-brand-red hover:underline">← Todos os eventos</a>
        <header class="mt-6">
            <div class="flex flex-wrap items-center gap-3 text-sm text-[#495057]">@if($record->category)<span>{{ $record->category }}</span>@endif @if($record->is_featured)<span class="rounded bg-[#fff3cd] px-2 py-1 font-bold text-[#664d03]">Destaque</span>@endif</div>
            <h1 class="mt-3 text-3xl font-bold leading-tight text-[#212529] md:text-5xl">{{ $record->title }}</h1>
            @if($record->organizer_name)<p class="mt-3 text-[#495057]">Organização: {{ $record->organizer_name }}</p>@endif
        </header>
        @if($record->image_url)<img src="{{ $record->image_url }}" alt="" class="mt-8 max-h-[34rem] w-full rounded-lg object-cover">@endif
        <div class="mt-8 grid gap-8 lg:grid-cols-[minmax(0,1.5fr)_minmax(17rem,1fr)]">
            <div>
                @if($record->description)<div class="editorial-content text-[#212529]">{!! app(App\Support\HtmlContent::class)->render($record->description) !!}</div>@endif
            </div>
            <aside class="self-start rounded-lg border border-[#dee2e6] bg-[#f8f9fa] p-5">
                <h2 class="text-xl font-bold text-[#212529]">Quando e onde</h2>
                <dl class="mt-5 space-y-5 text-[#212529]">
                    @if($record->is_permanent)
                        <div><dt class="font-bold">Programação</dt><dd>{{ $record->schedule_label }}</dd></div>
                    @else
                        <div><dt class="font-bold">Início</dt><dd><time datetime="{{ $record->starts_at->toIso8601String() }}">{{ $record->starts_at->locale('pt_BR')->translatedFormat('d M Y, H:i') }}</time></dd></div>
                        <div><dt class="font-bold">Fim</dt><dd><time datetime="{{ $record->ends_at->toIso8601String() }}">{{ $record->ends_at->locale('pt_BR')->translatedFormat('d M Y, H:i') }}</time></dd></div>
                    @endif
                    <div><dt class="font-bold">Local</dt><dd>@if($record->venue_name){{ $record->venue_name }}<br>@endif{{ $record->address }}<br>{{ $record->city }}/{{ $record->state }}</dd></div>
                </dl>
                <a class="button mt-6 inline-flex w-full items-center justify-center gap-2" href="https://www.google.com/maps/dir/?api=1&amp;destination={{ rawurlencode($record->latitude.','.$record->longitude) }}" target="_blank" rel="noopener"><i class="fa-solid fa-location-dot" aria-hidden="true"></i> Como chegar ao evento</a>
            </aside>
        </div>
        <section class="mt-10" aria-labelledby="event-map-title">
            <h2 id="event-map-title" class="mb-4 text-2xl font-bold text-[#212529]">Local do evento</h2>
            <iframe title="Mapa do local do evento" src="{{ $mapEmbedUrl }}" loading="lazy" class="h-[380px] w-full rounded-lg border border-[#dee2e6]"></iframe>
        </section>
    </div>
</article>
@endsection
