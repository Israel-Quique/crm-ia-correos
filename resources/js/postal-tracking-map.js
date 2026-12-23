import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import world from 'world-atlas/countries-110m.json';
import { feature } from 'topojson-client';
import isoCountries from 'i18n-iso-countries';
import spanishCountryNames from 'i18n-iso-countries/langs/es.json';

isoCountries.registerLocale(spanishCountryNames);

const cities = {
    'SANTA CRUZ DE LA SIERRA': [-17.7833, -63.1821],
    COCHABAMBA: [-17.3895, -66.1568],
    IVIRGARZAMA: [-16.2333, -64.85],
    'LA PAZ': [-16.4897, -68.1193],
    SUCRE: [-19.0196, -65.2619],
    TRINIDAD: [-14.8333, -64.9000],
    ORURO: [-17.9667, -67.1167],
    POTOSI: [-19.5836, -65.7531],
    TARIJA: [-21.5355, -64.7296],
    COBIJA: [-11.0267, -68.7692],
    'EL ALTO': [-16.5047, -68.1633],
    'BUENOS AIRES': [-34.6037, -58.3816],
    'SAO PAULO': [-23.5505, -46.6333],
    SANTIAGO: [-33.4489, -70.6693],
    LIMA: [-12.0464, -77.0428],
    MADRID: [40.4168, -3.7038],
    BARCELONA: [41.3874, 2.1686],
    'NEW YORK': [40.7128, -74.0060],
    MIAMI: [25.7617, -80.1918],
    LONDON: [51.5072, -0.1276],
    PARIS: [48.8566, 2.3522],
    TOKYO: [35.6762, 139.6503],
};

const features = feature(world, world.objects.countries).features;
const countryLayers = new Map();

for (const country of features) {
    const numericCode = String(country.id).padStart(3, '0');
    const countryCode = isoCountries.numericToAlpha2(numericCode);
    if (countryCode) {
        country.properties.countryCode = countryCode;
    }
}

const countryName = (code) => (code ? isoCountries.getName(code, 'es') || code : '');

function locationKey(location) {
    const country = String(location.country_code || '').toUpperCase();
    const city = String(location.city || '').toUpperCase();

    return country ? `${country}:${city}` : `:${city}:${String(location.label || '').toUpperCase()}`;
}

function locationPoint(location) {
    const cityKey = String(location.city || '').toUpperCase();
    if (cities[cityKey]) {
        return cities[cityKey];
    }

    const country = countryLayers.get(String(location.country_code || '').toUpperCase());
    if (country) {
        const center = country.getBounds().getCenter();
        return [center.lat, center.lng];
    }

    return null;
}

function popupContent(location, kind, event, date) {
    const container = document.createElement('div');
    const title = document.createElement('strong');
    const detail = document.createElement('div');
    title.textContent = location.city || countryName(location.country_code) || location.label || 'Ubicación registrada';
    detail.textContent = kind === 'planned' ? 'Destino o siguiente punto previsto' : (event || 'Ubicación confirmada por el historial');
    container.append(title, detail);

    if (date) {
        const timestamp = document.createElement('small');
        timestamp.textContent = new Date(date).toLocaleString('es-BO');
        container.append(timestamp);
    }

    return container;
}

