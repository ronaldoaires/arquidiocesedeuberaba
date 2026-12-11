@extends('site.layouts.app')
@section('content')
<section class="hero-background py-6" aria-label="Destaques"><div class="site-container grid items-stretch gap-6 pb-12 md:grid-cols-4">
    <div class="relative md:col-span-3" data-carousel>
        @forelse($slides as $slide)<article data-slide @if(!$loop->first) hidden @endif class="hero-slide">
            <a href="{{ $slide->public_url }}"><img src="{{ $slide->image_url }}" alt="{{ $slide->display_title }}"></a>
            <div class="slide-caption"><h1 class="mb-2 text-[calc(1.325rem+0.9vw)] leading-[1.2] font-bold xl:text-[32px]"><a href="{{ $slide->public_url }}">{{ $slide->display_title }}</a></h1>@if($slide->created_at)<small>{{ $slide->created_at->locale('pt_BR')->diffForHumans() }}</small>@endif</div>
        </article>@empty <p class="p-10 text-center">Arquidiocese de Uberaba</p>@endforelse
        @if($slides->count()>1)<button data-previous class="hero-previous" aria-label="Destaque anterior">‹</button><button data-next class="hero-next" aria-label="Próximo destaque">›</button><button data-pause class="hero-pause" aria-label="Pausar destaques">Ⅱ</button>@endif
    </div>
    <a href="{{ url('pagina/capmpv') }}" class="text-center"><img class="mx-auto h-full max-h-[400px] w-full max-w-[300px] object-cover" src="{{ asset('assets/site/capmvp.png') }}" alt="CAPMPV"></a>
</div></section>
<section class="quick-background py-12"><div class="site-container grid gap-4 py-12 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-6">
    @foreach([['Ano Jubilar da Esperança','', 'ar1.jpeg'],['Administração Cúria','pagina/curia-metropolitana','ar2.jpg'],['Comissões Pastorais','pagina/categoria/comissoes-pastorais','ar3.jpg'],['Colégios e Conselhos','pagina/colegios-e-conselhos','ar6.jpeg'],['Ordens e Congregações','#institute-drawer','ar4.jpg'],['Central de Mídias','pagina/central-de-midias','ar5.png']] as [$label,$path,$image])
        <a href="{{ str_starts_with($path,'#')?$path:url($path) }}" @if(str_starts_with($path,'#')) data-open-drawer aria-controls="institute-drawer" @endif class="quick-card" style="background-image:url('{{ asset('assets/site/'.$image) }}')"><span>{{ $label }}</span></a>
    @endforeach
