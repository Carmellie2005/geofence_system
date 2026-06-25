@extends('layouts.app')

@section('title', 'Checkpoints | Campus Patrol Monitor')

@php
    $checkpointMapPayload = ($mapCheckpoints ?? collect())->map(function ($checkpoint) {
        $iconMeta = $checkpoint->iconMeta();
        return [
            'id' => $checkpoint->id,
            'name' => $checkpoint->name,
            'code' => $checkpoint->code,
            'building_type' => $checkpoint->building_type ?: \App\Models\Checkpoint::BUILDING_TYPE_BUILDING,
            'building_type_label' => $checkpoint->buildingTypeLabel(),
            'map_icon' => $checkpoint->map_icon ?: 'pin',
            'map_icon_label' => $iconMeta['label'],
            'map_icon_badge' => $iconMeta['badge'],
            'map_icon_color' => $iconMeta['color'],
            'latitude' => (float) $checkpoint->latitude,
            'longitude' => (float) $checkpoint->longitude,
            'is_active' => (bool) $checkpoint->is_active,
        ];
    })->values()->all();
@endphp

@push('head')
    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/ol@10.6.1/ol.css"
    >
    <style>
        .checkpoint-map-shell {
            position: relative;
            border: 1px solid var(--line);
            border-radius: 16px;
            overflow: hidden;
            background: #f8fbff;
        }

        .checkpoint-map-canvas {
            min-height: 320px;
            height: 40vh;
            max-height: 500px;
        }

        .checkpoint-map-shell:fullscreen,
        .checkpoint-map-shell:-webkit-full-screen,
        .checkpoint-map-shell.is-maximized {
            border-radius: 0;
            border: 0;
            width: 100vw;
            max-width: 100vw;
        }

        .checkpoint-map-shell:fullscreen .checkpoint-map-canvas,
        .checkpoint-map-shell:-webkit-full-screen .checkpoint-map-canvas {
            min-height: 100vh;
            height: 100vh;
            max-height: 100vh;
        }

        .checkpoint-map-shell.is-maximized {
            position: fixed;
            inset: 0;
            z-index: 2500;
        }

        .checkpoint-map-shell.is-maximized .checkpoint-map-canvas {
            min-height: calc(100vh - 56px);
            height: calc(100vh - 56px);
            max-height: calc(100vh - 56px);
        }

        .checkpoint-map-meta {
            border-top: 1px solid var(--line);
            background: #fff;
            padding: 10px;
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .checkpoint-map-tag {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            border: 1px solid #dbe7f7;
            border-radius: 999px;
            padding: 4px 10px;
            background: #f8fbff;
            font-size: 0.78rem;
            color: #334155;
        }

        .checkpoint-map-tag::before {
            content: "";
            width: 8px;
            height: 8px;
            border-radius: 999px;
            display: inline-block;
        }

        .checkpoint-map-tag.active::before { background: #0ea5e9; }
        .checkpoint-map-tag.inactive::before { background: #94a3b8; }

        .checkpoint-map-click-coords {
            margin-left: auto;
            font-family: "Outfit", sans-serif;
            font-size: 0.78rem;
            color: #334155;
            border: 1px dashed #dbe7f7;
            border-radius: 999px;
            padding: 4px 10px;
            background: #ffffff;
        }

        .ol-viewport,
        .ol-control button {
            font-family: inherit;
        }

        .checkpoint-map-popup {
            min-width: 200px;
            max-width: 250px;
            padding: 8px 10px;
            border-radius: 10px;
            border: 1px solid #dbe7f7;
            background: #ffffff;
            box-shadow: 0 12px 24px rgba(15, 23, 42, 0.18);
            color: #0f172a;
            font-size: 0.78rem;
            line-height: 1.4;
            pointer-events: none;
        }

        .checkpoint-map-popup strong {
            font-size: 0.86rem;
            display: inline-block;
            margin-bottom: 3px;
        }

        .checkpoint-map-editor-row {
            display: grid;
            grid-template-columns: minmax(220px, 340px) minmax(0, 1fr);
            gap: 10px;
            align-items: start;
            margin: 8px 0 10px;
        }

        .checkpoint-map-editor-panel {
            border: 1px solid #dbe7f7;
            border-radius: 12px;
            background: #ffffff;
            padding: 10px;
            display: grid;
            gap: 8px;
        }

        .checkpoint-map-editor-panel .field-label {
            margin-bottom: 0;
        }

        .checkpoint-map-editor-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .checkpoint-map-editor-note {
            border: 1px dashed #dbe7f7;
            border-radius: 12px;
            background: #ffffff;
            padding: 10px 12px;
            font-size: 0.82rem;
            color: #475569;
            min-height: 44px;
            display: flex;
            align-items: center;
        }

        .checkpoint-map-editor-note[data-state="good"] {
            border-color: #86efac;
            color: #166534;
            background: #f0fdf4;
        }

        .checkpoint-map-editor-note[data-state="warn"] {
            border-color: #fcd34d;
            color: #92400e;
            background: #fffbeb;
        }

        .checkpoint-map-editor-note[data-state="bad"] {
            border-color: #fecaca;
            color: #991b1b;
            background: #fef2f2;
        }

        .checkpoint-map-location-prompt {
            position: absolute;
            left: 12px;
            top: 12px;
            z-index: 6;
            max-width: min(92%, 340px);
            pointer-events: none;
            opacity: 0;
            transform: translateY(-6px);
            transition: 160ms ease;
        }

        .checkpoint-map-location-prompt.show {
            opacity: 1;
            transform: translateY(0);
            pointer-events: auto;
        }

        .checkpoint-map-location-card {
            border: 1px solid #dbe7f7;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(4px);
            box-shadow: 0 12px 20px rgba(15, 23, 42, 0.16);
            padding: 10px;
            display: grid;
            gap: 8px;
        }

        .checkpoint-map-location-card strong {
            font-size: 0.86rem;
            color: #0f172a;
            font-family: "Outfit", sans-serif;
        }

        .checkpoint-map-location-card p {
            margin: 0;
            font-size: 0.78rem;
            color: #475569;
            line-height: 1.35;
        }

        .checkpoint-map-location-card .actions {
            justify-content: flex-start;
        }

        @media (max-width: 860px) {
            .checkpoint-map-editor-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
@endpush

@section('content')
    <section class="panel">
        <div style="display: flex; justify-content: space-between; gap: 10px; align-items: center; flex-wrap: wrap;">
            <div>
                <h1 class="page-title">Checkpoint Management</h1>
                <p class="subtle">Create and maintain QR-enabled checkpoints with accurate map coordinates.</p>
            </div>
            <div class="actions">
                <form method="POST" action="{{ route('admin.checkpoints.ai-identify-icons') }}" onsubmit="return confirm('Run AI icon identification for all checkpoints?');">
                    @csrf
                    <button type="submit" class="btn btn-secondary">AI Identify Icons</button>
                </form>
                <a href="{{ route('admin.checkpoints.create') }}" class="btn">Add Checkpoint</a>
            </div>
        </div>

        <form method="GET" class="grid" style="margin-top: 12px; grid-template-columns: 1fr auto;">
            <input type="text" class="input" name="q" value="{{ $search }}" placeholder="Search by name or code">
            <button class="btn btn-secondary" type="submit">Search</button>
        </form>
    </section>

    <section class="panel" style="margin-top: 14px;">
        <div class="actions" style="justify-content: space-between;">
            <h2 style="font-size: 1.02rem; margin: 0;">Checkpoint Map</h2>
            <div class="actions">
                <button type="button" id="locateCheckpointMap" class="btn btn-secondary">Locate Me</button>
                <button type="button" id="maximizeCheckpointMap" class="btn btn-secondary">Maximize Map</button>
                <button type="button" id="toggleAddBuildingMode" class="btn btn-secondary">Add Building</button>
                <span class="subtle">Showing all checkpoints</span>
            </div>
        </div>
        <p class="subtle" style="margin: 6px 0 10px;">
            Visualize each checkpoint coordinate and current location. Add buildings directly on the map when needed.
        </p>
        <div id="checkpointMapEditorStatus" class="checkpoint-map-editor-note" style="margin: 0 0 10px;">
            Add Building mode is available to place new checkpoints on the map.
        </div>
        <div class="checkpoint-map-shell">
            <div id="checkpointGeofenceMap" class="checkpoint-map-canvas"></div>
            <div class="checkpoint-map-meta">
                <span class="checkpoint-map-tag active">Active checkpoint</span>
                <span class="checkpoint-map-tag inactive">Inactive checkpoint</span>
                <span id="checkpointMapClickedCoords" class="checkpoint-map-click-coords">Tap "Locate Me" to use GPS.</span>
            </div>
        </div>
    </section>

    <section class="panel" style="margin-top: 14px;">
        <div style="overflow-x: auto;">
            <table>
                <thead>
                    <tr>
                        <th>Checkpoint</th>
                        <th>Type</th>
                        <th>Icon</th>
                        <th>Code</th>
                        <th>Coordinates</th>
                        <th>Validation</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($checkpoints as $checkpoint)
                        <tr>
                            <td>
                                <strong>{{ $checkpoint->name }}</strong>
                                <div class="subtle">{{ $checkpoint->description ?: 'No description' }}</div>
                            </td>
                            <td>{{ $checkpoint->buildingTypeLabel() }}</td>
                            <td>
                                @php($iconMeta = $checkpoint->iconMeta())
                                <span class="tag good">{{ $checkpoint->map_icon ?: 'pin' }}</span>
                            </td>
                            <td><code>{{ $checkpoint->code }}</code></td>
                            <td>
                                {{ number_format($checkpoint->latitude, 6) }},
                                {{ number_format($checkpoint->longitude, 6) }}
                            </td>
                            <td>GPS + Assignment</td>
                            <td>
                                <span class="tag {{ $checkpoint->is_active ? 'good' : 'bad' }}">
                                    {{ $checkpoint->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td>
                                <div class="actions">
                                    <a class="btn btn-secondary" href="{{ route('admin.checkpoints.show', $checkpoint) }}">QR</a>
                                    <a class="btn btn-secondary" href="{{ route('admin.checkpoints.edit', $checkpoint) }}">Edit</a>
                                    <form action="{{ route('admin.checkpoints.destroy', $checkpoint) }}" method="POST" onsubmit="return confirm('Delete this checkpoint?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="subtle">No checkpoints available yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pagination">{{ $checkpoints->links() }}</div>
    </section>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/ol@10.6.1/dist/ol.js"></script>
    <script type="application/json" id="checkpoint-map-payload">
        {!! json_encode($checkpointMapPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}
    </script>
    <script>
        const getCheckpointMapPayload = () => {
            const payloadElement = document.getElementById('checkpoint-map-payload');
            try {
                const parsed = JSON.parse(payloadElement ? payloadElement.textContent : '[]');
                return Array.isArray(parsed) ? parsed : [];
            } catch (error) {
                return [];
            }
        };

        const showCheckpointMapUnavailable = (message) => {
            const mapElement = document.getElementById('checkpointGeofenceMap');
            if (!mapElement) return;
            mapElement.style.display = 'grid';
            mapElement.style.placeItems = 'center';
            mapElement.style.padding = '16px';
            mapElement.innerHTML = `<p style="margin:0;color:#64748b;font-size:0.86rem;text-align:center;">${message}</p>`;
        };

        const toRadians = (value) => value * (Math.PI / 180);

        const initCheckpointGeofenceMap = () => {
            const mapElement = document.getElementById('checkpointGeofenceMap');
            const clickedCoordsElement = document.getElementById('checkpointMapClickedCoords');
            const locateMapButton = document.getElementById('locateCheckpointMap');
            const maximizeMapButton = document.getElementById('maximizeCheckpointMap');
            const toggleAddBuildingModeButton = document.getElementById('toggleAddBuildingMode');
            const editorStatusElement = document.getElementById('checkpointMapEditorStatus');
            if (!mapElement) return;
            if (typeof ol === 'undefined') {
                showCheckpointMapUnavailable('Map failed to load. Please check your internet connection and refresh.');
                return;
            }

            const checkpointMapData = getCheckpointMapPayload();
            const shouldAutoLocate = new URLSearchParams(window.location.search).get('locate') === '1';
            const mapCreateRoute = @json(route('admin.checkpoints.map.store'));
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const mapShellElement = mapElement.closest('.checkpoint-map-shell');
            let addBuildingMode = false;
            let mapCreateInProgress = false;

            const escapeHtml = (value) => {
                const safe = value === null || value === undefined ? '' : String(value);
                return safe
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');
            };
            const numeric = (value) => {
                const number = Number(value);
                return Number.isFinite(number) ? number : 0;
            };
            const parseCoordinate = (value) => {
                const parsed = Number(value);
                return Number.isFinite(parsed) ? parsed : null;
            };
            const normalizeIconKey = (value) => String(value || '')
                .trim()
                .toLowerCase()
                .replace(/[\s-]+/g, '_');
            const iconGlyphByKey = {
                building: '<path d="M16 31V13h12v18h-2v-5h-8v5h-2zm2-14h2v2h-2zm4 0h2v2h-2zm-4 4h2v2h-2zm4 0h2v2h-2z" fill="#fff"/>',
                admin: '<path d="M22 13l8 3v6c0 5.5-3.6 9.2-8 10.8-4.4-1.6-8-5.3-8-10.8v-6l8-3z" fill="#fff"/>',
                school: '<path d="M10 20l12-5 12 5-12 5-12-5zm4 2.4V27c0 1 3.6 3 8 3s8-2 8-3v-4.6l-8 3.3-8-3.3z" fill="#fff"/>',
                lab: '<path d="M18 13h8v2h-1v5.5l4.8 7.8A2 2 0 0 1 28.1 31H15.9a2 2 0 0 1-1.7-2.7L19 20.5V15h-1v-2zm1.6 11-2.5 4h9.8l-2.5-4h-4.8z" fill="#fff"/>',
                office: '<path d="M16 17h4v-2h4v2h4a2 2 0 0 1 2 2v2H14v-2a2 2 0 0 1 2-2zm-2 5h16v6a2 2 0 0 1-2 2H16a2 2 0 0 1-2-2v-6z" fill="#fff"/>',
                hall: '<path d="M13 15h18v2H13v-2zm2 3h3v9h-3v-9zm5 0h3v9h-3v-9zm5 0h3v9h-3v-9zm-12 10h18v2H13v-2z" fill="#fff"/>',
                court: '<path d="M12 20h20v6H12v-6zm2 2v2h16v-2H14zm8-7a4 4 0 1 1 0 8 4 4 0 0 1 0-8z" fill="#fff"/>',
                dorm: '<path d="M12 22l10-8 10 8v9h-6v-6h-8v6h-6v-9z" fill="#fff"/>',
                library: '<path d="M15 14h4v17h-4V14zm5 1h4v16h-4V15zm5-2h4v18h-4V13z" fill="#fff"/>',
                fishpond: '<path d="M14 25c2-2 4-2 6 0s4 2 6 0 4-2 6 0v2c-2-2-4-2-6 0s-4 2-6 0-4-2-6 0v-2zm8-7c3 0 5 2 5 4s-2 4-5 4-5-2-5-4 2-4 5-4zm0 2.2c-1.4 0-2.5.9-2.5 1.8s1.1 1.8 2.5 1.8 2.5-.9 2.5-1.8-1.1-1.8-2.5-1.8z" fill="#fff"/>',
                gate: '<path d="M14 31V17h4v14h-4zm6 0V17h4v14h-4zm6 0V17h4v14h-4zM13 15h18v2H13v-2zm0 16h18v2H13v-2z" fill="#fff"/>',
                facility: '<path d="M23.8 13l.6 2.3a7.5 7.5 0 0 1 2 .8l2.1-1.1 1.5 2.6-1.8 1.5a7.5 7.5 0 0 1 0 4.2l1.8 1.5-1.5 2.6-2.1-1.1a7.5 7.5 0 0 1-2 .8l-.6 2.3h-3l-.6-2.3a7.5 7.5 0 0 1-2-.8l-2.1 1.1-1.5-2.6 1.8-1.5a7.5 7.5 0 0 1 0-4.2l-1.8-1.5 1.5-2.6 2.1 1.1a7.5 7.5 0 0 1 2-.8l.6-2.3h3zm-1.3 6a3 3 0 1 0 0 6 3 3 0 0 0 0-6z" fill="#fff"/>',
                pin: '<path d="M22 13c-3.3 0-6 2.7-6 6 0 4.3 6 12 6 12s6-7.7 6-12c0-3.3-2.7-6-6-6zm0 8.5a2.5 2.5 0 1 1 0-5 2.5 2.5 0 0 1 0 5z" fill="#fff"/>',
            };
            const resolveCheckpointIconKey = (checkpoint) => {
                const iconKey = normalizeIconKey(checkpoint?.map_icon);
                const buildingTypeKey = normalizeIconKey(checkpoint?.building_type);

                if (iconKey === 'home') return 'dorm';
                if (iconKey === 'gym' || iconKey === 'gymnasium' || iconKey === 'multipurpose_court') return 'court';
                if (iconKey && Object.prototype.hasOwnProperty.call(iconGlyphByKey, iconKey)) return iconKey;
                if (buildingTypeKey === 'dormitory' || buildingTypeKey === 'home') return 'dorm';
                if (buildingTypeKey === 'court' || buildingTypeKey === 'gym' || buildingTypeKey === 'multipurpose_court') return 'court';
                if (buildingTypeKey && Object.prototype.hasOwnProperty.call(iconGlyphByKey, buildingTypeKey)) return buildingTypeKey;
                if (buildingTypeKey === 'admin_building') return 'admin';
                if (buildingTypeKey === 'academic_building') return 'school';
                if (buildingTypeKey === 'other') return 'pin';

                return 'building';
            };
            const buildCheckpointIconDataUrl = (checkpoint, color, isActive) => {
                const resolvedColor = typeof color === 'string' && color.trim() !== '' ? color : '#0ea5e9';
                const iconKey = resolveCheckpointIconKey(checkpoint);
                const iconGlyph = iconGlyphByKey[iconKey] ?? iconGlyphByKey.building;
                const iconOpacity = isActive ? 1 : 0.55;
                const svg = `
                    <svg xmlns="http://www.w3.org/2000/svg" width="44" height="44" viewBox="0 0 44 44">
                        <g opacity="${iconOpacity}">
                            <circle cx="22" cy="22" r="14" fill="${resolvedColor}" stroke="#ffffff" stroke-width="2.2"/>
                            ${iconGlyph}
                        </g>
                    </svg>
                `;

                return `data:image/svg+xml;utf8,${encodeURIComponent(svg)}`;
            };
            const setEditorStatus = (message, state = '') => {
                if (!editorStatusElement) {
                    return;
                }
                editorStatusElement.textContent = message;
                if (state) {
                    editorStatusElement.dataset.state = state;
                } else {
                    delete editorStatusElement.dataset.state;
                }
            };
            const iconColorByKey = {
                building: '#0ea5e9',
                admin: '#2563eb',
                school: '#0891b2',
                lab: '#7c3aed',
                office: '#0369a1',
                hall: '#0f766e',
                court: '#ea580c',
                dorm: '#475569',
                library: '#4338ca',
                fishpond: '#0d9488',
                gate: '#b45309',
                facility: '#1d4ed8',
                pin: '#334155',
            };
            const toTitleCase = (value) => {
                const text = String(value || '').trim();
                if (!text) return 'Building';
                return text
                    .replace(/[_-]+/g, ' ')
                    .split(/\s+/)
                    .filter(Boolean)
                    .map((part) => part.charAt(0).toUpperCase() + part.slice(1))
                    .join(' ');
            };
            const formatBuildingTypeLabel = (rawType) => {
                const normalized = normalizeIconKey(rawType);
                if (normalized === 'admin_building') return 'Admin Building';
                if (normalized === 'academic_building') return 'Academic Building';
                if (normalized === 'dormitory' || normalized === 'home') return 'Dormitory';
                if (normalized === 'court') return 'Court / Gym';
                if (normalized === 'fishpond') return 'Fishpond Area';
                if (normalized === 'facility') return 'Facility';
                if (normalized === 'gate') return 'Gate / Entrance';
                if (normalized === 'other') return 'Other';
                return toTitleCase(normalized || 'building');
            };
            const philippinesCenter = [121.7740, 12.8797];
            const campusCenter = [124.96578, 10.35559];
            const initialZoom = 5;
            const checkpointSource = new ol.source.Vector();
            const checkpointFeatureById = new Map();
            const locationSource = new ol.source.Vector();
            const locationPointStyle = new ol.style.Style({
                image: new ol.style.RegularShape({
                    points: 3,
                    radius: 8,
                    rotation: Math.PI,
                    fill: new ol.style.Fill({ color: '#0f172a' }),
                    stroke: new ol.style.Stroke({ color: '#ffffff', width: 2 }),
                }),
            });
            const addOrUpdateCheckpointFeature = (checkpoint) => {
                const lat = parseCoordinate(checkpoint.latitude);
                const lng = parseCoordinate(checkpoint.longitude);
                if (lat === null || lng === null) {
                    return null;
                }

                const isActive = !!checkpoint.is_active;
                const resolvedIconKey = resolveCheckpointIconKey(checkpoint);
                const baseColor = String(
                    checkpoint.map_icon_color
                    || iconColorByKey[resolvedIconKey]
                    || '#0ea5e9'
                );
                const pointColor = isActive ? baseColor : '#64748b';
                const statusLabel = isActive ? 'Active' : 'Inactive';
                const typeLabel = checkpoint.building_type_label || formatBuildingTypeLabel(checkpoint.building_type);
                const checkpointHtml = `
                    <strong>${escapeHtml(checkpoint.name)}</strong><br>
                    <span style="color:#64748b;">Type: ${escapeHtml(typeLabel)}</span><br>
                    <span style="color:#64748b;">Code: ${escapeHtml(checkpoint.code)}</span><br>
                    <span style="color:#64748b;">Status: ${statusLabel}</span>
                `;

                const center = ol.proj.fromLonLat([lng, lat]);
                const checkpointId = Number(checkpoint.id);
                const hasValidId = Number.isFinite(checkpointId) && checkpointId > 0;
                const existingFeature = hasValidId ? checkpointFeatureById.get(checkpointId) : null;
                const pointFeature = existingFeature || new ol.Feature();

                pointFeature.setGeometry(new ol.geom.Point(center));
                pointFeature.set('popup_html', checkpointHtml);
                if (hasValidId) {
                    pointFeature.set('checkpoint_id', checkpointId);
                }
                pointFeature.setStyle(new ol.style.Style({
                    image: new ol.style.Icon({
                        src: buildCheckpointIconDataUrl(checkpoint, pointColor, isActive),
                        anchor: [0.5, 0.5],
                        anchorXUnits: 'fraction',
                        anchorYUnits: 'fraction',
                        scale: 0.95,
                    }),
                }));

                if (!existingFeature) {
                    checkpointSource.addFeature(pointFeature);
                    if (hasValidId) {
                        checkpointFeatureById.set(checkpointId, pointFeature);
                    }
                }

                return pointFeature;
            };
            checkpointMapData.forEach((checkpoint) => {
                addOrUpdateCheckpointFeature(checkpoint);
            });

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
                    new ol.layer.Vector({ source: checkpointSource }),
                    new ol.layer.Vector({
                        source: locationSource,
                        style: locationPointStyle,
                    }),
                ],
                view: new ol.View({
                    center: ol.proj.fromLonLat(philippinesCenter),
                    zoom: initialZoom,
                }),
            });

            const view = map.getView();
            let locationWatchId = null;
            let lastKnownLocation = null;
            let bestAccuracyMeters = Number.POSITIVE_INFINITY;
            let hasAutoZoomedToLocation = false;
            let manualZoomRequested = false;
            const preferredAccuracyMeters = 20;
            const acceptableAccuracyMeters = 60;
            const movementUpdateMeters = 7;

            const getDistanceMeters = (latA, lngA, latB, lngB) => {
                const earthRadius = 6371000.0;
                const latFrom = toRadians(latA);
                const lonFrom = toRadians(lngA);
                const latTo = toRadians(latB);
                const lonTo = toRadians(lngB);
                const latDelta = latTo - latFrom;
                const lonDelta = lonTo - lonFrom;
                const angle = 2 * Math.asin(Math.sqrt(
                    Math.sin(latDelta / 2) ** 2 +
                    Math.cos(latFrom) * Math.cos(latTo) * Math.sin(lonDelta / 2) ** 2
                ));
                return earthRadius * angle;
            };

            const zoomToLocation = (lat, lng, forceCampusFit = false) => {
                const projected = ol.proj.fromLonLat([lng, lat]);
                view.animate(
                    { center: ol.proj.fromLonLat(philippinesCenter), zoom: initialZoom, duration: 0 },
                    { center: projected, zoom: 11, duration: 1000 },
                    { center: projected, zoom: 16.8, duration: 900 }
                );

                const nearCampus = getDistanceMeters(lat, lng, campusCenter[1], campusCenter[0]) <= 1500;
                if (forceCampusFit || nearCampus) {
                    const campusExtent = checkpointSource.getExtent();
                    if (!ol.extent.isEmpty(campusExtent)) {
                        window.setTimeout(() => {
                            view.fit(campusExtent, {
                                padding: [40, 40, 40, 40],
                                maxZoom: 19,
                                duration: 850,
                            });
                        }, 1050);
                    }
                }
            };

            const parseAccuracyMeters = (value) => {
                const parsed = Number(value);
                if (!Number.isFinite(parsed) || parsed < 0) {
                    return null;
                }
                return Math.round(parsed);
            };

            const showMyLocation = (lat, lng, accuracyMeters = null, shouldZoom = false) => {
                locationSource.clear();
                const projectedPoint = ol.proj.fromLonLat([lng, lat]);

                locationSource.addFeature(new ol.Feature({
                    geometry: new ol.geom.Point(projectedPoint),
                }));

                if (shouldZoom) {
                    zoomToLocation(lat, lng, manualZoomRequested);
                }
                if (clickedCoordsElement) {
                    const accuracyLabel = accuracyMeters !== null ? ` (+/-${accuracyMeters}m)` : '';
                    clickedCoordsElement.textContent = `My location: ${lat.toFixed(6)}, ${lng.toFixed(6)}${accuracyLabel}`;
                }
            };

            const processLocationUpdate = (position) => {
                const lat = Number(position?.coords?.latitude);
                const lng = Number(position?.coords?.longitude);
                const accuracyMeters = parseAccuracyMeters(position?.coords?.accuracy);

                if (!Number.isFinite(lat) || !Number.isFinite(lng)) {
                    return;
                }

                const hasPreferredAccuracy = accuracyMeters !== null && accuracyMeters <= preferredAccuracyMeters;
                const hasAcceptableAccuracy = accuracyMeters !== null && accuracyMeters <= acceptableAccuracyMeters;
                const hasBetterAccuracy = accuracyMeters !== null && (accuracyMeters + 2 < bestAccuracyMeters);
                const movedEnough = lastKnownLocation
                    ? getDistanceMeters(lat, lng, lastKnownLocation.lat, lastKnownLocation.lng) >= movementUpdateMeters
                    : true;
                const shouldAcceptFix = !lastKnownLocation || manualZoomRequested || hasPreferredAccuracy || hasBetterAccuracy || (hasAcceptableAccuracy && (movedEnough || !hasAutoZoomedToLocation));

                if (!shouldAcceptFix) {
                    if (clickedCoordsElement && accuracyMeters !== null) {
                        clickedCoordsElement.textContent = `Waiting for better GPS fix (+/-${accuracyMeters}m)...`;
                    }
                    if (lastKnownLocation) {
                        showMyLocation(
                            lastKnownLocation.lat,
                            lastKnownLocation.lng,
                            lastKnownLocation.accuracy ?? null,
                            false
                        );
                    }
                    return;
                }

                lastKnownLocation = { lat, lng, accuracy: accuracyMeters };
                if (accuracyMeters !== null) {
                    bestAccuracyMeters = Math.min(bestAccuracyMeters, accuracyMeters);
                }

                const shouldZoom = !hasAutoZoomedToLocation || manualZoomRequested;
                showMyLocation(lat, lng, accuracyMeters, shouldZoom);

                if (shouldZoom) {
                    hasAutoZoomedToLocation = true;
                    manualZoomRequested = false;
                }
            };

            const requestMyLocation = (isManualRequest = false) => {
                if (!navigator.geolocation) {
                    if (clickedCoordsElement) {
                        clickedCoordsElement.textContent = 'Geolocation not supported on this browser.';
                    }
                    return;
                }

                if (clickedCoordsElement) {
                    clickedCoordsElement.textContent = isManualRequest
                        ? 'Requesting high-accuracy GPS from your device...'
                        : 'Map loaded. Please allow location access to zoom into your campus area.';
                }

                if (isManualRequest) {
                    manualZoomRequested = true;
                    bestAccuracyMeters = Number.POSITIVE_INFINITY;
                    if (locationWatchId !== null && navigator.geolocation) {
                        navigator.geolocation.clearWatch(locationWatchId);
                        locationWatchId = null;
                    }
                }

                navigator.geolocation.getCurrentPosition(
                    processLocationUpdate,
                    () => {},
                    { enableHighAccuracy: true, timeout: 12000, maximumAge: 0 }
                );

                if (locationWatchId !== null) {
                    if (manualZoomRequested && lastKnownLocation) {
                        showMyLocation(lastKnownLocation.lat, lastKnownLocation.lng, lastKnownLocation.accuracy ?? null, true);
                        manualZoomRequested = false;
                    }
                    return;
                }

                locationWatchId = navigator.geolocation.watchPosition(
                    processLocationUpdate,
                    (error) => {
                        if (clickedCoordsElement) {
                            const message = error && typeof error.message === 'string' && error.message !== ''
                                ? error.message
                                : 'Location access denied/unavailable.';
                            clickedCoordsElement.textContent = `${message} Click "Locate Me" to try again.`;
                        }
                        locationWatchId = null;
                    },
                    { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
                );
            };

            const isMapFullscreen = () => {
                if (!mapShellElement) {
                    return false;
                }
                return document.fullscreenElement === mapShellElement
                    || document.webkitFullscreenElement === mapShellElement
                    || mapShellElement.classList.contains('is-maximized');
            };

            const refreshFullscreenButtonLabel = () => {
                if (!maximizeMapButton) {
                    return;
                }
                maximizeMapButton.textContent = isMapFullscreen() ? 'Exit Fullscreen' : 'Maximize Map';
            };

            const refreshMapSize = () => {
                window.setTimeout(() => map.updateSize(), 90);
            };

            const toggleMapFullscreen = async () => {
                if (!mapShellElement) {
                    return;
                }

                const nativeFullscreen = document.fullscreenElement === mapShellElement
                    || document.webkitFullscreenElement === mapShellElement;

                if (isMapFullscreen()) {
                    if (nativeFullscreen && document.exitFullscreen) {
                        await document.exitFullscreen();
                    } else {
                        mapShellElement.classList.remove('is-maximized');
                    }
                    refreshFullscreenButtonLabel();
                    refreshMapSize();
                    return;
                }

                if (typeof mapShellElement.requestFullscreen === 'function') {
                    await mapShellElement.requestFullscreen();
                } else if (typeof mapShellElement.webkitRequestFullscreen === 'function') {
                    mapShellElement.webkitRequestFullscreen();
                } else {
                    mapShellElement.classList.add('is-maximized');
                }

                refreshFullscreenButtonLabel();
                refreshMapSize();
            };

            const setAddBuildingMode = (enabled) => {
                addBuildingMode = !!enabled;
                if (toggleAddBuildingModeButton) {
                    toggleAddBuildingModeButton.textContent = addBuildingMode ? 'Exit Add Mode' : 'Add Building';
                    toggleAddBuildingModeButton.className = addBuildingMode ? 'btn' : 'btn btn-secondary';
                }

                if (addBuildingMode) {
                    setEditorStatus('Add Building mode is active. Click an empty map area to add a new building checkpoint.', 'warn');
                } else {
                    setEditorStatus('Add Building mode is ready. Click Add Building then choose an empty map area.');
                }
            };

            const createBuildingFromMap = async (latitude, longitude) => {
                if (mapCreateInProgress) {
                    return;
                }

                const buildingName = window.prompt('Enter the building/checkpoint name:');
                if (!buildingName || !buildingName.trim()) {
                    setEditorStatus('Building creation canceled. No name was provided.', 'warn');
                    return;
                }

                const buildingDescription = window.prompt('Enter a short description (optional):') || '';

                if (!csrfToken) {
                    setEditorStatus('Missing CSRF token. Refresh the page and try again.', 'bad');
                    return;
                }

                mapCreateInProgress = true;
                setEditorStatus(`Saving ${buildingName.trim()}... System will auto-assign the best icon.`, 'warn');

                try {
                    const response = await fetch(mapCreateRoute, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify({
                            name: buildingName.trim(),
                            description: buildingDescription.trim(),
                            latitude,
                            longitude,
                            is_active: true,
                        }),
                    });

                    const contentType = response.headers.get('content-type') || '';
                    let data = {};
                    if (contentType.includes('application/json')) {
                        data = await response.json();
                    } else {
                        data = {};
                    }

                    if (response.redirected || !contentType.includes('application/json')) {
                        throw new Error('Your session expired. Please login again, then add the building again.');
                    }

                    if (!response.ok) {
                        const validationMessage = data?.errors ? Object.values(data.errors).flat()[0] : null;
                        throw new Error(validationMessage || data?.message || 'Failed to add building from map.');
                    }

                    const createdCheckpoint = (data && typeof data === 'object' && data.checkpoint && typeof data.checkpoint === 'object')
                        ? data.checkpoint
                        : null;

                    if (createdCheckpoint) {
                        const normalizedCheckpoint = {
                            ...createdCheckpoint,
                            latitude: Number(createdCheckpoint.latitude),
                            longitude: Number(createdCheckpoint.longitude),
                            is_active: Boolean(createdCheckpoint.is_active),
                            building_type_label: formatBuildingTypeLabel(createdCheckpoint.building_type),
                        };
                        const iconKey = resolveCheckpointIconKey(normalizedCheckpoint);
                        normalizedCheckpoint.map_icon_color = iconColorByKey[iconKey] || '#0ea5e9';
                        checkpointMapData.push(normalizedCheckpoint);
                        addOrUpdateCheckpointFeature(normalizedCheckpoint);

                        if (Number.isFinite(normalizedCheckpoint.longitude) && Number.isFinite(normalizedCheckpoint.latitude)) {
                            view.animate({
                                center: ol.proj.fromLonLat([normalizedCheckpoint.longitude, normalizedCheckpoint.latitude]),
                                zoom: 18.2,
                                duration: 450,
                            });
                        }
                    } else {
                        throw new Error('Building was not saved. Please try again.');
                    }

                    const savedCode = createdCheckpoint.code ? ` [${createdCheckpoint.code}]` : '';
                    setEditorStatus(`${data?.message || 'Building added successfully.'}${savedCode} You can click another area to add more.`, 'good');
                } catch (error) {
                    const message = error instanceof Error && error.message
                        ? error.message
                        : 'Could not add building from map.';
                    setEditorStatus(message, 'bad');
                } finally {
                    mapCreateInProgress = false;
                }
            };

            if (locateMapButton) {
                locateMapButton.addEventListener('click', () => {
                    requestMyLocation(true);
                });
            }

            if (maximizeMapButton) {
                maximizeMapButton.addEventListener('click', () => {
                    void toggleMapFullscreen();
                });
            }

            if (toggleAddBuildingModeButton) {
                toggleAddBuildingModeButton.addEventListener('click', () => {
                    setAddBuildingMode(!addBuildingMode);
                });
            }

            const popupElement = document.createElement('div');
            popupElement.className = 'checkpoint-map-popup';
            mapElement.appendChild(popupElement);

            const popupOverlay = new ol.Overlay({
                element: popupElement,
                positioning: 'bottom-center',
                offset: [0, -14],
                stopEvent: false,
            });
            map.addOverlay(popupOverlay);

            const hidePopup = () => {
                popupOverlay.setPosition(undefined);
            };

            map.on('singleclick', (event) => {
                const [clickedLng, clickedLat] = ol.proj.toLonLat(event.coordinate);
                if (clickedCoordsElement) {
                    clickedCoordsElement.textContent = `Selected: ${clickedLat.toFixed(6)}, ${clickedLng.toFixed(6)}`;
                }

                const feature = map.forEachFeatureAtPixel(event.pixel, (item) => item, { hitTolerance: 6 });
                if (addBuildingMode) {
                    if (feature) {
                        hidePopup();
                        setEditorStatus('Add mode active: click an empty map area to add a new building.', 'warn');
                        return;
                    }

                    void createBuildingFromMap(clickedLat, clickedLng);
                    return;
                }

                if (!feature) {
                    hidePopup();
                    return;
                }

                const html = feature.get('popup_html');
                if (!html) {
                    hidePopup();
                    return;
                }

                popupElement.innerHTML = html;
                const geometry = feature.getGeometry();
                let coordinate = event.coordinate;

                if (geometry instanceof ol.geom.Point) {
                    coordinate = geometry.getCoordinates();
                } else if (geometry instanceof ol.geom.Polygon) {
                    coordinate = geometry.getInteriorPoint().getCoordinates();
                }

                popupOverlay.setPosition(coordinate);
            });

            map.on('pointermove', (event) => {
                if (event.dragging) return;
                const hit = map.hasFeatureAtPixel(event.pixel, { hitTolerance: 6 });
                if (addBuildingMode) {
                    map.getTargetElement().style.cursor = hit ? 'not-allowed' : 'crosshair';
                    return;
                }
                map.getTargetElement().style.cursor = hit ? 'pointer' : '';
            });

            map.on('movestart', hidePopup);

            document.addEventListener('fullscreenchange', () => {
                refreshFullscreenButtonLabel();
                refreshMapSize();
            });
            document.addEventListener('webkitfullscreenchange', () => {
                refreshFullscreenButtonLabel();
                refreshMapSize();
            });
            window.addEventListener('resize', refreshMapSize);
            refreshFullscreenButtonLabel();

            // Start from wide full-map view before requesting GPS.
            view.setCenter(ol.proj.fromLonLat(philippinesCenter));
            view.setZoom(initialZoom);

            // Do not auto-request location to avoid intrusive popups.
            if (shouldAutoLocate) {
                window.setTimeout(() => requestMyLocation(true), 300);
            }

            window.addEventListener('beforeunload', () => {
                if (locationWatchId !== null && navigator.geolocation) {
                    navigator.geolocation.clearWatch(locationWatchId);
                }
            });
        };

        document.addEventListener('DOMContentLoaded', initCheckpointGeofenceMap);
    </script>
@endpush


