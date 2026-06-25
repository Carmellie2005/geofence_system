<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class AnalyticsAiService
{
    public function generateInsights(array $analyticsData): array
    {
        $apiKey = (string) config('services.openai.api_key');
        $model = (string) config('services.openai.model', 'gpt-4o-mini');

        if ($apiKey === '') {
            return [
                'source' => 'fallback',
                'model' => null,
                'insights' => $this->buildFallbackInsights($analyticsData),
            ];
        }

        $promptPayload = [
            'days' => $analyticsData['days'],
            'summary' => $analyticsData['summary'],
            'incident_categories' => $analyticsData['incidentCategories'],
            'top_checkpoints' => $analyticsData['topCheckpoints'],
            'incidents_over_time' => $analyticsData['incidentsOverTime'],
            'completion_rate' => $analyticsData['completionRate'],
        ];

        $response = Http::timeout(25)
            ->withToken($apiKey)
            ->post('https://api.openai.com/v1/chat/completions', [
                'model' => $model,
                'temperature' => 0.3,
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'You are a campus security analytics assistant. Return concise operational insights in plain text. Output exactly 5 bullet points, each starting with "- ".',
                    ],
                    [
                        'role' => 'user',
                        'content' => "Analyze this JSON analytics payload and produce actionable insights for supervisors:\n".json_encode($promptPayload),
                    ],
                ],
            ]);

        if (! $response->successful()) {
            return [
                'source' => 'fallback',
                'model' => null,
                'insights' => $this->buildFallbackInsights($analyticsData),
            ];
        }

        $content = trim((string) data_get($response->json(), 'choices.0.message.content', ''));

        if ($content === '') {
            return [
                'source' => 'fallback',
                'model' => null,
                'insights' => $this->buildFallbackInsights($analyticsData),
            ];
        }

        return [
            'source' => 'ai',
            'model' => $model,
            'insights' => $content,
        ];
    }

    private function buildFallbackInsights(array $analyticsData): string
    {
        $summary = $analyticsData['summary'];
        $categories = $analyticsData['incidentCategories'];
        $topCheckpoints = $analyticsData['topCheckpoints'];
        $completion = $analyticsData['completionRate'];

        $topCategory = $categories[0]['category'] ?? 'N/A';
        $topCategoryCount = $categories[0]['total'] ?? 0;

        $topCheckpoint = $topCheckpoints[0]['checkpoint_name'] ?? 'N/A';
        $topCheckpointCount = $topCheckpoints[0]['total'] ?? 0;

        $avgCompletion = 0.0;
        if (count($completion) > 0) {
            $avgCompletion = round(array_sum(array_column($completion, 'rate')) / count($completion), 1);
        }

        $resolutionRate = $summary['totalIncidents'] > 0
            ? round(($summary['resolvedIncidents'] / $summary['totalIncidents']) * 100, 1)
            : 0.0;

        return implode("\n", [
            '- Top incident category is "'.$topCategory.'" ('.$topCategoryCount.' reports). Focus patrol briefings on this risk pattern.',
            '- Most frequently reported checkpoint is "'.$topCheckpoint.'" ('.$topCheckpointCount.' incidents). Consider additional supervision in this zone.',
            '- Patrol verification average completion is '.$avgCompletion.'% across the selected window. Use this as baseline for shift compliance targets.',
            '- Incident resolution rate is '.$resolutionRate.'%. Prioritize pending incidents older than 24 hours to improve response quality.',
            '- Compare high-incident periods with rejected scan spikes to identify staffing or route adjustment opportunities.',
        ]);
    }
}

