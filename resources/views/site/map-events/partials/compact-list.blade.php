@forelse($events as $event)
    <li data-map-event data-latitude="{{ $event->latitude }}" data-longitude="{{ $event->longitude }}" data-url="{{ $event->public_url }}" data-title="{{ $event->title }}" data-featured="{{ $event->is_featured ? 'true' : 'false' }}" class="border-b border-[#e9ecef] last:border-b-0">
        <a href="{{ $event->public_url }}" class="block px-5 py-4 hover:bg-[#f8f9fa] focus-visible:bg-[#f8f9fa]">
            <span class="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-[#6c757d]">
                @if($event->is_permanent){{ $event->schedule_label }}@else<time datetime="{{ $event->starts_at->toIso8601String() }}">{{ $event->starts_at->locale('pt_BR')->translatedFormat('d M, H:i') }}</time>@endif
                @if(isset($distances[$event->id]))<span>{{ number_format($distances[$event->id], 0, ',', '.') }} km de você</span>@endif
                @if($event->is_featured)<span class="rounded bg-[#fff3cd] px-2 py-0.5 text-xs font-bold text-[#664d03]">Destaque</span>@endif
            </span>
            <span class="mt-1 block font-bold leading-snug text-[#212529]">{{ $event->title }}</span>
            <span class="mt-1 block text-sm text-[#495057]">{{ $event->venue_name ?: $event->city }}@if($event->venue_name && $event->city), {{ $event->city }}@endif</span>
        </a>
    </li>
@empty
    <li class="p-5 text-[#495057]">Nenhum evento disponível no momento. Consulte a lista completa mais tarde.</li>
@endforelse
