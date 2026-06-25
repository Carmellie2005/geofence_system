@extends('layouts.app')

@section('title', 'Analytics Dashboard | Campus Patrol Monitoring')

@section('content')
    <section class="panel">
        <div class="actions" style="justify-content: space-between;">
            <div>
                <h1 class="page-title">Incident and Patrol Analytics</h1>
                <p class="subtle">Rule-based trend summaries for incident frequency and patrol performance.</p>
            </div>
            <form method="GET" class="actions">
                <label class="field-label" for="days" style="margin: 0;">Window (days)</label>
                <select class="input" id="days" name="days" style="width: 120px;">
                    @foreach ([7, 14, 30, 60, 90] as $option)
                        <option value="{{ $option }}" @selected($days === $option)>{{ $option }}</option>
                    @endforeach
                </select>
                <button class="btn btn-secondary" type="submit">Apply</button>
            </form>
        </div>
    </section>

    <section class="grid three" style="margin-top: 12px;">
        <article class="panel"><div class="subtle">Incidents (Window)</div><h3 style="margin: 6px 0 0; font-size: 1.4rem;">{{ $summary['totalIncidents'] }}</h3></article>
        <article class="panel"><div class="subtle">Resolved Incidents</div><h3 style="margin: 6px 0 0; font-size: 1.4rem; color: #166534;">{{ $summary['resolvedIncidents'] }}</h3></article>
        <article class="panel"><div class="subtle">Verified Patrol Scans</div><h3 style="margin: 6px 0 0; font-size: 1.4rem;">{{ $summary['verifiedScans'] }}/{{ $summary['totalScans'] }}</h3></article>
    </section>

    <section class="panel" style="margin-top: 12px;">
        <div class="actions" style="justify-content: space-between;">
            <div>
                <h2 style="font-size: 1rem; margin: 0;">AI Insights</h2>
                <p class="subtle" style="margin: 4px 0 0;">
                    {{ $openAiConfigured ? 'Generate AI-powered operational insights from current analytics.' : 'OpenAI API key not configured. Fallback rule-based insights will be used.' }}
                </p>
            </div>
            <button class="btn" type="button" id="generate-ai-insights">Generate Insights</button>
        </div>
        <div id="ai-insights-output" class="panel" style="margin-top: 10px; background: #f8fafd; white-space: pre-wrap;">No insights generated yet.</div>
        <div class="subtle" id="ai-insights-meta" style="margin-top: 8px;"></div>
    </section>

    <section class="grid two" style="margin-top: 12px;">
        <article class="panel">
            <h2 style="font-size: 1rem;">Incident Categories</h2>
            <canvas id="incidentCategoriesChart" style="max-height: 300px;"></canvas>
        </article>
        <article class="panel">
            <h2 style="font-size: 1rem;">Top Reported Checkpoints</h2>
            <canvas id="topCheckpointsChart" style="max-height: 300px;"></canvas>
        </article>
    </section>

    <section class="grid two" style="margin-top: 12px;">
        <article class="panel">
            <h2 style="font-size: 1rem;">Incidents Over Time</h2>
            <canvas id="incidentsOverTimeChart" style="max-height: 300px;"></canvas>
        </article>
        <article class="panel">
            <h2 style="font-size: 1rem;">Patrol Completion Rate (%)</h2>
            <canvas id="completionRateChart" style="max-height: 300px;"></canvas>
        </article>
    </section>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        const incidentCategories = @json($incidentCategories);
        const topCheckpoints = @json($topCheckpoints);
        const incidentsOverTime = @json($incidentsOverTime);
        const completionRate = @json($completionRate);
        const days = @json($days);
        const aiInsightsRoute = @json(route('admin.analytics.insights'));
        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

        const barOptions = { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } };

        new Chart(document.getElementById('incidentCategoriesChart'), {
            type: 'bar',
            data: {
                labels: incidentCategories.map(row => row.category),
                datasets: [{ data: incidentCategories.map(row => row.total), backgroundColor: '#0f766e' }]
            },
            options: barOptions
        });

        new Chart(document.getElementById('topCheckpointsChart'), {
            type: 'bar',
            data: {
                labels: topCheckpoints.map(row => row.checkpoint_name),
                datasets: [{ data: topCheckpoints.map(row => row.total), backgroundColor: '#14532d' }]
            },
            options: barOptions
        });

        new Chart(document.getElementById('incidentsOverTimeChart'), {
            type: 'line',
            data: {
                labels: incidentsOverTime.map(row => row.report_date),
                datasets: [{ data: incidentsOverTime.map(row => row.total), borderColor: '#0f766e', backgroundColor: 'rgba(15, 118, 110, 0.2)', fill: true, tension: 0.2 }]
            },
            options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
        });

        new Chart(document.getElementById('completionRateChart'), {
            type: 'line',
            data: {
                labels: completionRate.map(row => row.patrol_date),
                datasets: [{ data: completionRate.map(row => row.rate), borderColor: '#b45309', backgroundColor: 'rgba(245, 158, 11, 0.2)', fill: true, tension: 0.2 }]
            },
            options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, max: 100 } } }
        });

        const generateButton = document.getElementById('generate-ai-insights');
        const outputBox = document.getElementById('ai-insights-output');
        const metaBox = document.getElementById('ai-insights-meta');

        generateButton.addEventListener('click', async () => {
            generateButton.disabled = true;
            outputBox.textContent = 'Generating AI insights...';
            metaBox.textContent = '';

            try {
                const response = await fetch(aiInsightsRoute, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({ days })
                });

                if (!response.ok) {
                    outputBox.textContent = 'Unable to generate insights right now.';
                    metaBox.textContent = 'Request failed.';
                    return;
                }

                const data = await response.json();
                outputBox.textContent = data.insights || 'No insights generated.';

                if (data.source === 'ai') {
                    metaBox.textContent = `Generated by AI model: ${data.model}`;
                } else {
                    metaBox.textContent = 'Generated using fallback rule-based insights (OpenAI key missing or API unavailable).';
                }
            } catch (error) {
                outputBox.textContent = 'Unable to generate insights right now.';
                metaBox.textContent = 'Network or server error.';
            } finally {
                generateButton.disabled = false;
            }
        });
    </script>
@endpush
