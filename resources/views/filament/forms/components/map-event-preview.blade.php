<div data-map-preview>
    <iframe
        title="Prévia da localização do evento no mapa"
        src="{{ $url }}"
        loading="lazy"
        style="display: block; width: 100%; height: 288px; border: 1px solid #d1d5db; border-radius: 8px;"
    ></iframe>

    <div style="margin-top: 12px;">
        <x-filament::button type="button" color="gray" icon="heroicon-o-arrows-pointing-out" x-on:click="$el.closest('[data-map-preview]').querySelector('dialog').showModal()">
            Ampliar mapa
        </x-filament::button>
    </div>

    <dialog
        data-map-dialog
        aria-label="Mapa ampliado do local do evento"
        style="position: fixed; inset: 0; margin: auto; width: min(95vw, 1200px); max-width: none; height: min(90vh, 850px); max-height: none; padding: 0; border: 0; border-radius: 12px; overflow: hidden; background: #fff; color: #111827; box-shadow: 0 24px 60px rgba(0, 0, 0, .3);"
    >
        <div style="box-sizing: border-box; display: flex; align-items: center; justify-content: space-between; gap: 16px; height: 64px; padding: 12px 16px; border-bottom: 1px solid #e5e7eb;">
            <h2 style="margin: 0; font-size: 16px; font-weight: 600;">Ponto do evento</h2>
            <x-filament::button type="button" color="gray" x-on:click="$el.closest('dialog').close()">Fechar</x-filament::button>
        </div>
        <iframe
            title="Local do evento no mapa ampliado"
            src="{{ $url }}"
            loading="lazy"
            style="display: block; width: 100%; height: calc(100% - 64px); border: 0;"
        ></iframe>
    </dialog>
</div>

<style>
    dialog[data-map-dialog]::backdrop { background: rgba(0, 0, 0, .7); }
</style>
