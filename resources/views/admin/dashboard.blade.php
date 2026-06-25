@extends('layouts.app')

@section('title', 'Supervisor Dashboard | Campus Patrol Monitoring')

@push('head')
    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/ol@10.6.1/ol.css"
    >
    <style>
        .map-shell {
            position: relative;
            border: 1px solid var(--line);
            border-radius: 16px;
            overflow: hidden;
            background: #f8fbff;
        }

        .map-canvas {
            min-height: 360px;
            height: 42vh;
            max-height: 520px;
        }

        .map-shell:fullscreen,
        .map-shell:-webkit-full-screen,
        .map-shell.is-maximized {
            border-radius: 0;
            border: 0;
            width: 100vw;
            max-width: 100vw;
        }

        .map-shell:fullscreen .map-canvas,
        .map-shell:-webkit-full-screen .map-canvas {
            min-height: 100vh;
            height: 100vh;
            max-height: 100vh;
        }

        .map-shell.is-maximized {
            position: fixed;
            inset: 0;
            z-index: 2500;
        }

        .map-shell.is-maximized .map-canvas {
            min-height: calc(100vh - 56px);
            height: calc(100vh - 56px);
            max-height: calc(100vh - 56px);
        }

        .map-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            padding: 10px;
            border-top: 1px solid var(--line);
            background: #fff;
        }

        .map-pill {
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

        .map-pill::before {
            content: "";
            width: 8px;
            height: 8px;
            border-radius: 999px;
            display: inline-block;
        }

        .map-pill.active::before { background: #2563eb; }
        .map-pill.inactive::before { background: #0ea5e9; }
        .map-pill.verified::before { background: #16a34a; }
        .map-pill.rejected::before { background: #dc2626; }

        .map-click-coords {
            font-family: "Outfit", sans-serif;
            font-size: 0.78rem;
            color: #334155;
            border: 1px dashed #dbe7f7;
            border-radius: 999px;
            padding: 4px 10px;
            background: #ffffff;
            margin-left: auto;
        }

        .zone-directory {
            margin-top: 10px;
            border: 1px solid #dbe7f7;
            border-radius: 12px;
            background: #ffffff;
            padding: 10px;
            display: grid;
            gap: 10px;
        }

        .zone-directory h3 {
            margin: 0;
            font-size: 0.9rem;
            color: #0f172a;
        }

        .zone-groups {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
        }

        .zone-group {
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 8px;
            background: #f8fafc;
        }

        .zone-group h4 {
            margin: 0 0 6px;
            font-size: 0.82rem;
            color: #334155;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .zone-group ul {
            margin: 0;
            padding-left: 0;
            display: grid;
            gap: 4px;
            font-size: 0.78rem;
            color: #334155;
            list-style: none;
        }

        .zone-row {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .zone-chip {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 58px;
            border-radius: 999px;
            border: 1px solid color-mix(in srgb, var(--zone-color) 35%, #ffffff);
            background: color-mix(in srgb, var(--zone-color) 14%, #ffffff);
            color: #0f172a;
            font-weight: 600;
            padding: 2px 10px;
            font-size: 0.74rem;
            font-family: "Outfit", sans-serif;
        }

        .zone-places {
            color: #475569;
            line-height: 1.3;
        }

        .role-icon {
            width: 18px;
            height: 18px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #ffffff;
            font-size: 0.7rem;
            font-weight: 700;
            font-family: "Outfit", sans-serif;
            flex-shrink: 0;
        }

        .role-icon.guard {
            background: #2563eb;
        }

        .role-icon.watchman {
            background: #0ea5e9;
        }

        .role-icon.qr {
            background: #0f172a;
            font-size: 0.62rem;
        }

        .zone-legend {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .zone-legend-item {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            border: 1px solid #dbe7f7;
            border-radius: 999px;
            padding: 3px 10px;
            font-size: 0.76rem;
            color: #334155;
            background: #f8fbff;
        }

        .ol-viewport,
        .ol-control button {
            font-family: inherit;
        }

        .map-popup {
            min-width: 210px;
            max-width: 260px;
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

        .map-popup strong {
            font-size: 0.86rem;
            display: inline-block;
            margin-bottom: 3px;
        }

        .map-editor-row {
            display: grid;
            grid-template-columns: minmax(220px, 340px) minmax(0, 1fr);
            gap: 10px;
            align-items: start;
            margin: 8px 0 10px;
        }

        .map-editor-panel {
            border: 1px solid #dbe7f7;
            border-radius: 12px;
            background: #ffffff;
            padding: 10px;
            display: grid;
            gap: 8px;
        }

        .map-editor-panel .field-label {
            margin-bottom: 0;
        }

        .map-editor-note {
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

        .map-editor-note[data-state="good"] {
            border-color: #86efac;
            color: #166534;
            background: #f0fdf4;
        }

        .map-editor-note[data-state="warn"] {
            border-color: #fcd34d;
            color: #92400e;
            background: #fffbeb;
        }

        .map-editor-note[data-state="bad"] {
            border-color: #fecaca;
            color: #991b1b;
            background: #fef2f2;
        }

        .map-location-prompt {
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

        .map-location-prompt.show {
            opacity: 1;
            transform: translateY(0);
            pointer-events: auto;
        }

        .map-location-card {
            border: 1px solid #dbe7f7;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(4px);
            box-shadow: 0 12px 20px rgba(15, 23, 42, 0.16);
            padding: 10px;
            display: grid;
            gap: 8px;
        }

        .map-location-card strong {
            font-size: 0.86rem;
            color: #0f172a;
            font-family: "Outfit", sans-serif;
        }

        .map-location-card p {
            margin: 0;
            font-size: 0.78rem;
            color: #475569;
            line-height: 1.35;
        }

        .map-location-card .actions {
            justify-content: flex-start;
        }

        @media (max-width: 860px) {
            .map-editor-row {
                grid-template-columns: 1fr;
            }

            .zone-groups {
                grid-template-columns: 1fr;
            }
        }
    </style>
@endpush

@section('content')
    <section class="panel">
        <h1 class="page-title">Supervisor Dashboard</h1>
        <p class="subtle">Real-time campus patrol verification and incident visibility.</p>
    </section>

    <section class="grid three" style="margin-top: 12px;">
        <article class="panel"><div class="subtle">Total Guards</div><h3 style="font-size: 1.45rem; margin: 6px 0 0;">{{ $summary['guards'] }}</h3></article>
        <article class="panel"><div class="subtle">Total Patrol Zones</div><h3 style="font-size: 1.45rem; margin: 6px 0 0;">{{ $summary['checkpoints'] }}</h3></article>
        <article class="panel"><div class="subtle">Today's Assignments</div><h3 style="font-size: 1.45rem; margin: 6px 0 0;">{{ $summary['todayAssignments'] }}</h3></article>
        <article class="panel"><div class="subtle">Valid Scans Today</div><h3 style="font-size: 1.45rem; margin: 6px 0 0; color: #166534;">{{ $summary['todayVerifiedScans'] }}</h3></article>
        <article class="panel"><div class="subtle">Invalid Scans Today</div><h3 style="font-size: 1.45rem; margin: 6px 0 0; color: #991b1b;">{{ $summary['todayRejectedScans'] }}</h3></article>
        <article class="panel"><div class="subtle">Total Incident Reports</div><h3 style="font-size: 1.45rem; margin: 6px 0 0; color: #92400e;">{{ $summary['totalIncidentReports'] }}</h3></article>
    </section>

    <section class="grid two" style="margin-top: 12px;">
        <article class="panel">
            <div class="actions" style="justify-content: space-between;">
                <h2 style="font-size: 1.02rem; margin: 0;">Recent Patrol Activity</h2>
                <a href="{{ route('admin.logs.index') }}" class="btn btn-secondary">Open Logs</a>
            </div>
            <div style="overflow-x: auto; margin-top: 8px;">
                <table>
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>Guard</th>
                            <th>Zone</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentLogs as $log)
                            <tr>
                                <td>{{ $log->scanned_at->format('M d H:i:s') }}</td>
                                <td>{{ $log->guardUser?->name ?? 'Unknown' }}</td>
                                <td>{{ $log->checkpoint?->name ?? 'Invalid QR' }}</td>
                                <td><span class="tag {{ $log->status === 'verified' ? 'good' : 'bad' }}">{{ strtoupper($log->status) }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="subtle">No patrol logs yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </article>

        <article class="panel">
            <div class="actions" style="justify-content: space-between;">
                <h2 style="font-size: 1.02rem; margin: 0;">Recent Incidents</h2>
                <a href="{{ route('admin.incidents.index') }}" class="btn btn-secondary">Open Incidents</a>
            </div>
            <div style="overflow-x: auto; margin-top: 8px;">
                <table>
                    <thead>
                        <tr>
                            <th>Reported</th>
                            <th>Guard</th>
                            <th>Category</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentIncidents as $incident)
                            <tr>
                                <td>{{ $incident->created_at->format('M d H:i') }}</td>
                                <td>{{ $incident->guardUser?->name ?? 'Unknown' }}</td>
                                <td>{{ $incident->category }}</td>
                                <td>
                                    <span class="tag {{ $incident->status === 'resolved' ? 'good' : ($incident->status === 'reviewed' ? 'warn' : 'bad') }}">
                                        {{ strtoupper($incident->status) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="subtle">No incidents reported yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </article>
    </section>

    <section class="panel" style="margin-top: 12px;">
        <div class="actions" style="justify-content: space-between;">
            <h2 style="font-size: 1.02rem; margin: 0;">Patrol Zone Map</h2>
            <div class="actions">
                <button type="button" id="locateSupervisorMap" class="btn btn-secondary">Locate Me</button>
                <button type="button" id="maximizeSupervisorMap" class="btn btn-secondary">Maximize Map</button>
            </div>
        </div>
        <p class="subtle" style="margin: 6px 0 10px;">
            Zone coverage preview. You will manually modify the geofence for each zone.
        </p>

        <div class="map-editor-row">
            <div class="map-editor-panel">
                <label class="field-label" for="dashboardCheckpointTarget">Zone Target</label>
                <select id="dashboardCheckpointTarget" class="input">
                    <option value="">Choose zone...</option>
                </select>
                <div class="actions" style="justify-content: flex-start;">
                    <button type="button" id="drawSupervisorPolygon" class="btn btn-secondary">Draw Geofence Area</button>
                    <button type="button" id="editSupervisorPolygon" class="btn btn-secondary">Edit Area</button>
                    <button type="button" id="clearSupervisorPolygon" class="btn btn-secondary">Clear Area</button>
                    <button type="button" id="saveSupervisorPolygon" class="btn">Save Area</button>
                </div>
            </div>
            <div id="dashboardMapEditorStatus" class="map-editor-note">
                Select a zone first, then click Draw Geofence Area.
            </div>
        </div>

        <div class="map-shell">
            <div id="dashboardMapLocationPrompt" class="map-location-prompt">
                <div class="map-location-card">
                    <strong>Location Permission Needed</strong>
                    <p id="supervisorMapLocationPromptMessage">
                        Allow location access in your browser so the map can track your real-time position.
                    </p>
                    <div class="actions">
                        <button type="button" id="allowSupervisorMapLocation" class="btn">Allow Location</button>
                        <button type="button" id="dismissSupervisorMapPrompt" class="btn btn-secondary">Dismiss</button>
                    </div>
                </div>
            </div>
            <div id="supervisorGeofenceMap" class="map-canvas"></div>
            <div class="map-meta">
                <span class="map-pill active">Guard zone marker</span>
                <span class="map-pill inactive">Watchman zone marker</span>
                <span class="map-pill verified">Verified scan point</span>
                <span class="map-pill rejected">Rejected scan point</span>
                <span id="supervisorMapClickedCoords" class="map-click-coords">Map ready.</span>
            </div>
        </div>
        <div class="zone-directory">
            <h3>Patrol Zone Directory</h3>
            <div class="zone-legend">
                <span class="zone-legend-item"><span class="role-icon guard">G</span> Guard Zones (A-F)</span>
                <span class="zone-legend-item"><span class="role-icon watchman">W</span> Watchman Zones (G-K)</span>
                <span class="zone-legend-item"><span class="role-icon qr">QR</span> One QR marker anchor per zone</span>
            </div>
            <div class="zone-groups">
                <div class="zone-group">
                    <h4><span class="role-icon guard">G</span> Guard Patrol Zones</h4>
                    <ul>
                        <li class="zone-row"><span class="zone-chip" style="--zone-color: #ef4444;">Zone A</span><span class="zone-places">IT Building, Parking Area</span></li>
                        <li class="zone-row"><span class="zone-chip" style="--zone-color: #f97316;">Zone B</span><span class="zone-places">Gym, Marine Bio Building</span></li>
                        <li class="zone-row"><span class="zone-chip" style="--zone-color: #f59e0b;">Zone C</span><span class="zone-places">SSC, Admin Building, SSC Restroom</span></li>
                        <li class="zone-row"><span class="zone-chip" style="--zone-color: #84cc16;">Zone D</span><span class="zone-places">Fisheries Building</span></li>
                        <li class="zone-row"><span class="zone-chip" style="--zone-color: #22c55e;">Zone E</span><span class="zone-places">Tilapia Hatchery</span></li>
                        <li class="zone-row"><span class="zone-chip" style="--zone-color: #14b8a6;">Zone F</span><span class="zone-places">SSC Office, Dorm, Canteen</span></li>
                    </ul>
                </div>
                <div class="zone-group">
                    <h4><span class="role-icon watchman">W</span> Watchman Patrol Zones</h4>
                    <ul>
                        <li class="zone-row"><span class="zone-chip" style="--zone-color: #06b6d4;">Zone G</span><span class="zone-places">Agritech</span></li>
                        <li class="zone-row"><span class="zone-chip" style="--zone-color: #0ea5e9;">Zone H</span><span class="zone-places">Agrifishery Building, Bioprotech Building</span></li>
                        <li class="zone-row"><span class="zone-chip" style="--zone-color: #3b82f6;">Zone I</span><span class="zone-places">Boys Dorm</span></li>
                        <li class="zone-row"><span class="zone-chip" style="--zone-color: #6366f1;">Zone J</span><span class="zone-places">Agriculture Classroom</span></li>
                        <li class="zone-row"><span class="zone-chip" style="--zone-color: #ec4899;">Zone K</span><span class="zone-places">Agriculture Field</span></li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <section class="panel" style="margin-top: 12px;">
        <div class="actions" style="justify-content: space-between;">
            <h2 style="font-size: 1.02rem; margin: 0;">Incident Category Snapshot</h2>
            <a href="{{ route('admin.analytics.index') }}" class="btn btn-secondary">View Analytics</a>
        </div>
        <canvas id="incidentCategoryChart" style="margin-top: 8px; max-height: 320px;"></canvas>
    </section>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/ol@10.6.1/dist/ol.js"></script>
    <script type="application/json" id="dashboard-map-payload">
        {!! json_encode([
            'incidentCategoryRows' => $incidentCategoryBreakdown,
            'checkpointMapData' => $checkpointMapData,
            'recentMapScans' => $recentMapScans,
        ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}
    </script>
    <script>
        const getDashboardPayload = () => {
            const payloadElement = document.getElementById('dashboard-map-payload');
            const fallbackPayload = {
                incidentCategoryRows: [],
                checkpointMapData: [],
                recentMapScans: [],
            };

            try {
                const parsed = JSON.parse(payloadElement ? payloadElement.textContent : '{}');
                return {
                    incidentCategoryRows: Array.isArray(parsed.incidentCategoryRows) ? parsed.incidentCategoryRows : [],
                    checkpointMapData: Array.isArray(parsed.checkpointMapData) ? parsed.checkpointMapData : [],
                    recentMapScans: Array.isArray(parsed.recentMapScans) ? parsed.recentMapScans : [],
                };
            } catch (error) {
                return fallbackPayload;
            }
        };

        const { incidentCategoryRows } = getDashboardPayload();

        const showMapUnavailable = (message) => {
            const mapElement = document.getElementById('supervisorGeofenceMap');
            if (!mapElement) return false;
            mapElement.style.display = 'grid';
            mapElement.style.placeItems = 'center';
            mapElement.style.padding = '16px';
            mapElement.innerHTML = `<p style="margin:0;color:#64748b;font-size:0.86rem;text-align:center;">${message}</p>`;
            return true;
        };

        const toRadians = (value) => value * (Math.PI / 180);

        const toProjectedRing = (lonLatCoordinates) => {
            return lonLatCoordinates.map((coordinate) => ol.proj.fromLonLat(coordinate));
        };

        const initSupervisorGeofenceMap = () => {
            const mapElement = document.getElementById('supervisorGeofenceMap');
            const clickedCoordsElement = document.getElementById('supervisorMapClickedCoords');
            const locateMapButton = document.getElementById('locateSupervisorMap');
            const maximizeMapButton = document.getElementById('maximizeSupervisorMap');
            const drawPolygonButton = document.getElementById('drawSupervisorPolygon');
            const editPolygonButton = document.getElementById('editSupervisorPolygon');
            const clearPolygonButton = document.getElementById('clearSupervisorPolygon');
            const savePolygonButton = document.getElementById('saveSupervisorPolygon');
            const checkpointTargetSelect = document.getElementById('dashboardCheckpointTarget');
            const editorStatusElement = document.getElementById('dashboardMapEditorStatus');
            const locationPromptElement = document.getElementById('dashboardMapLocationPrompt');
            const allowLocationButton = document.getElementById('allowSupervisorMapLocation');
            const dismissPromptButton = document.getElementById('dismissSupervisorMapPrompt');
            const locationPromptMessage = document.getElementById('supervisorMapLocationPromptMessage');
            if (!mapElement) {
                return;
            }

            if (typeof ol === 'undefined') {
                showMapUnavailable('Map failed to load. Please check your internet connection and refresh.');
                return;
            }

            const { checkpointMapData, recentMapScans } = getDashboardPayload();
            const geofenceStoreUrl = @json(
                \Illuminate\Support\Facades\Route::has('admin.checkpoints.geofence.store')
                    ? route('admin.checkpoints.geofence.store')
                    : url('/admin/checkpoints/geofence')
            );
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const mapShellElement = mapElement.closest('.map-shell');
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
            const normalizePolygonPoints = (rawPolygon) => {
                if (!Array.isArray(rawPolygon)) {
                    return [];
                }

                return rawPolygon
                    .map((point) => {
                        const lat = parseCoordinate(point?.lat);
                        const lng = parseCoordinate(point?.lng);
                        if (lat === null || lng === null) {
                            return null;
                        }

                        return {
                            lat: Number(lat.toFixed(7)),
                            lng: Number(lng.toFixed(7)),
                        };
                    })
                    .filter((point) => point !== null);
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
                const resolvedColor = typeof color === 'string' && color.trim() !== '' ? color : '#0891b2';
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
            const philippinesCenter = [121.7740, 12.8797];
            const campusCenter = [124.9660180, 10.3529971];
            const initialZoom = 5;
            const trustedAccuracyMeters = 60;
            const strongAccuracyMeters = 20;
            const checkpointSource = new ol.source.Vector();
            const scanSource = new ol.source.Vector();
            const locationSource = new ol.source.Vector();
            const polygonEditorSource = new ol.source.Vector();
            const locationPointStyle = new ol.style.Style({
                image: new ol.style.RegularShape({
                    points: 3,
                    radius: 8,
                    rotation: Math.PI,
                    fill: new ol.style.Fill({ color: '#0f172a' }),
                    stroke: new ol.style.Stroke({ color: '#ffffff', width: 2 }),
                }),
            });
            const zoneDefinitions = [
                { id: 'A', assignment: 'guard', color: '#ef4444', places: ['IT Building', 'Parking Area'] },
                { id: 'B', assignment: 'guard', color: '#f97316', places: ['Gym', 'Marine Bio Building'] },
                { id: 'C', assignment: 'guard', color: '#f59e0b', places: ['SSC', 'Admin Building', 'SSC Restroom'] },
                { id: 'D', assignment: 'guard', color: '#84cc16', places: ['Fisheries Building'] },
                { id: 'E', assignment: 'guard', color: '#22c55e', places: ['Tilapia Hatchery'] },
                { id: 'F', assignment: 'guard', color: '#14b8a6', places: ['SSC Office', 'Dorm', 'Canteen'] },
                { id: 'G', assignment: 'watchman', color: '#06b6d4', places: ['Agritech'] },
                { id: 'H', assignment: 'watchman', color: '#0ea5e9', places: ['Agrifishery Building', 'Bioprotech Building'] },
                { id: 'I', assignment: 'watchman', color: '#3b82f6', places: ['Boys Dorm'] },
                { id: 'J', assignment: 'watchman', color: '#6366f1', places: ['Agriculture Classroom'] },
                { id: 'K', assignment: 'watchman', color: '#ec4899', places: ['Agriculture Field'] },
            ];
            const normalizeZoneName = (value) => String(value || '')
                .toLowerCase()
                .replace(/[^a-z0-9]+/g, ' ')
                .replace(/\s+/g, ' ')
                .trim();
            const matchCheckpointForPlace = (placeName) => {
                const normalizedPlace = normalizeZoneName(placeName);
                if (normalizedPlace === '') {
                    return null;
                }

                return checkpointMapData.find((checkpoint) => {
                    const normalizedCheckpointName = normalizeZoneName(checkpoint.name);
                    if (normalizedCheckpointName === '') {
                        return false;
                    }

                    return normalizedCheckpointName === normalizedPlace
                        || normalizedCheckpointName.includes(normalizedPlace)
                        || normalizedPlace.includes(normalizedCheckpointName);
                }) || null;
            };
            const zoneModels = zoneDefinitions.map((zone) => {
                const anchorCheckpoint = zone.places
                    .map((placeName) => matchCheckpointForPlace(placeName))
                    .find((checkpoint) => checkpoint !== null) || null;

                return {
                    ...zone,
                    assignmentLabel: zone.assignment === 'watchman' ? 'Watchman' : 'Guard',
                    normalizedPlaces: zone.places.map((placeName) => normalizeZoneName(placeName)).filter((placeName) => placeName !== ''),
                    label: `Zone ${zone.id}`,
                    anchorCheckpoint,
                    anchorCheckpointId: anchorCheckpoint ? Number(anchorCheckpoint.id) : null,
                    anchorCheckpointLabel: anchorCheckpoint
                        ? `${anchorCheckpoint.name}${anchorCheckpoint.code ? ` (${anchorCheckpoint.code})` : ''}`
                        : null,
                };
            });
            const zoneByCheckpointId = new Map(
                zoneModels
                    .filter((zone) => Number.isFinite(zone.anchorCheckpointId) && Number(zone.anchorCheckpointId) > 0)
                    .map((zone) => [Number(zone.anchorCheckpointId), zone])
            );
            const resolveZoneByCheckpointName = (checkpointName) => {
                const normalizedCheckpointName = normalizeZoneName(checkpointName);
                if (normalizedCheckpointName === '') {
                    return null;
                }

                return zoneModels.find((zone) => zone.normalizedPlaces.some((placeName) => (
                    placeName === normalizedCheckpointName
                    || placeName.includes(normalizedCheckpointName)
                    || normalizedCheckpointName.includes(placeName)
                ))) || null;
            };
            const resolveZoneForScan = (scan) => {
                const scanCheckpointId = Number(scan?.checkpoint_id);
                if (Number.isFinite(scanCheckpointId) && scanCheckpointId > 0) {
                    const zoneById = zoneByCheckpointId.get(scanCheckpointId) || null;
                    if (zoneById) {
                        return zoneById;
                    }
                }

                return resolveZoneByCheckpointName(scan?.checkpoint_name);
            };
            let selectedCheckpointId = null;
            let selectedZoneId = null;
            let drawInteraction = null;
            let modifyInteraction = null;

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

            const showLocationPrompt = (message = null) => {
                if (typeof message === 'string' && locationPromptMessage) {
                    locationPromptMessage.textContent = message;
                }
                locationPromptElement?.classList.add('show');
            };

            const hideLocationPrompt = () => {
                locationPromptElement?.classList.remove('show');
            };

            zoneModels.forEach((zone) => {
                const checkpoint = zone.anchorCheckpoint;
                if (!checkpoint) {
                    return;
                }

                const lat = parseCoordinate(checkpoint.latitude);
                const lng = parseCoordinate(checkpoint.longitude);
                if (lat === null || lng === null) {
                    return;
                }

                const isActive = !!checkpoint.is_active;
                const statusLabel = isActive ? 'Active' : 'Inactive';
                const zoneHtml = `
                    <strong>${escapeHtml(zone.label)}</strong><br>
                    <span style="color:#64748b;">Assigned: ${escapeHtml(zone.assignmentLabel)}</span><br>
                    <span style="color:#64748b;">Coverage: ${escapeHtml(zone.places.join(', '))}</span><br>
                    <span style="color:#64748b;">QR Marker: ${escapeHtml(checkpoint.name)}</span><br>
                    <span style="color:#64748b;">Type: ${escapeHtml(checkpoint.building_type_label || 'Building')}</span><br>
                    <span style="color:#64748b;">Code: ${escapeHtml(checkpoint.code)}</span><br>
                    <span style="color:#64748b;">Status: ${statusLabel}</span><br>
                    <span style="color:#64748b;">Verified: ${numeric(checkpoint.verified_logs_count)}</span><br>
                    <span style="color:#64748b;">Rejected: ${numeric(checkpoint.rejected_logs_count)}</span><br>
                    <span style="color:#64748b;">Incidents: ${numeric(checkpoint.incidents_count)}</span>
                `;

                const center = ol.proj.fromLonLat([lng, lat]);

                const pointFeature = new ol.Feature({
                    geometry: new ol.geom.Point(center),
                    popup_html: zoneHtml,
                    zone_id: zone.id,
                    checkpoint_id: Number(checkpoint.id),
                });
                pointFeature.setStyle(new ol.style.Style({
                    image: new ol.style.Icon({
                        src: buildCheckpointIconDataUrl(checkpoint, zone.color, isActive),
                        anchor: [0.5, 0.5],
                        anchorXUnits: 'fraction',
                        anchorYUnits: 'fraction',
                        scale: 0.95,
                    }),
                }));
                checkpointSource.addFeature(pointFeature);
            });

            recentMapScans.forEach((scan) => {
                const lat = parseCoordinate(scan.guard_latitude);
                const lng = parseCoordinate(scan.guard_longitude);
                if (lat === null || lng === null) {
                    return;
                }

                const status = String(scan.status || '').toLowerCase();
                const pointColor = status === 'verified' ? '#16a34a' : '#dc2626';
                const statusLabel = status.toUpperCase();
                const scanZone = resolveZoneForScan(scan);
                const scanZoneLabel = scanZone
                    ? scanZone.label
                    : (scan.checkpoint_name ? `Unmapped (${scan.checkpoint_name})` : 'Unmapped');
                const scanHtml = `
                    <strong>${escapeHtml(scan.guard_name)}</strong><br>
                    <span style="color:#64748b;">Zone: ${escapeHtml(scanZoneLabel)}</span><br>
                    <span style="color:#64748b;">Status: ${escapeHtml(statusLabel)}</span><br>
                    <span style="color:#64748b;">Distance: ${numeric(scan.distance_meters).toFixed(2)}m</span><br>
                    <span style="color:#64748b;">Scanned: ${escapeHtml(scan.scanned_at || '-')}</span>
                `;

                const pointFeature = new ol.Feature({
                    geometry: new ol.geom.Point(ol.proj.fromLonLat([lng, lat])),
                    popup_html: scanHtml,
                });
                pointFeature.setStyle(new ol.style.Style({
                    image: new ol.style.RegularShape({
                        points: 4,
                        angle: Math.PI / 4,
                        radius: 6,
                        fill: new ol.style.Fill({ color: pointColor }),
                        stroke: new ol.style.Stroke({ color: '#ffffff', width: 1.5 }),
                    }),
                }));
                scanSource.addFeature(pointFeature);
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
                    new ol.layer.Vector({ source: scanSource }),
                    new ol.layer.Vector({
                        source: polygonEditorSource,
                        style: new ol.style.Style({
                            fill: new ol.style.Fill({ color: 'rgba(37, 99, 235, 0.18)' }),
                            stroke: new ol.style.Stroke({ color: '#1d4ed8', width: 2.4 }),
                        }),
                    }),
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
            const oneTimeGeoOptions = { enableHighAccuracy: true, timeout: 18000, maximumAge: 0 };
            const liveGeoOptions = { enableHighAccuracy: true, timeout: 12000, maximumAge: 3000 };
            const movementUpdateMeters = 7;

            const getSelectedCheckpoint = () => {
                if (!selectedCheckpointId) {
                    return null;
                }

                return checkpointMapData.find((checkpoint) => Number(checkpoint.id) === Number(selectedCheckpointId)) || null;
            };
            const getSelectedZone = () => {
                if (!selectedZoneId) {
                    return null;
                }

                return zoneModels.find((zone) => zone.id === selectedZoneId) || null;
            };
            const getSelectedZoneLabel = () => {
                const zone = getSelectedZone();
                if (zone) {
                    return zone.label;
                }

                const checkpoint = getSelectedCheckpoint();
                return checkpoint ? checkpoint.name : 'selected zone';
            };
            const populateCheckpointSelector = () => {
                if (!checkpointTargetSelect) {
                    return;
                }

                checkpointTargetSelect.innerHTML = '<option value="">Choose zone...</option>';
                zoneModels.forEach((zone) => {
                    const option = document.createElement('option');
                    option.value = zone.anchorCheckpointId ? String(zone.anchorCheckpointId) : '';
                    option.dataset.zoneId = zone.id;
                    option.disabled = !zone.anchorCheckpointId;
                    option.textContent = zone.anchorCheckpointLabel
                        ? `${zone.label} (${zone.assignmentLabel}) - ${zone.places.join(', ')}`
                        : `${zone.label} - No anchor matched`;
                    checkpointTargetSelect.appendChild(option);
                });
            };

            const zoomToCheckpoint = (checkpoint, zoom = 18) => {
                const lat = parseCoordinate(checkpoint?.latitude);
                const lng = parseCoordinate(checkpoint?.longitude);
                if (lat === null || lng === null) {
                    return;
                }

                view.animate({
                    center: ol.proj.fromLonLat([lng, lat]),
                    zoom,
                    duration: 300,
                });
            };

            const getDraftPolygonPoints = () => {
                const features = polygonEditorSource.getFeatures();
                if (!features.length) return [];

                const geometry = features[0].getGeometry();
                if (!(geometry instanceof ol.geom.Polygon)) return [];

                const ring = geometry.getCoordinates()[0];
                if (!Array.isArray(ring) || ring.length < 4) return [];

                return ring.slice(0, -1).map((coordinate) => {
                    const [lng, lat] = ol.proj.toLonLat(coordinate);
                    return {
                        lat: Number(lat.toFixed(7)),
                        lng: Number(lng.toFixed(7)),
                    };
                });
            };

            const renderDraftPolygon = (polygonPoints, shouldFit = true) => {
                if (!Array.isArray(polygonPoints) || polygonPoints.length < 3) {
                    polygonEditorSource.clear();
                    return false;
                }

                const ring = polygonPoints.map((point) => ol.proj.fromLonLat([point.lng, point.lat]));
                if (ring.length < 3) {
                    polygonEditorSource.clear();
                    return false;
                }

                ring.push(ring[0]);
                polygonEditorSource.clear();
                polygonEditorSource.addFeature(new ol.Feature({
                    geometry: new ol.geom.Polygon([ring]),
                }));

                if (shouldFit) {
                    const extent = polygonEditorSource.getExtent();
                    if (!ol.extent.isEmpty(extent)) {
                        view.fit(extent, {
                            padding: [36, 36, 36, 36],
                            maxZoom: 19,
                            duration: 260,
                        });
                    }
                }

                return true;
            };

            const stopDrawInteraction = () => {
                if (!drawInteraction) {
                    return;
                }

                map.removeInteraction(drawInteraction);
                drawInteraction = null;
                if (drawPolygonButton) {
                    drawPolygonButton.textContent = 'Draw Geofence Area';
                }
            };

            const setModifyInteraction = (enabled) => {
                if (modifyInteraction) {
                    map.removeInteraction(modifyInteraction);
                    modifyInteraction = null;
                }

                if (!enabled) {
                    if (editPolygonButton) {
                        editPolygonButton.textContent = 'Edit Area';
                    }
                    return;
                }

                if (polygonEditorSource.getFeatures().length === 0) {
                    setEditorStatus('No geofence area to edit. Draw an area first.', 'warn');
                    if (editPolygonButton) {
                        editPolygonButton.textContent = 'Edit Area';
                    }
                    return;
                }

                modifyInteraction = new ol.interaction.Modify({ source: polygonEditorSource });
                map.addInteraction(modifyInteraction);
                modifyInteraction.on('modifyend', () => {
                    const checkpoint = getSelectedCheckpoint();
                    const zone = getSelectedZone();
                    if (!checkpoint) {
                        return;
                    }
                    setEditorStatus(`Area updated for ${zone?.label || checkpoint.name}. Click Save Area to apply changes.`, 'good');
                });

                if (editPolygonButton) {
                    editPolygonButton.textContent = 'Stop Editing';
                }
            };

            const loadCheckpointPolygonForEditor = (shouldFit = true) => {
                const checkpoint = getSelectedCheckpoint();
                stopDrawInteraction();
                setModifyInteraction(false);

                if (!checkpoint) {
                    polygonEditorSource.clear();
                    setEditorStatus('Select a zone first, then click Draw Geofence Area or Edit Area.');
                    return false;
                }

                const polygonPoints = normalizePolygonPoints(checkpoint.geofence_polygon);
                const zone = getSelectedZone();
                if (polygonPoints.length < 3) {
                    polygonEditorSource.clear();
                    setEditorStatus(`${zone?.label || checkpoint.name} currently has no geofence area. Draw one when you are ready.`, '');
                    if (shouldFit) {
                        zoomToCheckpoint(checkpoint);
                    }
                    return false;
                }

                renderDraftPolygon(polygonPoints, shouldFit);
                setEditorStatus(`Editing ${zone?.label || checkpoint.name}. Adjust the area then click Save Area.`, 'good');
                return true;
            };

            const startPolygonDraw = () => {
                const checkpoint = getSelectedCheckpoint();
                if (!checkpoint) {
                    setEditorStatus('Choose a zone first before drawing.', 'warn');
                    return;
                }
                const zone = getSelectedZone();

                stopDrawInteraction();
                setModifyInteraction(false);
                polygonEditorSource.clear();

                const drawOptions = {
                    source: polygonEditorSource,
                    type: 'Circle',
                };
                if (typeof ol.interaction.Draw.createRegularPolygon === 'function') {
                    drawOptions.geometryFunction = ol.interaction.Draw.createRegularPolygon(84);
                }
                drawInteraction = new ol.interaction.Draw(drawOptions);
                map.addInteraction(drawInteraction);
                if (drawPolygonButton) {
                    drawPolygonButton.textContent = 'Drawing Area...';
                }
                setEditorStatus(`Drawing area for ${zone?.label || checkpoint.name}. Click to set center, drag to size, then release.`, 'warn');

                drawInteraction.on('drawend', () => {
                    stopDrawInteraction();
                    const points = getDraftPolygonPoints();
                    if (points.length < 3) {
                        setEditorStatus('Could not capture geofence area. Draw again.', 'bad');
                        return;
                    }
                    setModifyInteraction(true);
                    setEditorStatus(`Geofence area ready for ${zone?.label || checkpoint.name}. Click Save Area to update.`, 'good');
                });
            };

            const clearPolygonEditor = () => {
                stopDrawInteraction();
                setModifyInteraction(false);
                polygonEditorSource.clear();
                setEditorStatus('Geofence area draft cleared. You can draw again.', 'warn');
            };

            const savePolygonFromEditor = async () => {
                const checkpoint = getSelectedCheckpoint();
                if (!checkpoint) {
                    setEditorStatus('Choose a zone first before saving.', 'warn');
                    return;
                }
                const zone = getSelectedZone();

                const polygonPoints = getDraftPolygonPoints();
                const hasPolygon = polygonPoints.length >= 3;
                let geofencePolygonPayload = polygonPoints;

                if (!hasPolygon) {
                    const shouldDisableGeofence = window.confirm(
                        `No geofence area is drawn for ${zone?.label || checkpoint.name}. Save this to disable geofence for this zone?`
                    );
                    if (!shouldDisableGeofence) {
                        setEditorStatus('Save cancelled. Draw an area first if you want to enforce geofence.', 'warn');
                        return;
                    }
                    geofencePolygonPayload = [];
                    setEditorStatus(`Disabling geofence for ${zone?.label || checkpoint.name}...`, 'warn');
                }

                if (!csrfToken) {
                    setEditorStatus('Missing CSRF token. Refresh the page then try again.', 'bad');
                    return;
                }

                if (savePolygonButton) {
                    savePolygonButton.disabled = true;
                    savePolygonButton.textContent = 'Saving...';
                }

                try {
                    const response = await fetch(geofenceStoreUrl, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify({
                            checkpoint_id: Number(checkpoint.id),
                            geofence_polygon: geofencePolygonPayload,
                        }),
                    });

                    const contentType = response.headers.get('content-type') || '';
                    let responsePayload = {};
                    if (contentType.includes('application/json')) {
                        responsePayload = await response.json();
                    } else {
                        responsePayload = {};
                    }

                    if (response.redirected || !contentType.includes('application/json')) {
                        throw new Error('Your session expired. Please login again, then save the geofence again.');
                    }

                    if (!response.ok) {
                        const validationMessage = responsePayload?.errors ? Object.values(responsePayload.errors).flat()[0] : null;
                        throw new Error(validationMessage || responsePayload?.message || 'Failed to save geofence.');
                    }

                    setEditorStatus(responsePayload?.message || 'Geofence area saved successfully. Reloading map...', 'good');
                    window.setTimeout(() => window.location.reload(), 600);
                } catch (error) {
                    const message = error instanceof Error && error.message
                        ? error.message
                        : 'Could not save geofence area.';
                    setEditorStatus(message, 'bad');
                } finally {
                    if (savePolygonButton) {
                        savePolygonButton.disabled = false;
                        savePolygonButton.textContent = 'Save Area';
                    }
                }
            };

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
                    const campusExtent = ol.extent.createEmpty();
                    if (checkpointSource.getFeatures().length > 0) {
                        ol.extent.extend(campusExtent, checkpointSource.getExtent());
                    }
                    if (scanSource.getFeatures().length > 0) {
                        ol.extent.extend(campusExtent, scanSource.getExtent());
                    }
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

            const parseAccuracyMeters = (accuracyValue) => {
                const accuracy = Number(accuracyValue);
                if (!Number.isFinite(accuracy) || accuracy < 0) {
                    return null;
                }

                return Math.round(accuracy);
            };

            const clearLocationWatch = () => {
                if (locationWatchId === null || !navigator.geolocation) {
                    return;
                }

                navigator.geolocation.clearWatch(locationWatchId);
                locationWatchId = null;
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

                const hasStrongAccuracy = accuracyMeters !== null && accuracyMeters <= strongAccuracyMeters;
                const hasTrustedAccuracy = accuracyMeters !== null && accuracyMeters <= trustedAccuracyMeters;
                const hasBetterAccuracy = accuracyMeters !== null && (accuracyMeters + 3 < bestAccuracyMeters);
                const movedEnough = lastKnownLocation
                    ? getDistanceMeters(lat, lng, lastKnownLocation.lat, lastKnownLocation.lng) >= movementUpdateMeters
                    : true;
                const shouldAcceptFix = !lastKnownLocation || manualZoomRequested || hasStrongAccuracy || hasBetterAccuracy || (hasTrustedAccuracy && (movedEnough || !hasAutoZoomedToLocation));

                if (!shouldAcceptFix) {
                    if (clickedCoordsElement && accuracyMeters !== null) {
                        clickedCoordsElement.textContent = `Low accuracy GPS: waiting for better fix (+/-${accuracyMeters}m)...`;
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

                const shouldZoom = (!hasAutoZoomedToLocation && (hasTrustedAccuracy || accuracyMeters === null)) || manualZoomRequested;
                showMyLocation(lat, lng, accuracyMeters, shouldZoom);

                if (accuracyMeters !== null && accuracyMeters > trustedAccuracyMeters) {
                    showLocationPrompt(`GPS accuracy is weak (+/-${accuracyMeters}m). Move outdoors then tap Locate Me.`);
                } else {
                    hideLocationPrompt();
                }

                if (shouldZoom) {
                    hasAutoZoomedToLocation = true;
                    manualZoomRequested = false;
                }
            };

            const processLocationError = (error) => {
                const message = error && typeof error.message === 'string' && error.message !== ''
                    ? error.message
                    : 'Location access denied/unavailable.';

                if (clickedCoordsElement) {
                    clickedCoordsElement.textContent = `${message} Tap Locate Me to try again.`;
                }

                if (Number(error?.code) === 1) {
                    clearLocationWatch();
                    showLocationPrompt('Location permission denied. Allow location in your browser settings, then try again.');
                    return;
                }

                showLocationPrompt('Location unavailable. Ensure GPS is on, then click Allow Location.');
            };

            const requestMyLocation = (isManualRequest = false) => {
                if (!navigator.geolocation) {
                    if (clickedCoordsElement) {
                        clickedCoordsElement.textContent = 'Geolocation is not supported in this browser.';
                    }
                    showLocationPrompt('Geolocation is not supported in this browser.');
                    return;
                }

                if (clickedCoordsElement) {
                    clickedCoordsElement.textContent = isManualRequest
                        ? 'Requesting high-accuracy GPS...'
                        : 'Map loaded. Waiting for location permission...';
                }
                showLocationPrompt('Allow location access in your browser so this map can track your real-time position.');

                if (isManualRequest) {
                    manualZoomRequested = true;
                    bestAccuracyMeters = Number.POSITIVE_INFINITY;
                    if (locationWatchId !== null && navigator.geolocation) {
                        navigator.geolocation.clearWatch(locationWatchId);
                        locationWatchId = null;
                    }
                    if (lastKnownLocation) {
                        showMyLocation(lastKnownLocation.lat, lastKnownLocation.lng, lastKnownLocation.accuracy ?? null, true);
                    }
                }

                navigator.geolocation.getCurrentPosition(processLocationUpdate, processLocationError, oneTimeGeoOptions);

                if (locationWatchId !== null) {
                    return;
                }

                locationWatchId = navigator.geolocation.watchPosition(processLocationUpdate, processLocationError, liveGeoOptions);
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

            if (allowLocationButton) {
                allowLocationButton.addEventListener('click', () => {
                    requestMyLocation(true);
                });
            }

            if (dismissPromptButton) {
                dismissPromptButton.addEventListener('click', () => {
                    hideLocationPrompt();
                });
            }

            populateCheckpointSelector();
            setEditorStatus('Select a zone first, then click Draw Geofence Area or Edit Area.');

            checkpointTargetSelect?.addEventListener('change', () => {
                const selectedOption = checkpointTargetSelect.options[checkpointTargetSelect.selectedIndex] || null;
                const selectedValue = Number(checkpointTargetSelect.value);
                selectedCheckpointId = Number.isFinite(selectedValue) && selectedValue > 0
                    ? selectedValue
                    : null;
                selectedZoneId = selectedOption?.dataset?.zoneId || null;
                if (!selectedZoneId && selectedCheckpointId) {
                    selectedZoneId = zoneByCheckpointId.get(selectedCheckpointId)?.id || null;
                }
                loadCheckpointPolygonForEditor(true);
            });

            drawPolygonButton?.addEventListener('click', () => {
                startPolygonDraw();
            });

            editPolygonButton?.addEventListener('click', () => {
                const checkpoint = getSelectedCheckpoint();
                if (!checkpoint) {
                    setEditorStatus('Choose a zone first before editing.', 'warn');
                    return;
                }

                const zoneLabel = getSelectedZoneLabel();
                if (modifyInteraction) {
                    setModifyInteraction(false);
                    setEditorStatus(`Edit mode stopped for ${zoneLabel}.`, 'warn');
                    return;
                }

                if (polygonEditorSource.getFeatures().length === 0) {
                    const hasPolygon = loadCheckpointPolygonForEditor(true);
                    if (!hasPolygon) {
                        setEditorStatus(`No geofence area found for ${zoneLabel}. Click Draw Geofence Area first.`, 'warn');
                        return;
                    }
                }

                setModifyInteraction(true);
                setEditorStatus(`Edit mode active for ${zoneLabel}. Drag points then save.`, 'good');
            });

            clearPolygonButton?.addEventListener('click', () => {
                clearPolygonEditor();
            });

            savePolygonButton?.addEventListener('click', () => {
                savePolygonFromEditor();
            });

            const popupElement = document.createElement('div');
            popupElement.className = 'map-popup';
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
                if (clickedCoordsElement) {
                    const [clickedLng, clickedLat] = ol.proj.toLonLat(event.coordinate);
                    clickedCoordsElement.textContent = `Selected: ${clickedLat.toFixed(6)}, ${clickedLng.toFixed(6)}`;
                }

                if (drawInteraction) {
                    hidePopup();
                    return;
                }

                const feature = map.forEachFeatureAtPixel(event.pixel, (item) => item, { hitTolerance: 6 });
                if (!feature) {
                    hidePopup();
                    return;
                }

                const featureCheckpointId = Number(feature.get('checkpoint_id'));
                if (Number.isFinite(featureCheckpointId) && featureCheckpointId > 0 && checkpointTargetSelect) {
                    const matchedOption = Array.from(checkpointTargetSelect.options)
                        .find((option) => String(option.value) === String(featureCheckpointId)) || null;
                    if (matchedOption && String(checkpointTargetSelect.value) !== String(featureCheckpointId)) {
                        checkpointTargetSelect.value = String(featureCheckpointId);
                    }
                    selectedCheckpointId = featureCheckpointId;
                    selectedZoneId = matchedOption?.dataset?.zoneId || zoneByCheckpointId.get(featureCheckpointId)?.id || null;
                    loadCheckpointPolygonForEditor(false);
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

            const infographicExtent = ol.extent.createEmpty();
            if (checkpointSource.getFeatures().length > 0) {
                ol.extent.extend(infographicExtent, checkpointSource.getExtent());
            }
            if (scanSource.getFeatures().length > 0) {
                ol.extent.extend(infographicExtent, scanSource.getExtent());
            }
            if (!ol.extent.isEmpty(infographicExtent)) {
                view.fit(infographicExtent, {
                    padding: [38, 38, 38, 38],
                    maxZoom: 19,
                    duration: 0,
                });
            } else {
                view.setCenter(ol.proj.fromLonLat(campusCenter));
                view.setZoom(16.4);
            }

            // Do not auto-request location to avoid intrusive popups.

            window.addEventListener('beforeunload', () => {
                clearLocationWatch();
            });
        };

        const initIncidentCategoryChart = () => {
            const chartCanvas = document.getElementById('incidentCategoryChart');
            if (!chartCanvas) {
                return;
            }

            if (typeof Chart === 'undefined') {
                const unavailableMessage = document.createElement('p');
                unavailableMessage.className = 'subtle';
                unavailableMessage.style.marginTop = '8px';
                unavailableMessage.textContent = 'Chart unavailable. Please check your internet connection and refresh.';
                chartCanvas.replaceWith(unavailableMessage);
                return;
            }

            new Chart(chartCanvas, {
                type: 'bar',
                data: {
                    labels: incidentCategoryRows.map((row) => row.category),
                    datasets: [{
                        label: 'Incident Count',
                        data: incidentCategoryRows.map((row) => row.total),
                        borderWidth: 1,
                        backgroundColor: '#0f766e',
                    }],
                },
                options: {
                    responsive: true,
                    plugins: { legend: { display: false } },
                    scales: {
                        y: { beginAtZero: true, ticks: { precision: 0 } },
                    },
                },
            });
        };

        document.addEventListener('DOMContentLoaded', () => {
            initSupervisorGeofenceMap();
            initIncidentCategoryChart();
        });
    </script>
@endpush