</div></section>
@push('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="anonymous">
@endpush
@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin="anonymous"></script>
@endpush
<section class="bg-[#f8f9fa] py-14" aria-labelledby="map-events-heading" data-event-map data-nearby-url="{{ route('site.map-events.nearby') }}">
    <div class="site-container">
        <div class="mb-6 flex flex-wrap items-end justify-between gap-5">
            <div>
                <h2 id="map-events-heading" class="section-title">Eventos</h2>
                <p class="mt-3 max-w-2xl text-base text-[#495057]">Veja os próximos eventos e os permanentes. Escolha um marcador para abrir os detalhes.</p>
            </div>
            <a href="{{ route('site.map-events.index') }}" class="solid-red-button inline-flex min-h-11 items-center gap-2 px-5 py-2.5">Ver todos os eventos</a>
        </div>
        <div class="grid overflow-hidden rounded-lg border border-[#dee2e6] bg-white lg:grid-cols-[minmax(0,1.65fr)_minmax(18rem,1fr)]">
            <div class="relative min-h-[380px] bg-[#e9ecef]">
                <div data-event-map-canvas class="h-[420px] w-full lg:h-[500px]" aria-label="Mapa dos eventos disponíveis"></div>
            </div>
            <div class="flex min-h-0 flex-col border-t border-[#dee2e6] lg:border-t-0 lg:border-l">
                <div class="border-b border-[#dee2e6] p-5">
                    <h3 class="text-xl font-bold text-[#212529]">Eventos disponíveis</h3>
                    <p class="mt-1 text-sm text-[#6c757d]">Ativos, permanentes ou ainda não encerrados</p>
                    <button type="button" data-use-location class="outline-red-button mt-4 inline-flex min-h-11 items-center gap-2 px-4 py-2"><i class="fa-solid fa-location-crosshairs" aria-hidden="true"></i> Ver perto de mim</button>
                    <p data-location-status role="status" class="mt-2 text-sm text-[#495057]" aria-live="polite">A localização só é solicitada se você escolher esta opção.</p>
                </div>
                <ol data-event-map-list class="max-h-[330px] flex-1 overflow-y-auto lg:max-h-[338px]">
                    @include('site.map-events.partials.compact-list', ['events' => $mapEvents, 'distances' => []])
                </ol>
                <a href="{{ route('site.map-events.index') }}" class="border-t border-[#dee2e6] px-5 py-4 font-bold text-brand-red hover:bg-[#f8f9fa]">Explorar a lista completa</a>
            </div>
        </div>
    </div>
</section>
<dialog id="institute-drawer" class="institute-drawer"><div class="flex items-center justify-between gap-4 p-4"><h2 id="institute-drawer-title" class="text-xl">Ordens e Congregações</h2><button data-close-drawer aria-label="Fechar ordens e congregações" class="cursor-pointer p-2 text-xl">×</button></div><div class="p-4">@foreach($instituteCategories as $category)<a class="block border-b border-[#dee2e6] px-4 py-2" href="{{ url('institutos/'.$category->slug) }}">{{ $category->title }}</a>@endforeach</div></dialog>
<section class="site-container grid gap-6 py-12 lg:grid-cols-3">
    <a href="{{ url('artigos-dom-paulo') }}" class="relative self-start"><img src="{{ asset('assets/site/capa-dom-paulo.png') }}" class="w-full rounded-md" alt="Dom Paulo Mendes Peixoto"><span class="bishop-caption">Veja todos os artigos de Dom Paulo Mendes Peixoto</span></a>
    <div class="lg:col-span-2"><div class="my-12 flex items-center justify-between gap-3"><div class="text-right"><p class="section-eyebrow">Artigos de</p><h2 class="section-title pl-5">Dom Paulo</h2></div><a class="flex items-center font-bold text-brand-red" href="https://open.spotify.com/show/7kduSUGP6jlDIPLACcJOSC" target="_blank" rel="noopener"><i class="fa-brands fa-spotify mr-1 text-[40px]" aria-hidden="true"></i> OUÇA NO SPOTIFY</a></div>
    <p class="text-xl font-bold text-[#212529]">Reflexões e mensagens do Arcebispo de Uberaba, Dom Paulo, sobre fé, vida e evangelização.</p><div class="my-8 grid gap-6 md:grid-cols-3">@foreach($articles as $item) @include('site.partials.listing-card',['module'=>['source'=>'artigo']]) @endforeach</div><div class="flex justify-end"><a href="{{ url('artigos-dom-paulo') }}" class="outline-red-button"><i class="fa-solid fa-plus" aria-hidden="true"></i> Ver mais artigos</a></div></div>
</section>
<div class="pt-12"><section class="radio-background"><div class="site-container grid items-center gap-6 text-center md:grid-cols-3"><div class="md:col-span-2"><h2 class="radio-title">Rádios Online</h2><p class="mb-4 text-white uppercase">Acompanhe a programação das Rádios e conecte-se com fé, informação e música.</p></div><div data-card-carousel data-autoplay class="min-w-0"><div class="carousel-track radio-track">
    @foreach([['radio/metropolitana','radio-metropolitana.png','Rádio Metropolitana'],['https://www.romafm.com.br','radio-roma.png','Rádio Roma FM'],['http://play.radios.com.br/65809/','radio-clube.png','Rádio Beira Rio 87.9'],['https://radiosacramentofm.com.br','radio-sacramento.png','Rádio Sacramento FM']] as [$link,$image,$label])<a class="carousel-tile" href="{{ Str::startsWith($link,'http')?$link:url($link) }}"><img class="mx-auto w-full max-w-[300px]" src="{{ asset('assets/site/'.$image) }}" alt="{{ $label }}"></a>@endforeach
</div><div data-carousel-dots class="carousel-dots" aria-label="Selecionar rádio"></div></div></div></section></div>
<section class="bg-[#f8f9fa] py-12"><div class="site-container"><p class="section-eyebrow">Fique por Dentro das</p><h2 class="section-title pl-5">Notícias da Arquidiocese</h2><div class="my-8 grid gap-6 md:grid-cols-2 lg:grid-cols-4">@foreach($news as $item) @include('site.partials.card') @endforeach</div><div class="my-4 text-center"><a href="{{ url('noticias') }}" class="solid-red-button"><i class="fa-solid fa-plus" aria-hidden="true"></i> Ver mais notícias</a></div></div></section>
<section class="media-background"><div class="site-container grid gap-6 md:grid-cols-2">
    <div class="min-w-0"><h2 class="mb-12 text-center font-display text-[32px] text-white"><a href="{{ url('videos') }}"><i class="fa-solid fa-circle-play" aria-hidden="true"></i> Galeria de Vídeos</a></h2><div data-card-carousel><div class="carousel-track media-track">
        @foreach($videos as $video)<article class="carousel-tile media-card"><div class="relative"><img src="{{ $video->thumbnail ?: 'https://i.ytimg.com/vi/'.$video->video_id.'/hqdefault.jpg' }}" alt="{{ $video->title }}" loading="lazy"><span class="absolute top-2 right-2 rounded bg-black/50 px-2 py-1 text-white"><i class="fa-solid fa-clock" aria-hidden="true"></i> {{ $video->duration ?? '00:00' }}</span><a class="video-play" data-video href="https://www.youtube.com/watch?v={{ $video->video_id }}" aria-label="Assistir {{ $video->title }}"><i class="fa-solid fa-play" aria-hidden="true"></i></a></div><div class="flex-1 p-4"><h3 class="mb-2 text-xl leading-[1.2]">{{ $video->title }}</h3><p class="mt-4 flex justify-between gap-2 text-sm text-[#6c757d]"><span><i class="fa-regular fa-eye" aria-hidden="true"></i> {{ number_format((int)($video->views ?? 0)) }}</span><span><i class="fa-solid fa-calendar-days" aria-hidden="true"></i> {{ str_contains($video->published_at ?? '', 'T') ? \Carbon\CarbonImmutable::parse($video->published_at)->format('d/m/Y') : $video->published_at }}</span></p></div><div class="px-4 pb-4"><a class="outline-red-button block text-center" data-video href="https://www.youtube.com/watch?v={{ $video->video_id }}"><i class="fa-solid fa-play mr-2" aria-hidden="true"></i> Assistir Agora</a></div></article>@endforeach
    </div><div data-carousel-dots class="carousel-dots" aria-label="Selecionar vídeos"></div></div></div>
    <div class="min-w-0"><h2 class="mb-12 text-center font-display text-[32px] text-white"><a href="{{ url('galerias') }}"><i class="fa-solid fa-camera" aria-hidden="true"></i> Galeria de Fotos</a></h2><div data-card-carousel><div class="carousel-track media-track">
        @foreach($galleries as $gallery)<article class="carousel-tile media-card"><a href="{{ $gallery->public_url }}"><img src="{{ $gallery->thumbnail_url }}" alt="{{ $gallery->display_title }}" loading="lazy"></a><div class="flex-1 p-4"><h3 class="mb-2 text-xl leading-[1.2]">{{ $gallery->display_title }}</h3><p class="mt-4 flex justify-between gap-2 text-sm text-[#6c757d]"><span><i class="fa-regular fa-eye" aria-hidden="true"></i> {{ number_format((int)$gallery->visits) }}</span><span><i class="fa-solid fa-calendar-days" aria-hidden="true"></i> {{ $gallery->created_at?->format('d/m/Y') }}</span></p></div><div class="px-4 pb-4"><a class="block rounded border border-[#0d6efd] px-3 py-1.5 text-center text-brand-blue" href="{{ $gallery->public_url }}"><i class="fa-solid fa-images mr-2" aria-hidden="true"></i> Ver Fotos</a></div></article>@endforeach
    </div><div data-carousel-dots class="carousel-dots" aria-label="Selecionar galerias"></div></div></div>
</div></section>
@endsection
