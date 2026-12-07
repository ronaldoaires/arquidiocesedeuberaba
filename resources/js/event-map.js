const locate = (onSuccess, onError) => {
    if (!navigator.geolocation) {
        onError('Seu navegador não disponibiliza a localização. Você pode consultar todos os eventos na lista.');
        return;
    }

    navigator.geolocation.getCurrentPosition(
        ({ coords }) => onSuccess(coords.latitude, coords.longitude),
        () => onError('Não foi possível obter sua localização. Verifique a permissão do navegador ou consulte a lista.'),
        { enableHighAccuracy: false, timeout: 10000, maximumAge: 300000 },
    );
};

const section = document.querySelector('[data-event-map]');
if (section) {
    const list = section.querySelector('[data-event-map-list]');
    const status = section.querySelector('[data-location-status]');
    const locationButton = section.querySelector('[data-use-location]');
    const mapElement = section.querySelector('[data-event-map-canvas]');
    const leaflet = window.L;
    const map = leaflet ? leaflet.map(mapElement, { scrollWheelZoom: false }).setView([-19.7477, -47.9319], 11) : null;
    const markers = map ? leaflet.layerGroup().addTo(map) : null;
    let userMarker = null;

    if (map) {
        leaflet.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        }).addTo(map);
    } else {
        mapElement.textContent = 'O mapa está indisponível no momento. Os eventos continuam acessíveis na lista ao lado.';
        mapElement.classList.add('grid', 'place-items-center', 'p-6', 'text-center');
    }

    const renderMarkers = (userLocation = null) => {
        if (!map) return;
        markers.clearLayers();
        userMarker?.remove();
        userMarker = null;
        const points = [];

        list.querySelectorAll('[data-map-event]').forEach((item) => {
            const latitude = Number(item.dataset.latitude);
            const longitude = Number(item.dataset.longitude);
            if (!Number.isFinite(latitude) || !Number.isFinite(longitude)) return;
            const point = [latitude, longitude];
            const color = item.dataset.featured === 'true' ? '#aa7620' : '#8f3234';
            const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="32" height="42" viewBox="0 0 32 42"><path d="M16 1C7.7 1 1 7.7 1 16c0 11.2 15 25 15 25s15-13.8 15-25C31 7.7 24.3 1 16 1Z" fill="${color}" stroke="#fff" stroke-width="2"/><circle cx="16" cy="16" r="5.5" fill="#fff"/></svg>`;
            const marker = leaflet.marker(point, {
                icon: leaflet.icon({
                    iconUrl: `data:image/svg+xml,${encodeURIComponent(svg)}`,
                    iconSize: [32, 42],
                    iconAnchor: [16, 41],
                    tooltipAnchor: [0, -36],
                }),
                title: `Abrir evento: ${item.dataset.title}`,
                alt: `Abrir evento: ${item.dataset.title}`,
                bubblingMouseEvents: false,
            }).addTo(markers);
            const tooltip = document.createElement('span');
            tooltip.textContent = item.dataset.title;
            marker.bindTooltip(tooltip);
            marker.on('click', () => { window.location.href = item.dataset.url; });
            points.push(point);
        });

        if (userLocation) {
            userMarker = leaflet.circleMarker(userLocation, {
                radius: 8, color: '#fff', weight: 2, fillColor: '#0e4166', fillOpacity: 1,
            }).addTo(map);
            userMarker.bindTooltip('Sua localização');
            points.push(userLocation);
        }

        if (points.length === 1) map.setView(points[0], 12);
        else if (points.length > 1) map.fitBounds(points, { padding: [28, 28], maxZoom: 11 });
        map.invalidateSize();
    };

    renderMarkers();
    locationButton.addEventListener('click', () => {
        locationButton.disabled = true;
        status.textContent = 'Obtendo sua localização…';
        locate(async (latitude, longitude) => {
            try {
                const url = new URL(section.dataset.nearbyUrl, window.location.origin);
                url.searchParams.set('latitude', latitude);
                url.searchParams.set('longitude', longitude);
                const response = await fetch(url, { headers: { Accept: 'application/json' } });
                if (!response.ok) throw new Error('Nearby events unavailable');
                const result = await response.json();
                list.innerHTML = result.html;
                renderMarkers([latitude, longitude]);
                status.textContent = result.count === 1 ? 'Mostrando o evento mais próximo de você.' : `Mostrando ${result.count} eventos próximos de você.`;
            } catch {
                status.textContent = 'Não foi possível carregar os eventos próximos. A lista completa continua disponível.';
            } finally {
                locationButton.disabled = false;
            }
        }, (message) => {
            status.textContent = message;
            locationButton.disabled = false;
        });
    });
}

const nearbyListButton = document.querySelector('[data-nearby-list]');
if (nearbyListButton) {
    const status = document.querySelector('[data-nearby-list-status]');
    nearbyListButton.addEventListener('click', () => {
        nearbyListButton.disabled = true;
        status.textContent = 'Obtendo sua localização…';
        locate((latitude, longitude) => {
            const url = new URL(window.location.href);
            url.searchParams.set('latitude', latitude);
            url.searchParams.set('longitude', longitude);
            url.searchParams.delete('page');
            window.location.href = url.toString();
        }, (message) => {
            status.textContent = message;
            nearbyListButton.disabled = false;
        });
    });
}
