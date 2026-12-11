@extends('site.layouts.app')
@section('content')
<div class="bg-[#f8f9fa] py-12">
    <div class="site-container">
        <a href="{{ route('site.home') }}#map-events-heading" class="text-sm font-bold text-brand-red hover:underline">← Voltar ao mapa</a>
        <div class="mt-5 flex flex-wrap items-end justify-between gap-5">
            <div>
                <h1 class="section-title">Eventos</h1>
                <p class="mt-3 max-w-2xl text-[#495057]">Encontre eventos culturais, religiosos, esportivos e de outros tipos. A lista mostra eventos ativos, permanentes ou ainda não encerrados.</p>
            </div>
            <button type="button" data-nearby-list class="outline-red-button inline-flex min-h-11 items-center gap-2 px-4 py-2"><i class="fa-solid fa-location-crosshairs" aria-hidden="true"></i> Ordenar por proximidade</button>
        </div>
        <p data-nearby-list-status role="status" aria-live="polite" class="mt-2 text-sm text-[#495057]">@if($hasLocation)Ordenado pela distância da localização informada. <a class="font-bold text-brand-red underline" href="{{ route('site.map-events.index', request()->except(['latitude', 'longitude', 'page'])) }}">Limpar localização</a>@else Sua localização só será solicitada se você escolher ordenar por proximidade. @endif</p>

        <form action="{{ route('site.map-events.index') }}" method="get" class="mt-8 grid gap-4 rounded-lg border border-[#dee2e6] bg-white p-5 sm:grid-cols-2 lg:grid-cols-[2fr_1fr_1fr_auto]" role="search">
            @if($hasLocation)<input type="hidden" name="latitude" value="{{ request('latitude') }}"><input type="hidden" name="longitude" value="{{ request('longitude') }}">@endif
            <div><label for="event-search" class="mb-1 block font-bold text-[#212529]">Buscar evento</label><input id="event-search" class="form-field" type="search" name="q" value="{{ request('q') }}" maxlength="100" placeholder="Nome ou local"></div>
            <div><label for="event-city" class="mb-1 block font-bold text-[#212529]">Cidade</label><select id="event-city" class="form-field" name="city"><option value="">Todas</option>@foreach($cities as $city)<option value="{{ $city }}" @selected(request('city') === $city)>{{ $city }}</option>@endforeach</select></div>
            <div><label for="event-category" class="mb-1 block font-bold text-[#212529]">Tipo</label><select id="event-category" class="form-field" name="category"><option value="">Todos</option>@foreach($categories as $category)<option value="{{ $category }}" @selected(request('category') === $category)>{{ $category }}</option>@endforeach</select></div>
            <div class="flex items-end"><button type="submit" class="button w-full">Filtrar</button></div>
            <label class="flex items-center gap-2 text-sm font-bold text-[#495057]"><input type="checkbox" name="featured" value="1" @checked(request('featured') == '1')> Somente destaques</label>
        </form>

        <p class="mt-8 text-sm text-[#495057]">{{ $records->total() }} {{ $records->total() === 1 ? 'evento encontrado' : 'eventos encontrados' }}</p>
        @if($records->isNotEmpty())
            <div class="mt-5 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($records as $event)
                    <article class="flex min-h-full flex-col overflow-hidden rounded-lg border border-[#dee2e6] bg-white">
                        <a href="{{ $event->public_url }}" class="block">
                            @if($event->thumbnail_url)<img src="{{ $event->thumbnail_url }}" alt="" loading="lazy" class="aspect-[16/9] w-full object-cover">
                            @else<div class="flex aspect-[16/9] items-center justify-center bg-[#e9ecef] text-4xl text-brand-red" aria-hidden="true"><i class="fa-regular fa-calendar-days"></i></div>@endif
                        </a>
                        <div class="flex flex-1 flex-col p-5">
                            <p class="flex flex-wrap items-center gap-2 text-sm text-[#6c757d]">@if($event->is_permanent){{ $event->schedule_label }}@else<time datetime="{{ $event->starts_at->toIso8601String() }}">{{ $event->schedule_label }}</time>@endif @if($event->is_featured)<span class="rounded bg-[#fff3cd] px-2 py-0.5 text-xs font-bold text-[#664d03]">Destaque</span>@endif</p>
                            <h2 class="mt-2 text-xl font-bold leading-snug text-[#212529]"><a href="{{ $event->public_url }}" class="hover:text-brand-red">{{ $event->title }}</a></h2>
                            <p class="mt-3 text-sm text-[#495057]"><i class="fa-solid fa-location-dot mr-1 text-brand-red" aria-hidden="true"></i>{{ $event->venue_name ? $event->venue_name.', ' : '' }}{{ $event->city }}/{{ $event->state }}</p>
                            @if(isset($distances[$event->id]))<p class="mt-2 text-sm font-bold text-brand-blue">A cerca de {{ number_format($distances[$event->id], 0, ',', '.') }} km de você</p>@endif
                            <a href="{{ $event->public_url }}" class="mt-auto pt-5 font-bold text-brand-red hover:underline">Ver evento</a>
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="mt-8">{{ $records->links() }}</div>
        @else
            <p class="mt-5 rounded-lg border border-[#dee2e6] bg-white p-6 text-[#495057]">Nenhum evento corresponde aos filtros. <a href="{{ route('site.map-events.index') }}" class="font-bold text-brand-red underline">Ver todos os eventos</a></p>
        @endif
    </div>
</div>
@endsection
