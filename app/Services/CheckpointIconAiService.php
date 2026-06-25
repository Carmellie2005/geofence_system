<?php

namespace App\Services;

use App\Models\Checkpoint;
use Illuminate\Support\Facades\Http;
use Throwable;

class CheckpointIconAiService
{
    /**
     * @return array{building_type: string, map_icon: string, confidence: float, source: string, reason: string}
     */
    public function classify(
        string $name,
        ?string $description = null,
        ?string $currentBuildingType = null,
        ?string $currentMapIcon = null
    ): array {
        $fallback = $this->fallbackClassify($name, $description, $currentBuildingType, $currentMapIcon);
        $apiKey = (string) config('services.openai.api_key');
        $model = (string) config('services.openai.model', 'gpt-4o-mini');

        if ($apiKey === '') {
            return $fallback;
        }

        try {
            $response = Http::timeout(20)
                ->withToken($apiKey)
                ->post('https://api.openai.com/v1/chat/completions', [
                    'model' => $model,
                    'temperature' => 0.1,
                    'messages' => [
                        [
                            'role' => 'system',
                            'content' => implode("\n", [
                                'You classify campus checkpoint locations into a building type and map icon.',
                                'Return JSON only with keys: building_type, map_icon, confidence, reason.',
                                'Allowed building_type values: '.implode(', ', array_keys(Checkpoint::buildingTypeOptions())).'.',
                                'Allowed map_icon values: '.implode(', ', array_keys(Checkpoint::mapIconCatalog())).'.',
                                'Prefer court icon/type for multi-purpose court, gym, basketball court, volleyball court.',
                            ]),
                        ],
                        [
                            'role' => 'user',
                            'content' => json_encode([
                                'name' => $name,
                                'description' => (string) $description,
                                'current_building_type' => (string) $currentBuildingType,
                                'current_map_icon' => (string) $currentMapIcon,
                            ]),
                        ],
                    ],
                ]);

            if (! $response->successful()) {
                return $fallback;
            }

            $content = trim((string) data_get($response->json(), 'choices.0.message.content', ''));
            if ($content === '') {
                return $fallback;
            }

            $decoded = $this->extractJsonObject($content);
            if (! is_array($decoded)) {
                return $fallback;
            }

            $buildingType = $this->ensureSupportedBuildingType(
                (string) ($decoded['building_type'] ?? ''),
                $name,
                $description
            );

            $mapIcon = $this->ensureSupportedIcon(
                (string) ($decoded['map_icon'] ?? ''),
                $buildingType,
                $name,
                $description
            );

            $confidence = (float) ($decoded['confidence'] ?? 0.0);
            $confidence = max(0.0, min(1.0, $confidence));

            $reason = trim((string) ($decoded['reason'] ?? ''));
            if ($reason === '') {
                $reason = 'AI classification result.';
            }

            return [
                'building_type' => $buildingType,
                'map_icon' => $mapIcon,
                'confidence' => $confidence,
                'source' => 'ai',
                'reason' => $reason,
            ];
        } catch (Throwable) {
            return $fallback;
        }
    }

    /**
     * @return array{building_type: string, map_icon: string, confidence: float, source: string, reason: string}
     */
    private function fallbackClassify(
        string $name,
        ?string $description = null,
        ?string $currentBuildingType = null,
        ?string $currentMapIcon = null
    ): array {
        $buildingType = $this->ensureSupportedBuildingType($currentBuildingType ?? '', $name, $description);
        $mapIcon = $this->ensureSupportedIcon($currentMapIcon ?? '', $buildingType, $name, $description);

        return [
            'building_type' => $buildingType,
            'map_icon' => $mapIcon,
            'confidence' => 0.62,
            'source' => 'heuristic',
            'reason' => 'Keyword-based fallback classification.',
        ];
    }

    private function ensureSupportedBuildingType(?string $rawType, string $name, ?string $description = null): string
    {
        $supportedTypes = array_keys(Checkpoint::buildingTypeOptions());
        $candidate = Checkpoint::normalizeBuildingType($rawType, $name, $description);
        if (in_array($candidate, $supportedTypes, true)) {
            return $candidate;
        }

        $inferred = Checkpoint::normalizeBuildingType(null, $name, $description);
        if (in_array($inferred, $supportedTypes, true)) {
            return $inferred;
        }

        return Checkpoint::BUILDING_TYPE_BUILDING;
    }

    private function ensureSupportedIcon(
        ?string $rawIcon,
        string $buildingType,
        string $name,
        ?string $description = null
    ): string {
        $supportedIcons = array_keys(Checkpoint::mapIconCatalog());
        $candidate = Checkpoint::normalizeMapIcon($rawIcon, $buildingType, $name, $description);
        if (in_array($candidate, $supportedIcons, true)) {
            return $candidate;
        }

        $defaultIcon = Checkpoint::defaultIconByType()[$buildingType] ?? Checkpoint::ICON_PIN;
        if (in_array($defaultIcon, $supportedIcons, true)) {
            return $defaultIcon;
        }

        return Checkpoint::ICON_PIN;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function extractJsonObject(string $content): ?array
    {
        $trimmed = trim($content);
        $decoded = json_decode($trimmed, true);
        if (is_array($decoded)) {
            return $decoded;
        }

        if (! preg_match('/\{.*\}/s', $trimmed, $matches)) {
            return null;
        }

        $decoded = json_decode((string) $matches[0], true);
        if (! is_array($decoded)) {
            return null;
        }

        return $decoded;
    }
}
