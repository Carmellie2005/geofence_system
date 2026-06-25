@extends('layouts.app')

@section('title', 'Start Patrol | Campus Patrol Monitoring')

@php
    $assignedCheckpointIds = $todayAssignments
        ->pluck('checkpoint_id')
        ->map(fn ($id) => (int) $id)
        ->values()
        ->all();

    $mapCheckpointPayload = collect($mapCheckpoints ?? [])
        ->map(function ($checkpoint) use ($assignedCheckpointIds): array {
            $iconMeta = $checkpoint->iconMeta();
            return [
                'id' => (int) $checkpoint->id,
                'name' => (string) $checkpoint->name,
                'code' => (string) $checkpoint->code,
                'building_type_label' => $checkpoint->buildingTypeLabel(),
                'latitude' => (float) $checkpoint->latitude,
                'longitude' => (float) $checkpoint->longitude,
                'map_icon_color' => $iconMeta['color'],
                'assigned' => in_array((int) $checkpoint->id, $assignedCheckpointIds, true),
            ];
        })
        ->values()
        ->all();
@endphp

@push('head')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/ol@10.6.1/ol.css">
    <style>
        .guard-step-wrap {
            display: grid;
            gap: 12px;
        }

        .guard-step-title {
            margin: 0 0 6px;
            font-size: 1rem;
        }

        .guard-step-note {
            margin: 0 0 10px;
            font-size: 0.82rem;
            color: var(--muted);
        }

        .guard-step-badges {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 8px;
        }

        .guard-step-badge {
            border: 1px solid #dbe7f7;
            border-radius: 999px;
            padding: 4px 10px;
            background: #f8fbff;
            font-size: 0.76rem;
            color: #334155;
            font-weight: 600;
        }

        .guard-status-box {
            margin-top: 10px;
            border: 1px solid #d5e3ea;
            border-radius: 12px;
            background: #f7fbfd;
            color: #214455;
            padding: 10px 12px;
            font-size: 0.84rem;
        }

        .guard-map-shell {
            position: relative;
            border: 1px solid var(--line);
            border-radius: 14px;
            overflow: hidden;
            background: #f8fbff;
        }

        .guard-map-canvas {
            min-height: 320px;
            height: 42vh;
            max-height: 520px;
        }

        .guard-map-shell:fullscreen,
        .guard-map-shell:-webkit-full-screen,
        .guard-map-shell.is-maximized {
            border-radius: 0;
            border: 0;
            width: 100vw;
            max-width: 100vw;
        }

        .guard-map-shell:fullscreen .guard-map-canvas,
        .guard-map-shell:-webkit-full-screen .guard-map-canvas {
            min-height: 100vh;
            height: 100vh;
            max-height: 100vh;
        }

        .guard-map-shell.is-maximized {
            position: fixed;
            inset: 0;
            z-index: 2500;
        }

        .guard-map-shell.is-maximized .guard-map-canvas {
            min-height: calc(100vh - 56px);
            height: calc(100vh - 56px);
            max-height: calc(100vh - 56px);
        }

        .guard-map-meta {
            border-top: 1px solid var(--line);
            background: #fff;
            padding: 10px;
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .guard-map-pill {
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

        .guard-map-pill::before {
            content: "";
            width: 8px;
            height: 8px;
            border-radius: 999px;
            display: inline-block;
        }

        .guard-map-pill.assigned::before { background: #16a34a; }
        .guard-map-pill.other::before { background: #0ea5e9; }
        .guard-map-pill.me::before { background: #0f172a; }

        .guard-map-coords {
            margin-left: auto;
            font-family: "Outfit", sans-serif;
            font-size: 0.78rem;
            color: #334155;
            border: 1px dashed #dbe7f7;
            border-radius: 999px;
            padding: 4px 10px;
            background: #fff;
        }

        .guard-map-popup {
            min-width: 210px;
            max-width: 260px;
            padding: 8px 10px;
            border-radius: 10px;
            border: 1px solid #dbe7f7;
            background: #fff;
            box-shadow: 0 12px 24px rgba(15, 23, 42, 0.18);
            color: #0f172a;
            font-size: 0.78rem;
            line-height: 1.4;
            pointer-events: none;
        }

        .checklist-grid {
            display: grid;
            gap: 8px;
        }

        .checklist-item {
            border: 1px solid var(--line);
            border-radius: 12px;
            background: var(--surface-soft);
            padding: 9px 10px;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.84rem;
        }

        .checklist-item input[type="checkbox"] {
            width: 16px;
            height: 16px;
        }

        .selfie-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
        }

        .selfie-box {
            border: 1px dashed var(--line);
            border-radius: 12px;
            background: #f7fbfd;
            padding: 8px;
        }

        @media (max-width: 860px) {
            .selfie-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
@endpush

@section('content')
    <section class="panel">
        <h1 class="page-title">Start Patrol</h1>
        <p class="subtle">Simple patrol flow: Location map -> Checklist -> Face verification -> QR scan -> Incident report.</p>
        <div class="guard-step-badges">
            <span class="guard-step-badge">1. Locate on Map</span>
            <span class="guard-step-badge">2. Complete Checklist</span>
            <span class="guard-step-badge">3. Verify Face</span>
            <span class="guard-step-badge">4. Scan QR</span>
            <span class="guard-step-badge">5. Report Incident (Optional)</span>
        </div>
    </section>

    <section class="grid two" style="margin-top: 12px;">
        <article class="panel guard-step-wrap">
            <div>
                <h2 class="guard-step-title">Step 1: Patrol Map and Location</h2>
                <p class="guard-step-note">Allow GPS so the map can locate you. On phone, use HTTPS and tap Turn On Location.</p>
                <div class="actions">
                    <button type="button" id="locateGuardMap" class="btn btn-secondary">Turn On Location</button>
                    <button type="button" id="maximizeGuardMap" class="btn btn-secondary">Maximize Map</button>
                </div>
            </div>

            <div class="guard-map-shell">
                <div id="guardPatrolMap" class="guard-map-canvas"></div>
                <div class="guard-map-meta">
                    <span class="guard-map-pill assigned">Assigned checkpoint</span>
                    <span class="guard-map-pill other">Other campus checkpoint</span>
                    <span class="guard-map-pill me">My current location</span>
                    <span id="guardMapCoords" class="guard-map-coords">Tap "Turn On Location" to begin.</span>
                </div>
            </div>

            <div>
                <h2 class="guard-step-title">Step 2: Required Patrol Checklist</h2>
                <p class="guard-step-note">Complete required safety checks before scanner unlock.</p>
                <div class="checklist-grid">
                    <label class="checklist-item"><input id="check-area-inspected" type="checkbox"> Area inspected</label>
                    <label class="checklist-item"><input id="check-doors" type="checkbox"> Doors checked</label>
                    <label class="checklist-item"><input id="check-lights" type="checkbox"> Lights checked</label>
                    <label class="checklist-item"><input id="check-windows" type="checkbox"> Windows secured</label>
                </div>

                <div class="grid two" style="margin-top: 10px;">
                    <div>
                        <label class="field-label" for="check-suspicious">Suspicious activity observed?</label>
                        <select id="check-suspicious" class="input">
                            <option value="false">No</option>
                            <option value="true">Yes</option>
                        </select>
                    </div>
                    <div>
                        <label class="field-label" for="check-area-clear">Area clear?</label>
                        <select id="check-area-clear" class="input">
                            <option value="true">Yes</option>
                            <option value="false">No</option>
                        </select>
                    </div>
                    <div>
                        <label class="field-label" for="check-damage">Damage observed?</label>
                        <select id="check-damage" class="input">
                            <option value="false">No</option>
                            <option value="true">Yes</option>
                        </select>
                    </div>
                </div>
                <div style="margin-top: 10px;">
                    <label class="field-label" for="check-notes">Notes (optional)</label>
                    <textarea id="check-notes" class="input" rows="3" placeholder="Add patrol observation notes..."></textarea>
                </div>
                <div class="actions" style="margin-top: 10px;">
                    <button type="button" id="completeChecklist" class="btn">Complete Checklist</button>
                </div>
                <div id="checklist-status" class="guard-status-box">Checklist is required before selfie verification and QR scan.</div>
            </div>
        </article>

        <article class="panel guard-step-wrap">
            <div>
                <h2 class="guard-step-title">Step 3: Face Verification</h2>
                <p class="guard-step-note">Take a selfie to verify identity. This is required before scanner unlocks.</p>

                <div class="selfie-grid">
                    <div class="selfie-box">
                        <video
                            id="selfie-video"
                            autoplay
                            playsinline
                            muted
                            style="width: 100%; min-height: 220px; border-radius: 10px; background: #dbe7f7; object-fit: cover;"
                        ></video>
                        <canvas id="selfie-canvas" style="display:none;"></canvas>
                    </div>
                    <div class="selfie-box">
                        <img
                            id="selfie-preview"
                            alt="Selfie preview"
                            style="display:none; width: 100%; min-height: 220px; border-radius: 10px; object-fit: cover; border: 1px solid var(--line);"
                        >
                        <div id="selfie-preview-placeholder" class="subtle" style="min-height: 220px; display:grid; place-items:center; text-align:center;">
                            No selfie captured yet.
                        </div>
                    </div>
                </div>

                <div class="actions" style="margin-top: 10px;">
                    <button class="btn btn-secondary" type="button" id="start-selfie-camera" disabled>Open Selfie Camera</button>
                    <button class="btn" type="button" id="capture-selfie" disabled>Capture Selfie</button>
                    <button class="btn btn-secondary" type="button" id="retake-selfie" disabled>Retake</button>
                </div>
                <div id="selfie-status" class="guard-status-box">Complete checklist first, then face verification starts.</div>
            </div>

            <div>
                <h2 class="guard-step-title">Step 4: Scan Checkpoint QR</h2>
                <p class="guard-step-note">Scanner remains locked until checklist and face verification are completed.</p>
                <div id="qr-reader" style="min-height: 250px; border: 1px dashed var(--line); border-radius: 12px; padding: 8px; background: #f7fbfd;"></div>

                <div style="margin-top: 10px;">
                    <label class="field-label" for="checkpoint-status">Checkpoint Status Update</label>
                    <select id="checkpoint-status" class="input">
                        <option value="clear">Clear</option>
                        <option value="issue_found">Issue Found</option>
                    </select>
                </div>

                <div class="actions" style="margin-top: 10px;">
                    <button class="btn" type="button" id="start-scanner">Start Scanner</button>
                    <button class="btn btn-secondary" type="button" id="stop-scanner">Stop Scanner</button>
                </div>

                <form id="manual-form" class="grid" style="margin-top: 12px;">
                    <div>
                        <label class="field-label" for="manual-payload">Manual QR Payload (Fallback)</label>
                        <input id="manual-payload" class="input" type="text" placeholder="Example: CP-MAINGATE">
                    </div>
                    <button id="manual-submit" class="btn btn-secondary" type="submit">Submit Manual Scan</button>
                </form>

                <div id="scan-status" class="guard-status-box">Scanner is locked. Complete checklist and face verification first.</div>

                <div id="checklist-link" style="display:none; margin-top: 10px;">
                    <a id="checklist-anchor" class="btn btn-secondary" href="#">Open Post-Scan Detailed Checklist</a>
                </div>
            </div>

            <div>
                <h2 class="guard-step-title">Step 5: Incident Reporting (Optional)</h2>
                <p class="guard-step-note">If you found an issue, submit an incident report with image evidence.</p>
                <div class="actions">
                    <a href="{{ route('guard.incidents.create') }}" class="btn btn-secondary">Submit Incident Report</a>
                </div>
            </div>
        </article>
    </section>

    <section class="grid two" style="margin-top: 12px;">
        <article class="panel">
            <h2 style="font-size: 1rem; margin-bottom: 8px;">Today's Assigned Checkpoints</h2>
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Checkpoint</th>
                            <th>Code</th>
                            <th>Window</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($todayAssignments as $assignment)
                            <tr>
                                <td>#{{ $assignment->sequence_order }}</td>
                                <td>{{ $assignment->checkpoint->name }}</td>
                                <td><code>{{ $assignment->checkpoint->code }}</code></td>
                                <td>{{ $assignment->window_start ?: '--:--' }} to {{ $assignment->window_end ?: '--:--' }}</td>
                                <td>
                                    <span class="tag {{ $assignment->status === 'completed' ? 'good' : 'warn' }}">
                                        {{ strtoupper($assignment->status) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="subtle">No assigned checkpoints today.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </article>

        <article class="panel">
            <h2 style="font-size: 1rem; margin-bottom: 8px;">Recent Scan Results</h2>
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>Checkpoint</th>
                            <th>Result</th>
                            <th>Checklist</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentLogs as $log)
                            <tr>
                                <td>{{ $log->scanned_at->format('H:i:s') }}</td>
                                <td>{{ $log->checkpoint?->name ?? 'Invalid QR' }}</td>
                                <td><span class="tag {{ $log->status === 'verified' ? 'good' : 'bad' }}">{{ strtoupper($log->status) }}</span></td>
                                <td>
                                    @if ($log->status === 'verified')
                                        @if ($log->checklist_completed)
                                            <span class="tag good">DONE</span>
                                        @else
                                            <a href="{{ route('guard.checklists.edit', $log) }}" class="btn btn-secondary">Fill</a>
                                        @endif
                                    @else
                                        <span class="subtle">N/A</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="subtle">No scans submitted yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </article>
    </section>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/ol@10.6.1/dist/ol.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.13/dist/face-api.min.js" defer></script>
    <script src="https://unpkg.com/html5-qrcode" defer></script>
    <script>
        (() => {
            const scanRoute = @json(route('guard.scan.store'));
            const selfieRoute = @json(route('guard.scan.selfie'));
            const faceEnrollmentImageUrls = @json($faceEnrollmentImageUrls ?? []);
            const selfieDemoFallbackEnabled = @json($selfieDemoFallbackEnabled ?? false);
            const mapCheckpointData = @json($mapCheckpointPayload);
            const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

            const statusBox = document.getElementById('scan-status');
            const checklistStatusBox = document.getElementById('checklist-status');
            const selfieStatusBox = document.getElementById('selfie-status');

            const checkAreaInspected = document.getElementById('check-area-inspected');
            const checkDoors = document.getElementById('check-doors');
            const checkLights = document.getElementById('check-lights');
            const checkWindows = document.getElementById('check-windows');
            const checkSuspicious = document.getElementById('check-suspicious');
            const checkAreaClear = document.getElementById('check-area-clear');
            const checkDamage = document.getElementById('check-damage');
            const checkNotes = document.getElementById('check-notes');
            const completeChecklistButton = document.getElementById('completeChecklist');

            const manualForm = document.getElementById('manual-form');
            const manualPayloadInput = document.getElementById('manual-payload');
            const manualSubmitButton = document.getElementById('manual-submit');
            const startButton = document.getElementById('start-scanner');
            const stopButton = document.getElementById('stop-scanner');
            const checkpointStatusSelect = document.getElementById('checkpoint-status');
            const checklistLinkWrap = document.getElementById('checklist-link');
            const checklistAnchor = document.getElementById('checklist-anchor');

            const selfieVideo = document.getElementById('selfie-video');
            const selfieCanvas = document.getElementById('selfie-canvas');
            const selfiePreview = document.getElementById('selfie-preview');
            const selfiePreviewPlaceholder = document.getElementById('selfie-preview-placeholder');
            const startSelfieCameraButton = document.getElementById('start-selfie-camera');
            const captureSelfieButton = document.getElementById('capture-selfie');
            const retakeSelfieButton = document.getElementById('retake-selfie');

            let scanner = null;
            let running = false;
            let lastScanAt = 0;
            let selfieStream = null;
            let selfieVerificationId = null;
            let selfieUploading = false;
            let selfieLocalPreviewUrl = null;
            let faceModelsLoaded = false;
            let faceDescriptors = [];
            let faceLoadPromise = null;
            let checklistCompleted = false;
            let checklistPayload = null;

            const faceMatchThreshold = 0.48;
            const faceModelBaseUrl = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.13/model/';

            const setStateBox = (box, message, type = 'neutral') => {
                if (!box) return;
                box.textContent = message;
                box.style.borderColor = '#d5e3ea';
                box.style.background = '#f7fbfd';
                box.style.color = '#214455';
                if (type === 'success') {
                    box.style.borderColor = '#86efac';
                    box.style.background = '#ecfdf5';
                    box.style.color = '#166534';
                }
                if (type === 'error') {
                    box.style.borderColor = '#fecaca';
                    box.style.background = '#fef2f2';
                    box.style.color = '#991b1b';
                }
            };

            const setStatus = (message, type = 'neutral') => setStateBox(statusBox, message, type);
            const setChecklistStatus = (message, type = 'neutral') => setStateBox(checklistStatusBox, message, type);
            const setSelfieStatus = (message, type = 'neutral') => setStateBox(selfieStatusBox, message, type);

            const toggleScanControls = (enabled) => {
                startButton.disabled = !enabled;
                manualPayloadInput.disabled = !enabled;
                manualSubmitButton.disabled = !enabled;
                checkpointStatusSelect.disabled = !enabled;
            };

            const stopSelfieStream = () => {
                if (!selfieStream) return;
                selfieStream.getTracks().forEach((track) => track.stop());
                selfieStream = null;
                selfieVideo.srcObject = null;
            };

            const showSelfiePreview = (url) => {
                if (!url) return;
                selfiePreview.src = url;
                selfiePreview.style.display = 'block';
                selfiePreviewPlaceholder.style.display = 'none';
            };

            const clearSelfiePreview = () => {
                selfiePreview.src = '';
                selfiePreview.style.display = 'none';
                selfiePreviewPlaceholder.style.display = 'grid';
                if (selfieLocalPreviewUrl) {
                    URL.revokeObjectURL(selfieLocalPreviewUrl);
                    selfieLocalPreviewUrl = null;
                }
            };

            const canLoadImage = async (url) => {
                if (!url) return false;
                return new Promise((resolve) => {
                    const probe = new Image();
                    probe.onload = () => resolve(true);
                    probe.onerror = () => resolve(false);
                    probe.src = url;
                });
            };

            const parseBoolean = (value) => String(value).toLowerCase() === 'true';

            const buildChecklistPayload = () => ({
                area_inspected: !!checkAreaInspected.checked,
                doors_checked: !!checkDoors.checked,
                lights_checked: !!checkLights.checked,
                windows_secured: !!checkWindows.checked,
                suspicious_activity_observed: parseBoolean(checkSuspicious.value),
                area_clear: parseBoolean(checkAreaClear.value),
                damage_observed: parseBoolean(checkDamage.value),
                checklist_notes: String(checkNotes.value || '').trim(),
            });

            const onChecklistComplete = async () => {
                checklistPayload = buildChecklistPayload();

                if (!checklistPayload.area_inspected || !checklistPayload.doors_checked || !checklistPayload.lights_checked || !checklistPayload.windows_secured) {
                    checklistCompleted = false;
                    setChecklistStatus('Check all required patrol items (area, doors, lights, windows) before continuing.', 'error');
                    setStatus('Scanner is still locked. Complete required checklist first.', 'error');
                    startSelfieCameraButton.disabled = true;
                    return;
                }

                checklistCompleted = true;
                setChecklistStatus('Checklist completed. You can now proceed to face verification.', 'success');
                setStatus('Checklist done. Next step: verify your face to unlock QR scanning.', 'success');
                startSelfieCameraButton.disabled = false;

                if (!selfieVerificationId && !selfieStream) {
                    await startSelfieCamera();
                }
            };

            const waitForFaceApi = async (timeoutMs = 15000) => {
                const startAt = Date.now();
                while (Date.now() - startAt < timeoutMs) {
                    if (window.faceapi) return true;
                    await new Promise((resolve) => window.setTimeout(resolve, 120));
                }
                return false;
            };

            const detectFaceDescriptor = async (source) => {
                if (!window.faceapi) return null;

                const detection = await window.faceapi
                    .detectSingleFace(
                        source,
                        new window.faceapi.TinyFaceDetectorOptions({
                            inputSize: 320,
                            scoreThreshold: 0.5,
                        })
                    )
                    .withFaceLandmarks()
                    .withFaceDescriptor();

                return detection?.descriptor || null;
            };

            const ensureFaceVerificationReady = async () => {
                if ((!Array.isArray(faceEnrollmentImageUrls) || faceEnrollmentImageUrls.length === 0) && selfieDemoFallbackEnabled) {
                    faceDescriptors = [];
                    faceModelsLoaded = true;
                    setSelfieStatus('Demo mode active: no enrolled face image found. Selfie capture will be accepted for demo.', 'success');
                    return true;
                }

                if (faceModelsLoaded) {
                    return faceDescriptors.length > 0;
                }

                if (faceLoadPromise) {
                    await faceLoadPromise;
                    return faceDescriptors.length > 0;
                }

                faceLoadPromise = (async () => {
                    if (!Array.isArray(faceEnrollmentImageUrls) || faceEnrollmentImageUrls.length === 0) {
                        setSelfieStatus('No face enrollment found for this guard. Ask supervisor to upload 3-5 face images.', 'error');
                        return;
                    }

                    const faceApiReady = await waitForFaceApi();
                    if (!faceApiReady || !window.faceapi) {
                        setSelfieStatus('Face verification library failed to load. Check internet and refresh.', 'error');
                        return;
                    }

                    setSelfieStatus('Loading face verification models...');
                    await Promise.all([
                        window.faceapi.nets.tinyFaceDetector.loadFromUri(faceModelBaseUrl),
                        window.faceapi.nets.faceLandmark68Net.loadFromUri(faceModelBaseUrl),
                        window.faceapi.nets.faceRecognitionNet.loadFromUri(faceModelBaseUrl),
                    ]);

                    const descriptors = [];
                    for (const url of faceEnrollmentImageUrls) {
                        const modelImageUrl = `${url}${String(url).includes('?') ? '&' : '?'}v=${Date.now()}`;
                        try {
                            const image = await window.faceapi.fetchImage(modelImageUrl);
                            const descriptor = await detectFaceDescriptor(image);
                            if (descriptor) descriptors.push(descriptor);
                        } catch (error) {
                            // Skip broken enrollment image
                        }
                    }

                    faceDescriptors = descriptors;
                    faceModelsLoaded = true;
                })();

                try {
                    await faceLoadPromise;
                } catch (error) {
                    setSelfieStatus('Face verification setup failed. Refresh and try again.', 'error');
                }

                if (faceDescriptors.length === 0) {
                    setSelfieStatus('No valid enrolled face detected. Upload clearer enrollment photos first.', 'error');
                    return false;
                }

                setSelfieStatus(`Face verification ready (${faceDescriptors.length} enrolled reference image${faceDescriptors.length === 1 ? '' : 's'}).`);
                return true;
            };

            const verifySelfieFaceMatch = async () => {
                if (selfieDemoFallbackEnabled && (!Array.isArray(faceEnrollmentImageUrls) || faceEnrollmentImageUrls.length === 0)) {
                    return {
                        passed: true,
                        score: 0,
                        message: 'Demo mode verification passed (face matching skipped).',
                    };
                }

                const ready = await ensureFaceVerificationReady();
                if (!ready) {
                    return {
                        passed: false,
                        message: 'Face verification is not ready. Please contact supervisor for enrollment setup.',
                        score: null,
                    };
                }

                const descriptor = await detectFaceDescriptor(selfieCanvas);
                if (!descriptor) {
                    return {
                        passed: false,
                        message: 'No clear face detected in selfie. Face camera directly and try again.',
                        score: null,
                    };
                }

                const distances = faceDescriptors.map((referenceDescriptor) =>
                    window.faceapi.euclideanDistance(descriptor, referenceDescriptor)
                );
                const bestDistance = Math.min(...distances);
                const passed = bestDistance <= faceMatchThreshold;

                return {
                    passed,
                    score: Number(bestDistance.toFixed(6)),
                    message: passed
                        ? `Identity verified (distance: ${bestDistance.toFixed(4)}).`
                        : `Face did not match enrollment (distance: ${bestDistance.toFixed(4)}).`,
                };
            };

            const startSelfieCamera = async () => {
                if (!checklistCompleted) {
                    setSelfieStatus('Complete checklist first before opening selfie camera.', 'error');
                    return;
                }

                if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                    setSelfieStatus('Selfie camera is not supported on this browser/device.', 'error');
                    return;
                }

                const faceReady = await ensureFaceVerificationReady();
                if (!faceReady) {
                    captureSelfieButton.disabled = true;
                    return;
                }

                try {
                    stopSelfieStream();
                    selfieStream = await navigator.mediaDevices.getUserMedia({
                        video: {
                            facingMode: 'user',
                            width: { ideal: 720 },
                            height: { ideal: 720 },
                        },
                        audio: false,
                    });
                    selfieVideo.srcObject = selfieStream;
                    await selfieVideo.play();
                    captureSelfieButton.disabled = false;
                    startSelfieCameraButton.disabled = true;
                    setSelfieStatus('Camera is ready. Capture your selfie to unlock scanner.');
                } catch (error) {
                    startSelfieCameraButton.disabled = false;
                    captureSelfieButton.disabled = true;
                    setSelfieStatus('Unable to access selfie camera. Please allow camera permission.', 'error');
                }
            };

            const stopScanner = async (quiet = false) => {
                if (!scanner || !running) {
                    if (!quiet) setStatus('Scanner is already stopped.');
                    return;
                }
                try {
                    await scanner.stop();
                    await scanner.clear();
                    running = false;
                    if (!quiet) setStatus('Scanner stopped.');
                } catch (error) {
                    if (!quiet) setStatus('Unable to stop scanner cleanly.', 'error');
                }
            };

            const captureAndUploadSelfie = async () => {
                if (selfieUploading) return;
                if (!checklistCompleted) {
                    setSelfieStatus('Complete checklist first before face verification.', 'error');
                    return;
                }
                if (!selfieStream) {
                    setSelfieStatus('Selfie camera is not active. Click "Open Selfie Camera".', 'error');
                    return;
                }

                const videoWidth = selfieVideo.videoWidth || 640;
                const videoHeight = selfieVideo.videoHeight || 480;
                selfieCanvas.width = videoWidth;
                selfieCanvas.height = videoHeight;
                const context = selfieCanvas.getContext('2d');
                if (!context) {
                    setSelfieStatus('Unable to capture selfie right now.', 'error');
                    return;
                }

                context.drawImage(selfieVideo, 0, 0, videoWidth, videoHeight);

                const selfieBlob = await new Promise((resolve) => {
                    selfieCanvas.toBlob(resolve, 'image/jpeg', 0.92);
                });

                if (!(selfieBlob instanceof Blob)) {
                    setSelfieStatus('Selfie capture failed. Please try again.', 'error');
                    return;
                }

                selfieUploading = true;
                captureSelfieButton.disabled = true;
                setSelfieStatus('Verifying face identity...');

                if (selfieLocalPreviewUrl) URL.revokeObjectURL(selfieLocalPreviewUrl);
                selfieLocalPreviewUrl = URL.createObjectURL(selfieBlob);
                showSelfiePreview(selfieLocalPreviewUrl);

                const faceMatch = await verifySelfieFaceMatch();
                if (!faceMatch.passed) {
                    selfieUploading = false;
                    captureSelfieButton.disabled = false;
                    setSelfieStatus(faceMatch.message || 'Face verification failed.', 'error');
                    setStatus('Scanner remains locked. Face identity was not verified.', 'error');
                    return;
                }

                setSelfieStatus(`${faceMatch.message} Uploading verification record...`);

                const formData = new FormData();
                formData.append('selfie_image', selfieBlob, `selfie-${Date.now()}.jpg`);
                formData.append('face_verified', '1');
                formData.append('face_match_score', String(faceMatch.score ?? ''));
                formData.append('face_match_threshold', String(faceMatchThreshold));

                try {
                    const response = await fetch(selfieRoute, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: formData,
                    });

                    const data = await response.json();
                    if (!response.ok) {
                        throw new Error(data.message || 'Selfie verification failed.');
                    }

                    selfieVerificationId = data.selfie_verification_id;
                    const serverImageUrl = typeof data.image_url === 'string' && data.image_url.trim() !== ''
                        ? `${data.image_url}${data.image_url.includes('?') ? '&' : '?'}v=${Date.now()}`
                        : '';

                    if (serverImageUrl && await canLoadImage(serverImageUrl)) {
                        showSelfiePreview(serverImageUrl);
                    } else {
                        showSelfiePreview(selfieLocalPreviewUrl);
                    }

                    stopSelfieStream();
                    toggleScanControls(true);
                    retakeSelfieButton.disabled = false;
                    startSelfieCameraButton.disabled = false;
                    if (data.verification_mode === 'demo_selfie') {
                        setSelfieStatus('Demo selfie verification complete. QR scanner is now unlocked.', 'success');
                    } else {
                        setSelfieStatus(`Selfie + face match verified (score: ${Number(data.face_match_score ?? faceMatch.score).toFixed(4)}). QR scanner is now unlocked.`, 'success');
                    }
                    setStatus('Scanner unlocked. You can now scan checkpoint QR code.', 'success');
                } catch (error) {
                    captureSelfieButton.disabled = false;
                    setSelfieStatus(error.message || 'Failed to upload selfie.', 'error');
                } finally {
                    selfieUploading = false;
                }
            };

            const submitPayload = (payload) => {
                if (!payload || !payload.trim()) {
                    setStatus('QR payload is empty.', 'error');
                    return;
                }
                if (!checklistCompleted || !checklistPayload) {
                    setStatus('Complete checklist first before scanning.', 'error');
                    setChecklistStatus('Checklist is still incomplete.', 'error');
                    return;
                }
                if (!selfieVerificationId) {
                    setStatus('Face verification required before scanning.', 'error');
                    setSelfieStatus('Capture and upload selfie first to continue.', 'error');
                    return;
                }
                if (!navigator.geolocation) {
                    setStatus('Geolocation not supported on this device.', 'error');
                    return;
                }
                if (!isSecureLocationContext()) {
                    const message = `Cannot continue scan without secure location access.${secureLocationHelp()}`;
                    setStatus(message, 'error');
                    setCoordsMessage(message);
                    return;
                }

                checklistLinkWrap.style.display = 'none';
                setStatus('Capturing GPS location...');

                navigator.geolocation.getCurrentPosition(async (position) => {
                    try {
                        const response = await fetch(scanRoute, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                            body: JSON.stringify({
                                qr_payload: payload.trim(),
                                latitude: position.coords.latitude,
                                longitude: position.coords.longitude,
                                selfie_verification_id: selfieVerificationId,
                                checkpoint_status: checkpointStatusSelect.value,
                                pre_scan_checklist: checklistPayload,
                            }),
                        });

                        const data = await response.json();
                        if (response.ok) {
                            const meter = data.distance_meters ? ` Distance: ${Number(data.distance_meters).toFixed(2)}m.` : '';
                            setStatus(`${data.message}${meter}`, 'success');
                            if (data.checklist_url) {
                                checklistAnchor.href = data.checklist_url;
                                checklistLinkWrap.style.display = 'block';
                            }
                        } else {
                            setStatus(data.message || 'Scan rejected.', 'error');
                        }
                    } catch (error) {
                        setStatus('Unable to submit scan right now.', 'error');
                    }
                }, (error) => {
                    const message = resolveLocationErrorMessage(error);
                    setStatus(message, 'error');
                    setCoordsMessage(message);
                }, {
                    enableHighAccuracy: true,
                    timeout: 10000,
                    maximumAge: 0,
                });
            };

            const onScanSuccess = (decodedText) => {
                const now = Date.now();
                if (now - lastScanAt < 2500) return;
                lastScanAt = now;
                manualPayloadInput.value = decodedText;
                submitPayload(decodedText);
            };

            startButton.addEventListener('click', async () => {
                if (!checklistCompleted) {
                    setStatus('Complete checklist first before scanning.', 'error');
                    return;
                }
                if (!selfieVerificationId) {
                    setStatus('Take and verify selfie first before starting scanner.', 'error');
                    return;
                }
                if (!window.Html5Qrcode) {
                    setStatus('Scanner library failed to load.', 'error');
                    return;
                }
                if (running) {
                    setStatus('Scanner is already running.');
                    return;
                }
                scanner = new Html5Qrcode('qr-reader');
                try {
                    await scanner.start({ facingMode: 'environment' }, { fps: 10, qrbox: 220 }, onScanSuccess);
                    running = true;
                    setStatus('Scanner started. Point camera to QR code.');
                } catch (error) {
                    setStatus('Camera access failed. Use manual scan fallback.', 'error');
                }
            });

            stopButton.addEventListener('click', async () => {
                await stopScanner();
            });

            manualForm.addEventListener('submit', (event) => {
                event.preventDefault();
                submitPayload(manualPayloadInput.value);
            });

            completeChecklistButton.addEventListener('click', () => {
                void onChecklistComplete();
            });

            startSelfieCameraButton.addEventListener('click', async () => {
                await startSelfieCamera();
            });

            captureSelfieButton.addEventListener('click', async () => {
                await captureAndUploadSelfie();
            });

            retakeSelfieButton.addEventListener('click', async () => {
                await stopScanner(true);
                selfieVerificationId = null;
                toggleScanControls(false);
                checklistLinkWrap.style.display = 'none';
                clearSelfiePreview();
                retakeSelfieButton.disabled = true;
                setStatus('Scanner locked. Retake face verification first.');
                setSelfieStatus('Retake selfie in progress. Camera opening...');
                await startSelfieCamera();
            });

            // Map
            const mapElement = document.getElementById('guardPatrolMap');
            const coordsElement = document.getElementById('guardMapCoords');
            const locateButton = document.getElementById('locateGuardMap');
            const maximizeButton = document.getElementById('maximizeGuardMap');
            const isLikelyMobileDevice = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i
                .test(window.navigator.userAgent || '');
            const secureGeoHosts = new Set(['localhost', '127.0.0.1', '::1']);

            const showMapUnavailable = (message) => {
                if (!mapElement) return;
                mapElement.style.display = 'grid';
                mapElement.style.placeItems = 'center';
                mapElement.style.padding = '16px';
                mapElement.innerHTML = `<p style="margin:0;color:#64748b;font-size:0.86rem;text-align:center;">${message}</p>`;
            };

            const setCoordsMessage = (message) => {
                if (!coordsElement) return;
                coordsElement.textContent = message;
            };

            const isSecureLocationContext = () => window.isSecureContext || secureGeoHosts.has(window.location.hostname);

            const secureLocationHelp = () => {
                if (isSecureLocationContext()) {
                    return '';
                }

                if (isLikelyMobileDevice) {
                    return ' Open this site on HTTPS (not plain http://IP-address), then tap "Turn On Location" again.';
                }

                return ' Open this site on HTTPS, then try again.';
            };

            const resolveLocationErrorMessage = (error) => {
                const code = Number(error?.code);

                if (code === 1) {
                    return `Location permission denied. Allow location for this site in browser settings.${secureLocationHelp()}`;
                }

                if (code === 2) {
                    return 'Location unavailable. Turn on GPS/Location Services, move to an open area, then tap "Turn On Location" again.';
                }

                if (code === 3) {
                    return 'Location request timed out. Keep GPS on and tap "Turn On Location" again.';
                }

                const fallback = typeof error?.message === 'string' && error.message.trim() !== ''
                    ? error.message.trim()
                    : 'Unable to get your location.';

                if (!isSecureLocationContext()) {
                    return `Location is blocked because this page is not secure.${secureLocationHelp()}`;
                }

                return `Location error: ${fallback}`;
            };

            if (!mapElement) {
                return;
            }

            if (typeof ol === 'undefined') {
                showMapUnavailable('Map failed to load. Please check internet connection and refresh.');
                return;
            }

            const parseCoordinate = (value) => {
                const parsed = Number(value);
                return Number.isFinite(parsed) ? parsed : null;
            };

            const escapeHtml = (value) => {
                const safe = value === null || value === undefined ? '' : String(value);
                return safe
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');
            };

            const checkpointSource = new ol.source.Vector();
            const myLocationSource = new ol.source.Vector();
            const philippinesCenter = [121.7740, 12.8797];
            const initialZoom = 5;

            mapCheckpointData.forEach((checkpoint) => {
                const lat = parseCoordinate(checkpoint.latitude);
                const lng = parseCoordinate(checkpoint.longitude);
                if (lat === null || lng === null) return;

                const assigned = !!checkpoint.assigned;
                const pointColor = assigned ? '#16a34a' : '#0ea5e9';
                const popupHtml = `
                    <strong>${escapeHtml(checkpoint.name)}</strong><br>
                    <span style="color:#64748b;">Code: ${escapeHtml(checkpoint.code)}</span><br>
                    <span style="color:#64748b;">Type: ${escapeHtml(checkpoint.building_type_label || 'Building')}</span><br>
                    <span style="color:#64748b;">${assigned ? 'Assigned to you today' : 'Campus checkpoint'}</span>
                `;

                const feature = new ol.Feature({
                    geometry: new ol.geom.Point(ol.proj.fromLonLat([lng, lat])),
                    popup_html: popupHtml,
                });
                feature.setStyle(new ol.style.Style({
                    image: new ol.style.Circle({
                        radius: 7,
                        fill: new ol.style.Fill({ color: pointColor }),
                        stroke: new ol.style.Stroke({ color: '#ffffff', width: 2 }),
                    }),
                }));
                checkpointSource.addFeature(feature);
            });

            const mapShellElement = mapElement.closest('.guard-map-shell');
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
                        source: myLocationSource,
                        style: new ol.style.Style({
                            image: new ol.style.RegularShape({
                                points: 3,
                                radius: 8,
                                rotation: Math.PI,
                                fill: new ol.style.Fill({ color: '#0f172a' }),
                                stroke: new ol.style.Stroke({ color: '#ffffff', width: 2 }),
                            }),
                        }),
                    }),
                ],
                view: new ol.View({
                    center: ol.proj.fromLonLat(philippinesCenter),
                    zoom: initialZoom,
                }),
            });

            const view = map.getView();
            if (checkpointSource.getFeatures().length > 0) {
                const extent = checkpointSource.getExtent();
                if (!ol.extent.isEmpty(extent)) {
                    view.fit(extent, {
                        padding: [40, 40, 40, 40],
                        maxZoom: 18,
                        duration: 380,
                    });
                }
            }

            const popupElement = document.createElement('div');
            popupElement.className = 'guard-map-popup';
            mapElement.appendChild(popupElement);
            const popupOverlay = new ol.Overlay({
                element: popupElement,
                positioning: 'bottom-center',
                offset: [0, -14],
                stopEvent: false,
            });
            map.addOverlay(popupOverlay);

            const hidePopup = () => popupOverlay.setPosition(undefined);
            map.on('singleclick', (event) => {
                const [clickedLng, clickedLat] = ol.proj.toLonLat(event.coordinate);
                if (coordsElement) {
                    coordsElement.textContent = `Selected: ${clickedLat.toFixed(6)}, ${clickedLng.toFixed(6)}`;
                }

                const feature = map.forEachFeatureAtPixel(event.pixel, (item) => item, { hitTolerance: 6 });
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
                popupOverlay.setPosition(event.coordinate);
            });
            map.on('pointermove', (event) => {
                if (event.dragging) return;
                const hit = map.hasFeatureAtPixel(event.pixel, { hitTolerance: 6 });
                map.getTargetElement().style.cursor = hit ? 'pointer' : '';
            });
            map.on('movestart', hidePopup);

            let locationWatchId = null;
            let lastResumeLocationRefreshAt = 0;

            const stopLocationWatch = () => {
                if (locationWatchId === null || !navigator.geolocation) {
                    return;
                }

                navigator.geolocation.clearWatch(locationWatchId);
                locationWatchId = null;
            };

            const showMyLocation = (latitude, longitude, accuracy = null, shouldZoom = false) => {
                myLocationSource.clear();
                const projected = ol.proj.fromLonLat([longitude, latitude]);
                myLocationSource.addFeature(new ol.Feature({
                    geometry: new ol.geom.Point(projected),
                }));
                if (coordsElement) {
                    const accuracyLabel = Number.isFinite(Number(accuracy)) ? ` (+/-${Math.round(Number(accuracy))}m)` : '';
                    coordsElement.textContent = `My location: ${latitude.toFixed(6)}, ${longitude.toFixed(6)}${accuracyLabel}`;
                }
                if (locateButton) {
                    locateButton.textContent = 'Refresh Location';
                }
                if (shouldZoom) {
                    view.animate({ center: projected, zoom: 18, duration: 550 });
                }
            };

            const requestMyLocation = (manual = false) => {
                if (!navigator.geolocation) {
                    setCoordsMessage('Geolocation not supported on this browser.');
                    if (manual) {
                        setStatus('Geolocation not supported on this browser.', 'error');
                    }
                    return;
                }

                if (!isSecureLocationContext()) {
                    const message = `Location cannot be accessed on this page.${secureLocationHelp()}`;
                    setCoordsMessage(message);
                    if (manual) {
                        setStatus(message, 'error');
                    }
                    return;
                }

                setCoordsMessage(manual ? 'Requesting current location...' : 'Waiting for location permission...');

                if (manual && locationWatchId !== null) {
                    stopLocationWatch();
                }

                navigator.geolocation.getCurrentPosition(
                    (position) => {
                        const lat = Number(position?.coords?.latitude);
                        const lng = Number(position?.coords?.longitude);
                        if (!Number.isFinite(lat) || !Number.isFinite(lng)) return;
                        showMyLocation(lat, lng, position?.coords?.accuracy, true);
                    },
                    (error) => {
                        const message = resolveLocationErrorMessage(error);
                        setCoordsMessage(message);
                        if (manual) {
                            setStatus(message, 'error');
                        }
                    },
                    { enableHighAccuracy: true, timeout: 12000, maximumAge: 0 }
                );

                if (locationWatchId !== null) return;
                locationWatchId = navigator.geolocation.watchPosition(
                    (position) => {
                        const lat = Number(position?.coords?.latitude);
                        const lng = Number(position?.coords?.longitude);
                        if (!Number.isFinite(lat) || !Number.isFinite(lng)) return;
                        showMyLocation(lat, lng, position?.coords?.accuracy, false);
                    },
                    (error) => {
                        const message = resolveLocationErrorMessage(error);
                        setCoordsMessage(message);
                        if (manual) {
                            setStatus(message, 'error');
                        }
                        if (locateButton) {
                            locateButton.textContent = 'Turn On Location';
                        }
                        locationWatchId = null;
                    },
                    { enableHighAccuracy: true, timeout: 10000, maximumAge: 3000 }
                );
            };

            const refreshLocationAfterResume = () => {
                const now = Date.now();
                if (now - lastResumeLocationRefreshAt < 1200) {
                    return;
                }

                lastResumeLocationRefreshAt = now;
                requestMyLocation(false);
            };

            const isMapFullscreen = () => {
                if (!mapShellElement) return false;
                return document.fullscreenElement === mapShellElement
                    || document.webkitFullscreenElement === mapShellElement
                    || mapShellElement.classList.contains('is-maximized');
            };

            const refreshFullscreenButtonLabel = () => {
                if (!maximizeButton) return;
                maximizeButton.textContent = isMapFullscreen() ? 'Exit Fullscreen' : 'Maximize Map';
            };

            const refreshMapSize = () => {
                window.setTimeout(() => map.updateSize(), 90);
            };

            const toggleMapFullscreen = async () => {
                if (!mapShellElement) return;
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

            locateButton?.addEventListener('click', () => requestMyLocation(true));
            maximizeButton?.addEventListener('click', () => { void toggleMapFullscreen(); });
            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'visible') {
                    refreshLocationAfterResume();
                }
            });
            window.addEventListener('focus', refreshLocationAfterResume);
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

            window.addEventListener('beforeunload', () => {
                stopSelfieStream();
                if (selfieLocalPreviewUrl) {
                    URL.revokeObjectURL(selfieLocalPreviewUrl);
                    selfieLocalPreviewUrl = null;
                }
                if (scanner && running) {
                    scanner.stop().catch(() => {});
                }
                stopLocationWatch();
            });

            toggleScanControls(false);
            startSelfieCameraButton.disabled = true;
            setChecklistStatus('Checklist is required before selfie verification and scan.');
            setSelfieStatus('Complete checklist first, then face verification starts.');
            setStatus('Scanner is locked. Complete checklist and face verification first.');

            if ((!Array.isArray(faceEnrollmentImageUrls) || faceEnrollmentImageUrls.length === 0) && !selfieDemoFallbackEnabled) {
                setSelfieStatus('No face enrollment found for your account. Ask supervisor to upload your face images first.', 'error');
            }

            requestMyLocation(false);
        })();
    </script>
@endpush
