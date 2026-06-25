@extends('layouts.app')

@section('title', 'Edit Checkpoint | Campus Patrol Monitor')

@php
    $buildingTypeOptions = \App\Models\Checkpoint::buildingTypeOptions();
    $mapIconOptions = \App\Models\Checkpoint::mapIconOptions();
@endphp

@push('head')
    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/ol@10.6.1/ol.css"
    >
    <style>
        .checkpoint-picker-shell {
            border: 1px solid var(--line);
            border-radius: 14px;
            overflow: hidden;
            background: #f8fbff;
        }

        .checkpoint-picker-map {
            min-height: 300px;
            height: 36vh;
            max-height: 430px;
        }

        .checkpoint-picker-meta {
            border-top: 1px solid var(--line);
            padding: 9px 10px;
            background: #fff;
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            align-items: center;
            justify-content: space-between;
        }

        .polygon-tools {
            display: none;
            flex-direction: row;
            gap: 8px;
            flex-wrap: wrap;
            margin-top: 8px;
        }

        .polygon-tools .btn {
            width: auto;
            text-align: center;
            justify-content: center;
            font-size: 0.84rem;
            padding: 10px 14px;
        }

        @media (max-width: 700px) {
            .polygon-tools .btn {
                font-size: 0.8rem;
                padding: 9px 12px;
            }
        }

    </style>
@endpush

