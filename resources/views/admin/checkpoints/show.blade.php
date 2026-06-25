@extends('layouts.app')

@section('title', 'Checkpoint QR | Campus Patrol Monitor')

@section('content')
    <section class="panel">
        <h1 class="page-title">Checkpoint QR Code</h1>
        <p class="subtle">Print or distribute this QR code for guard scanning at the physical checkpoint.</p>
    </section>

    <section class="grid two" style="margin-top: 14px;">
        <article class="panel" style="display: grid; place-items: center;">
            <div id="qr-canvas"></div>
            <p style="margin-top: 12px; font-family: 'Sora', sans-serif;">
                QR Payload: <code>{{ $checkpoint->code }}</code>
            </p>
            <button class="btn btn-secondary" type="button" onclick="window.print()">Print QR</button>
        </article>

        <article class="panel">
            <h3 style="margin-bottom: 8px;">Checkpoint Details</h3>
            <p><strong>Name:</strong> {{ $checkpoint->name }}</p>
            <p><strong>Code:</strong> <code>{{ $checkpoint->code }}</code></p>
            <p><strong>Description:</strong> {{ $checkpoint->description ?: 'No description' }}</p>
            <p><strong>Type:</strong> {{ $checkpoint->buildingTypeLabel() }}</p>
            <p><strong>Map Icon:</strong> {{ $checkpoint->map_icon ?: 'pin' }}</p>
            <p><strong>Coordinates:</strong> {{ number_format($checkpoint->latitude, 6) }}, {{ number_format($checkpoint->longitude, 6) }}</p>
            <p><strong>Geofence Type:</strong> POLYGON</p>
            <p><strong>Polygon Points:</strong> {{ is_array($checkpoint->geofence_polygon) ? count($checkpoint->geofence_polygon) : 0 }}</p>
            <p><strong>Status:</strong> {{ $checkpoint->is_active ? 'Active' : 'Inactive' }}</p>

            <div class="actions" style="margin-top: 14px;">
                <a href="{{ route('admin.checkpoints.edit', $checkpoint) }}" class="btn">Edit</a>
                <a href="{{ route('admin.checkpoints.index') }}" class="btn btn-secondary">Back to List</a>
            </div>
        </article>
    </section>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
    <script>
        new QRCode(document.getElementById("qr-canvas"), {
            text: @json($checkpoint->code),
            width: 250,
            height: 250,
            colorDark : "#15343f",
            colorLight : "#ffffff",
            correctLevel : QRCode.CorrectLevel.H
        });
    </script>
@endpush