window.initPostalTrackingMap = (element, route) => {
    if (!element || element._postalMap) {
        return;
    }

    const international = route.scope === 'internacional';
    const visitedCountries = new Set();
    const plannedCountries = new Set();
    const allLocations = [];

    if (route.origin) {
        allLocations.push({ ...route.origin, kind: 'visited', event: 'Origen registrado' });
        if (route.origin.country_code) visitedCountries.add(route.origin.country_code);
    }

    for (const stop of route.stops || []) {
        allLocations.push(stop);
        if (stop.country_code) {
            (stop.kind === 'visited' ? visitedCountries : plannedCountries).add(stop.country_code);
        }
    }

    if (route.destination) {
        const kind = route.delivered ? 'visited' : 'planned';
        allLocations.push({ ...route.destination, kind, event: route.delivered ? 'Destino alcanzado según el estado del envío' : 'Destino del envío' });
        if (route.destination.country_code) {
            (route.delivered ? visitedCountries : plannedCountries).add(route.destination.country_code);
        }
    }

    if (!international) {
        visitedCountries.add('BO');
    }

    const map = L.map(element, {
        attributionControl: false,
        zoomControl: true,
        scrollWheelZoom: false,
        minZoom: 2,
        maxZoom: 8,
        worldCopyJump: true,
    });

    const countryLayer = L.geoJSON(features, {
        style: (country) => {
            const code = country.properties.countryCode;
            const visited = code && visitedCountries.has(code);
            const planned = code && plannedCountries.has(code);

            return {
                color: '#52657c',
                weight: 0.7,
                fillColor: visited ? '#2d9b78' : (planned ? '#bd8730' : '#1a2a3e'),
                fillOpacity: visited || planned ? 0.9 : 0.82,
            };
        },
        onEachFeature: (country, layer) => {
            const code = country.properties.countryCode;
            if (code) {
                countryLayers.set(code, layer);
            }
            layer.bindTooltip(countryName(code) || country.properties.name, { sticky: true, opacity: 0.92 });
        },
    }).addTo(map);

    const positions = [];
    const orderedPoints = [];

    for (const location of allLocations) {
        const point = locationPoint(location);
        if (!point) {
            continue;
        }

        const key = locationKey(location);
        const previous = orderedPoints[orderedPoints.length - 1];
        if (previous?.key === key) {
            previous.visited = previous.visited || location.kind === 'visited';
            previous.location = { ...previous.location, ...location };
            continue;
        }

        orderedPoints.push({
            key,
            location,
            point,
            visited: location.kind === 'visited',
        });
        positions.push(point);
    }

    let lastVisitedIndex = -1;
    orderedPoints.forEach((point, index) => {
        if (point.visited) lastVisitedIndex = index;
    });

    const visitedPath = orderedPoints.slice(0, lastVisitedIndex + 1).map((point) => point.point);
    if (visitedPath.length > 1) {
        L.polyline(visitedPath, { color: '#55d6a5', weight: 4, opacity: 0.95 }).addTo(map);
    }

    const pendingPath = orderedPoints.slice(Math.max(lastVisitedIndex, 0)).map((point) => point.point);
    if (pendingPath.length > 1 && lastVisitedIndex < orderedPoints.length - 1) {
        L.polyline(pendingPath, {
            color: '#f0b84c',
            weight: 3,
            opacity: 0.9,
            dashArray: '8 8',
        }).addTo(map);
    }

    orderedPoints.forEach((point) => {
        const marker = L.circleMarker(point.point, {
            radius: point.location.kind === 'visited' ? 7 : 6,
            color: point.visited ? '#b7ffe3' : '#ffe3a3',
            weight: 2,
            fillColor: point.visited ? '#20a875' : '#f0b84c',
            fillOpacity: 1,
        }).addTo(map);
        marker.bindPopup(popupContent(
            point.location,
            point.visited ? 'visited' : 'planned',
            point.location.event,
            point.location.date,
        ));
    });

    if (international && orderedPoints.length > 1) {
        const activeSegment = lastVisitedIndex < orderedPoints.length - 1
            ? [orderedPoints[Math.max(lastVisitedIndex, 0)], orderedPoints[lastVisitedIndex + 1]]
            : [orderedPoints[orderedPoints.length - 2], orderedPoints[orderedPoints.length - 1]];
        const midpoint = [
            (activeSegment[0].point[0] + activeSegment[1].point[0]) / 2,
            (activeSegment[0].point[1] + activeSegment[1].point[1]) / 2,
        ];
        L.marker(midpoint, {
            interactive: false,
            icon: L.divIcon({
                className: 'postal-flight-marker',
                html: '<span aria-hidden="true">✈</span>',
                iconSize: [30, 30],
                iconAnchor: [15, 15],
            }),
        }).addTo(map);
    }

    if (!international) {
        map.fitBounds([[-22.95, -69.65], [-9.65, -57.45]], { padding: [14, 14] });
    } else if (positions.length > 1) {
        map.fitBounds(L.latLngBounds(positions), { padding: [24, 24], maxZoom: 5 });
    } else if (positions.length === 1) {
        map.setView(positions[0], 4);
    } else {
        map.setView([0, -20], 2);
    }

    L.control.attribution({ prefix: false }).addAttribution('Natural Earth · world-atlas').addTo(map);
    element._postalMap = map;
    requestAnimationFrame(() => map.invalidateSize());
};