@section('content')
    <section class="panel">
        <h1 class="page-title">Edit Checkpoint</h1>
        <p class="subtle">Update QR checkpoint details and polygon geofence boundary.</p>
    </section>

    <section class="panel" style="margin-top: 14px;">
        <form method="POST" action="{{ route('admin.checkpoints.update', $checkpoint) }}" class="grid">
            @csrf
            @method('PUT')

            <div>
                <label class="field-label" for="name">Checkpoint Name</label>
                <input class="input" id="name" name="name" value="{{ old('name', $checkpoint->name) }}" required>
            </div>

            <input type="hidden" id="geofence_type" name="geofence_type" value="polygon">
            <input type="hidden" id="geofence_radius_m" name="geofence_radius_m" value="{{ old('geofence_radius_m', $checkpoint->geofence_radius_m) }}">

            <div>
                <label class="field-label" for="description">Description</label>
                <textarea class="input" id="description" name="description" rows="3">{{ old('description', $checkpoint->description) }}</textarea>
            </div>

            <div class="grid two">
                <div>
                    <label class="field-label" for="building_type">Location Type</label>
                    <input
                        class="input"
                        id="building_type"
                        name="building_type"
                        list="buildingTypeSuggestions"
                        value="{{ old('building_type', $checkpoint->building_type ?: 'Building') }}"
                        placeholder="Example: Fishpond Area"
                    >
                    <datalist id="buildingTypeSuggestions">
                        @foreach ($buildingTypeOptions as $typeKey => $typeLabel)
                            <option value="{{ $typeLabel }}">
                        @endforeach
                    </datalist>
                    <p class="subtle" style="margin: 6px 0 0;">You can type your own category name.</p>
                </div>
                <div>
                    <label class="field-label" for="map_icon">Map Icon</label>
                    <input
                        class="input"
                        id="map_icon"
                        name="map_icon"
                        list="mapIconSuggestions"
                        value="{{ old('map_icon', $checkpoint->map_icon ?: 'pin') }}"
                        placeholder="Example: FSH or BLD"
                    >
                    <datalist id="mapIconSuggestions">
                        @foreach ($mapIconOptions as $iconKey => $iconLabel)
                            <option value="{{ $iconKey }}">{{ $iconLabel }}</option>
                        @endforeach
                    </datalist>
                    <p class="subtle" style="margin: 6px 0 0;">Type your own plain icon code (text only). Example: FSH, BLD, LAB, GATE.</p>
                </div>
            </div>

            <div class="grid two">
                <div>
                    <label class="field-label" for="latitude">Latitude</label>
                    <input class="input" id="latitude" type="number" step="0.0000001" name="latitude" value="{{ old('latitude', $checkpoint->latitude) }}" required>
                </div>
                <div>
                    <label class="field-label" for="longitude">Longitude</label>
                    <input class="input" id="longitude" type="number" step="0.0000001" name="longitude" value="{{ old('longitude', $checkpoint->longitude) }}" required>
                </div>
            </div>

            <div>
                <div class="actions" style="justify-content: space-between; margin-bottom: 8px;">
                    <label class="field-label" style="margin: 0;">Map Coordinate Picker</label>
                    <button type="button" class="btn btn-secondary" id="useCurrentLocationBtn">Use My Location</button>
                </div>
                <p class="subtle" style="margin: 0 0 8px;">
                    Draw and modify the polygon boundary for this building.
                </p>
                <div id="polygonTools" class="polygon-tools">
                    <button type="button" id="drawPolygonBtn" class="btn btn-secondary">Draw Geofence</button>
                    <button type="button" id="modifyPolygonBtn" class="btn btn-secondary">Edit Area</button>
                    <button type="button" id="clearPolygonBtn" class="btn btn-secondary">Clear Area</button>
                </div>
                <div class="checkpoint-picker-shell">
                    <div id="checkpointPickerMap" class="checkpoint-picker-map"></div>
                    <div class="checkpoint-picker-meta">
                        <span class="subtle" id="checkpointPickerHint">Tip: click Draw Geofence then outline the building boundary.</span>
                        <span id="geofenceModeTag" class="tag good">Polygon Mode</span>
                    </div>
                </div>
            </div>

            <input
                type="hidden"
                id="geofence_polygon"
                name="geofence_polygon"
                value="{{ old('geofence_polygon', $checkpoint->geofence_polygon ? json_encode($checkpoint->geofence_polygon) : '') }}"
            >

            <label style="display: inline-flex; gap: 8px; align-items: center;">
                <input type="checkbox" name="is_active" value="1" {{ old('is_active', $checkpoint->is_active) ? 'checked' : '' }}>
                Active checkpoint
            </label>

            <div class="actions">
                <button class="btn" type="submit">Update Checkpoint</button>
                <a href="{{ route('admin.checkpoints.index') }}" class="btn btn-secondary">Back</a>
                <a href="{{ route('admin.checkpoints.show', $checkpoint) }}" class="btn btn-secondary">View QR</a>
            </div>
        </form>
    </section>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/ol@10.6.1/dist/ol.js"></script>
    <script>
        (() => {
            const mapElement = document.getElementById('checkpointPickerMap');
            const latInput = document.getElementById('latitude');
            const lngInput = document.getElementById('longitude');
            const radiusInput = document.getElementById('geofence_radius_m');
            const geofenceTypeInput = document.getElementById('geofence_type');
            const geofencePolygonInput = document.getElementById('geofence_polygon');
            const useCurrentLocationBtn = document.getElementById('useCurrentLocationBtn');
            const hint = document.getElementById('checkpointPickerHint');
            const polygonTools = document.getElementById('polygonTools');
            const drawPolygonBtn = document.getElementById('drawPolygonBtn');
            const modifyPolygonBtn = document.getElementById('modifyPolygonBtn');
            const clearPolygonBtn = document.getElementById('clearPolygonBtn');
            const geofenceModeTag = document.getElementById('geofenceModeTag');

            if (!mapElement || !latInput || !lngInput || !radiusInput || !geofenceTypeInput || !geofencePolygonInput || typeof ol === 'undefined') {
                return;
            }

            const defaultCenter = [124.9657746, 10.3555845];
            const parseNumber = (value) => {
                const parsed = Number(value);
                return Number.isFinite(parsed) ? parsed : null;
            };
            const toRadians = (value) => value * (Math.PI / 180);
            const toDegrees = (value) => value * (180 / Math.PI);
            const createGeodesicRing = (lng, lat, radiusMeters, segments = 72) => {
                const earthRadius = 6371008.8;
                const angularDistance = Math.max(0, Number(radiusMeters)) / earthRadius;
                const latRad = toRadians(lat);
                const lngRad = toRadians(lng);
                const ring = [];

                for (let index = 0; index <= segments; index += 1) {
                    const bearing = (2 * Math.PI * index) / segments;
                    const sinLat = (
                        Math.sin(latRad) * Math.cos(angularDistance) +
                        Math.cos(latRad) * Math.sin(angularDistance) * Math.cos(bearing)
                    );
                    const nextLatRad = Math.asin(Math.max(-1, Math.min(1, sinLat)));
                    const y = Math.sin(bearing) * Math.sin(angularDistance) * Math.cos(latRad);
                    const x = Math.cos(angularDistance) - Math.sin(latRad) * Math.sin(nextLatRad);
                    const nextLngRad = lngRad + Math.atan2(y, x);
                    const normalizedLng = ((nextLngRad + (3 * Math.PI)) % (2 * Math.PI)) - Math.PI;
                    ring.push([toDegrees(normalizedLng), toDegrees(nextLatRad)]);
                }

                return ring.map((coordinate) => ol.proj.fromLonLat(coordinate));
            };

            const pointSource = new ol.source.Vector();
            const circleSource = new ol.source.Vector();
            const polygonSource = new ol.source.Vector();

            const map = new ol.Map({
                target: mapElement,
                layers: [
                    new ol.layer.Tile({
                        source: new ol.source.XYZ({
                            url: 'https://mt1.google.com/vt/lyrs=s&x={x}&y={y}&z={z}',
                            maxZoom: 21,
                            crossOrigin: 'anonymous',
                        }),
                    }),
                    new ol.layer.Vector({
                        source: polygonSource,
                        style: new ol.style.Style({
                            fill: new ol.style.Fill({ color: 'rgba(56, 189, 248, 0.25)' }),
                            stroke: new ol.style.Stroke({ color: '#0369a1', width: 2.4 }),
                        }),
                    }),
                    new ol.layer.Vector({ source: circleSource }),
                    new ol.layer.Vector({ source: pointSource }),
                ],
                view: new ol.View({
                    center: ol.proj.fromLonLat(defaultCenter),
                    zoom: 17,
                }),
            });

            let marker = null;
            let circle = null;
            let drawInteraction = null;
            let modifyInteraction = null;

            const ensureMarker = (projectedCoordinate) => {
                if (marker) {
                    marker.getGeometry().setCoordinates(projectedCoordinate);
                    return;
                }

                marker = new ol.Feature({
                    geometry: new ol.geom.Point(projectedCoordinate),
                });
                marker.setStyle(new ol.style.Style({
                    image: new ol.style.Circle({
                        radius: 7,
                        fill: new ol.style.Fill({ color: '#0284c7' }),
                        stroke: new ol.style.Stroke({ color: '#ffffff', width: 2 }),
                    }),
                }));
                pointSource.addFeature(marker);
            };

            const clearCircle = () => {
                circleSource.clear();
                circle = null;
            };

            const ensureCircle = (lng, lat, radius) => {
                const ring = createGeodesicRing(lng, lat, radius);
                if (circle) {
                    circle.getGeometry().setCoordinates([ring]);
                    return;
                }

                circle = new ol.Feature({
                    geometry: new ol.geom.Polygon([ring]),
                });
                circle.setStyle(new ol.style.Style({
                    fill: new ol.style.Fill({ color: 'rgba(103, 232, 249, 0.24)' }),
                    stroke: new ol.style.Stroke({ color: '#0284c7', width: 2 }),
                }));
                circleSource.addFeature(circle);
            };

            const setCoordinateInputs = (lng, lat) => {
                latInput.value = Number(lat).toFixed(7);
                lngInput.value = Number(lng).toFixed(7);
            };

            const getPolygonCoordinates = () => {
                const features = polygonSource.getFeatures();
                if (!features.length) return [];

                const geometry = features[0].getGeometry();
                if (!(geometry instanceof ol.geom.Polygon)) return [];

                const ring = geometry.getCoordinates()[0];
                if (!Array.isArray(ring) || ring.length < 4) return [];

                const points = ring.slice(0, -1).map((coordinate) => {
                    const [lng, lat] = ol.proj.toLonLat(coordinate);
                    return {
                        lat: Number(lat.toFixed(7)),
                        lng: Number(lng.toFixed(7)),
                    };
                });

                return points;
            };

            const updatePolygonInputAndCenter = () => {
                const points = getPolygonCoordinates();
                if (points.length < 3) {
                    geofencePolygonInput.value = '';
                    return;
                }

                geofencePolygonInput.value = JSON.stringify(points);

                let latTotal = 0;
                let lngTotal = 0;
                points.forEach((point) => {
                    latTotal += point.lat;
                    lngTotal += point.lng;
                });

                const centerLat = latTotal / points.length;
                const centerLng = lngTotal / points.length;
                setCoordinateInputs(centerLng, centerLat);
                hint.textContent = `Polygon ready: ${points.length} points. Center: ${centerLat.toFixed(7)}, ${centerLng.toFixed(7)}`;
            };

            const removeDrawInteraction = () => {
                if (!drawInteraction) return;
                map.removeInteraction(drawInteraction);
                drawInteraction = null;
            };

            const setModifyInteraction = (enabled) => {
                if (modifyInteraction) {
                    map.removeInteraction(modifyInteraction);
                    modifyInteraction = null;
                }

                if (!enabled) {
                    if (modifyPolygonBtn) {
                        modifyPolygonBtn.textContent = 'Edit Area';
                    }
                    return;
                }

                modifyInteraction = new ol.interaction.Modify({ source: polygonSource });
                map.addInteraction(modifyInteraction);
                modifyInteraction.on('modifyend', () => {
                    updatePolygonInputAndCenter();
                });
                if (modifyPolygonBtn) {
                    modifyPolygonBtn.textContent = 'Stop Editing';
                }
            };

            const startPolygonDraw = () => {
                removeDrawInteraction();
                setModifyInteraction(false);

                polygonSource.clear();
                geofencePolygonInput.value = '';

                drawInteraction = new ol.interaction.Draw({
                    source: polygonSource,
                    type: 'Polygon',
                });

                map.addInteraction(drawInteraction);
                hint.textContent = 'Drawing geofence area. Click points around the building, then double-click to finish.';

                drawInteraction.on('drawend', () => {
                    removeDrawInteraction();
                    updatePolygonInputAndCenter();
                    setModifyInteraction(true);
                });
            };

            const clearPolygon = () => {
                removeDrawInteraction();
                setModifyInteraction(false);
                polygonSource.clear();
                geofencePolygonInput.value = '';
                hint.textContent = 'Polygon cleared. Draw a new polygon for this checkpoint.';
            };

            const renderPolygonFromInput = (shouldCenter = false) => {
                const raw = geofencePolygonInput.value;
                if (!raw) return false;

                let parsed;
                try {
                    parsed = JSON.parse(raw);
                } catch (error) {
                    return false;
                }

                if (!Array.isArray(parsed) || parsed.length < 3) {
                    return false;
                }

                const ring = parsed
                    .filter((point) => typeof point?.lat === 'number' && typeof point?.lng === 'number')
                    .map((point) => ol.proj.fromLonLat([point.lng, point.lat]));

                if (ring.length < 3) return false;

                ring.push(ring[0]);
                polygonSource.clear();
                polygonSource.addFeature(new ol.Feature({
                    geometry: new ol.geom.Polygon([ring]),
                }));

                updatePolygonInputAndCenter();

                if (shouldCenter) {
                    const extent = polygonSource.getExtent();
                    if (!ol.extent.isEmpty(extent)) {
                        map.getView().fit(extent, {
                            padding: [30, 30, 30, 30],
                            maxZoom: 19,
                            duration: 220,
                        });
                    }
                }

                return true;
            };

            const updateMarkerAndCircleFromInputs = (shouldCenter = false) => {
                const lat = parseNumber(latInput.value);
                const lng = parseNumber(lngInput.value);
                const radius = Math.max(5, parseNumber(radiusInput.value) ?? 20);

                if (lat === null || lng === null) {
                    return;
                }

                const projected = ol.proj.fromLonLat([lng, lat]);
                ensureMarker(projected);
                ensureCircle(lng, lat, radius);
                if (shouldCenter) {
                    map.getView().animate({ center: projected, duration: 220, zoom: 18 });
                }
            };

            const applyGeofenceMode = () => {
                const mode = geofenceTypeInput.value;
                if (mode === 'polygon') {
                    polygonTools.style.display = 'flex';
                    radiusInput.readOnly = true;
                    radiusInput.style.background = '#f1f5f9';
                    geofenceModeTag.textContent = 'Polygon Mode';
                    geofenceModeTag.className = 'tag good';
                    clearCircle();

                    const rendered = renderPolygonFromInput(false);
                    if (!rendered) {
                        hint.textContent = 'Polygon mode active. Click "Draw Geofence" to outline the building.';
                    }
                    return;
                }

                polygonTools.style.display = 'none';
                radiusInput.readOnly = false;
                radiusInput.style.background = '#ffffff';
                geofenceModeTag.textContent = 'Circle Mode';
                geofenceModeTag.className = 'tag warn';
                removeDrawInteraction();
                setModifyInteraction(false);
                polygonSource.clear();
                geofencePolygonInput.value = '';
                updateMarkerAndCircleFromInputs(false);
                hint.textContent = 'Circle mode active. Click map to pin center and set radius.';
            };

            map.on('singleclick', (event) => {
                if (geofenceTypeInput.value === 'polygon') {
                    return;
                }
                const [lng, lat] = ol.proj.toLonLat(event.coordinate);
                setCoordinateInputs(lng, lat);
                updateMarkerAndCircleFromInputs();
                hint.textContent = `Pinned: ${lat.toFixed(7)}, ${lng.toFixed(7)}`;
            });

            [latInput, lngInput].forEach((input) => {
                input.addEventListener('change', () => updateMarkerAndCircleFromInputs(true));
                input.addEventListener('blur', () => updateMarkerAndCircleFromInputs(false));
            });

            radiusInput.addEventListener('input', () => updateMarkerAndCircleFromInputs(false));
            radiusInput.addEventListener('change', () => updateMarkerAndCircleFromInputs(false));

            geofenceTypeInput.addEventListener('change', applyGeofenceMode);

            drawPolygonBtn?.addEventListener('click', () => {
                geofenceTypeInput.value = 'polygon';
                applyGeofenceMode();
                startPolygonDraw();
            });

            modifyPolygonBtn?.addEventListener('click', () => {
                if (geofenceTypeInput.value !== 'polygon') {
                    geofenceTypeInput.value = 'polygon';
                    applyGeofenceMode();
                }
                const currentlyActive = !!modifyInteraction;
                setModifyInteraction(!currentlyActive);
            });

            clearPolygonBtn?.addEventListener('click', () => {
                clearPolygon();
            });

            if (useCurrentLocationBtn) {
                useCurrentLocationBtn.addEventListener('click', () => {
                    if (!navigator.geolocation) {
                        hint.textContent = 'Geolocation is not available in this browser.';
                        return;
                    }

                    hint.textContent = 'Getting your current location...';
                    navigator.geolocation.getCurrentPosition(
                        (position) => {
                            const lat = position.coords.latitude;
                            const lng = position.coords.longitude;
                            if (geofenceTypeInput.value === 'polygon') {
                                map.getView().animate({
                                    center: ol.proj.fromLonLat([lng, lat]),
                                    duration: 220,
                                    zoom: 19,
                                });
                                hint.textContent = `Location found: ${lat.toFixed(7)}, ${lng.toFixed(7)}. Draw polygon around the building.`;
                            } else {
                                setCoordinateInputs(lng, lat);
                                updateMarkerAndCircleFromInputs(true);
                                hint.textContent = `Using your location: ${lat.toFixed(7)}, ${lng.toFixed(7)}`;
                            }
                        },
                        () => {
                            hint.textContent = 'Could not access current location. Please allow location permission.';
                        },
                        { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
                    );
                });
            }

            const initialLat = parseNumber(latInput.value);
            const initialLng = parseNumber(lngInput.value);

            if (initialLat !== null && initialLng !== null) {
                updateMarkerAndCircleFromInputs(true);
                hint.textContent = `Pinned: ${initialLat.toFixed(7)}, ${initialLng.toFixed(7)}`;
            }

            applyGeofenceMode();
            if (geofenceTypeInput.value === 'polygon') {
                renderPolygonFromInput(true);
            }
        })();
    </script>
@endpush
