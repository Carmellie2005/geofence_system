<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Checkpoint extends Model
{
    use HasFactory;

    public const BUILDING_TYPE_BUILDING = 'building';
    public const BUILDING_TYPE_ADMIN = 'admin_building';
    public const BUILDING_TYPE_ACADEMIC = 'academic_building';
    public const BUILDING_TYPE_LAB = 'laboratory';
    public const BUILDING_TYPE_OFFICE = 'office';
    public const BUILDING_TYPE_HALL = 'hall';
    public const BUILDING_TYPE_COURT = 'court';
    public const BUILDING_TYPE_DORM = 'dormitory';
    public const BUILDING_TYPE_LIBRARY = 'library';
    public const BUILDING_TYPE_FISHPOND = 'fishpond';
    public const BUILDING_TYPE_GATE = 'gate';
    public const BUILDING_TYPE_FACILITY = 'facility';
    public const BUILDING_TYPE_OTHER = 'other';

    public const ICON_BUILDING = 'building';
    public const ICON_ADMIN = 'admin';
    public const ICON_SCHOOL = 'school';
    public const ICON_LAB = 'lab';
    public const ICON_OFFICE = 'office';
    public const ICON_HALL = 'hall';
    public const ICON_COURT = 'court';
    public const ICON_DORM = 'dorm';
    public const ICON_LIBRARY = 'library';
    public const ICON_FISHPOND = 'fishpond';
    public const ICON_GATE = 'gate';
    public const ICON_FACILITY = 'facility';
    public const ICON_PIN = 'pin';

    protected $fillable = [
        'name',
        'code',
        'description',
        'building_type',
        'map_icon',
        'latitude',
        'longitude',
        'geofence_radius_m',
        'geofence_type',
        'geofence_polygon',
        'is_active',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'geofence_polygon' => 'array',
        'is_active' => 'boolean',
    ];

    public function patrolAssignments(): HasMany
    {
        return $this->hasMany(PatrolAssignment::class);
    }

    public function patrolLogs(): HasMany
    {
        return $this->hasMany(PatrolLog::class);
    }

    public function patrolScheduleAssignments(): HasMany
    {
        return $this->hasMany(PatrolScheduleAssignment::class);
    }

    public function incidentReports(): HasMany
    {
        return $this->hasMany(IncidentReport::class);
    }

    public function usesPolygonGeofence(): bool
    {
        $geofenceType = trim((string) $this->geofence_type);
        if ($geofenceType === 'disabled' || $geofenceType === 'circle') {
            return false;
        }

        return is_array($this->geofence_polygon) && count($this->geofence_polygon) >= 3;
    }

    public function usesCircleGeofence(): bool
    {
        return $this->geofence_type === 'circle' && (int) $this->geofence_radius_m > 0;
    }

    public function hasEnabledGeofence(): bool
    {
        return $this->usesPolygonGeofence() || $this->usesCircleGeofence();
    }

    public function buildingTypeLabel(): string
    {
        $raw = trim((string) $this->building_type);
        if ($raw === '') {
            return 'Building';
        }

        return Str::title(str_replace(['_', '-'], ' ', $raw));
    }

    /**
     * @return array<string, string>
     */
    public static function buildingTypeOptions(): array
    {
        return [
            self::BUILDING_TYPE_BUILDING => 'General Building',
            self::BUILDING_TYPE_ADMIN => 'Admin Building',
            self::BUILDING_TYPE_ACADEMIC => 'Academic Building',
            self::BUILDING_TYPE_LAB => 'Laboratory',
            self::BUILDING_TYPE_OFFICE => 'Office',
            self::BUILDING_TYPE_HALL => 'Hall',
            self::BUILDING_TYPE_COURT => 'Court / Gym',
            self::BUILDING_TYPE_DORM => 'Dormitory',
            self::BUILDING_TYPE_LIBRARY => 'Library',
            self::BUILDING_TYPE_FISHPOND => 'Fishpond Area',
            self::BUILDING_TYPE_GATE => 'Gate / Entrance',
            self::BUILDING_TYPE_FACILITY => 'Facility',
            self::BUILDING_TYPE_OTHER => 'Other',
        ];
    }

    /**
     * @return array<string, array{label: string, badge: string, color: string}>
     */
    public static function mapIconCatalog(): array
    {
        return [
            self::ICON_BUILDING => ['label' => 'Building', 'badge' => 'B', 'color' => '#0ea5e9'],
            self::ICON_ADMIN => ['label' => 'Admin', 'badge' => 'AD', 'color' => '#2563eb'],
            self::ICON_SCHOOL => ['label' => 'Academic', 'badge' => 'SC', 'color' => '#0891b2'],
            self::ICON_LAB => ['label' => 'Laboratory', 'badge' => 'LB', 'color' => '#7c3aed'],
            self::ICON_OFFICE => ['label' => 'Office', 'badge' => 'OF', 'color' => '#0369a1'],
            self::ICON_HALL => ['label' => 'Hall', 'badge' => 'HL', 'color' => '#0f766e'],
            self::ICON_COURT => ['label' => 'Court', 'badge' => 'CT', 'color' => '#ea580c'],
            self::ICON_DORM => ['label' => 'Dormitory', 'badge' => 'DR', 'color' => '#475569'],
            self::ICON_LIBRARY => ['label' => 'Library', 'badge' => 'LI', 'color' => '#4338ca'],
            self::ICON_FISHPOND => ['label' => 'Fishpond', 'badge' => 'FP', 'color' => '#0d9488'],
            self::ICON_GATE => ['label' => 'Gate', 'badge' => 'GT', 'color' => '#b45309'],
            self::ICON_FACILITY => ['label' => 'Facility', 'badge' => 'FC', 'color' => '#1d4ed8'],
            self::ICON_PIN => ['label' => 'Map Pin', 'badge' => 'PN', 'color' => '#334155'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function mapIconOptions(): array
    {
        return collect(self::mapIconCatalog())
            ->mapWithKeys(fn (array $meta, string $key): array => [$key => $meta['label']])
            ->all();
    }

    /**
     * @return array<string, string>
     */
    public static function defaultIconByType(): array
    {
        return [
            self::BUILDING_TYPE_BUILDING => self::ICON_BUILDING,
            self::BUILDING_TYPE_ADMIN => self::ICON_ADMIN,
            self::BUILDING_TYPE_ACADEMIC => self::ICON_SCHOOL,
            self::BUILDING_TYPE_LAB => self::ICON_LAB,
            self::BUILDING_TYPE_OFFICE => self::ICON_OFFICE,
            self::BUILDING_TYPE_HALL => self::ICON_HALL,
            self::BUILDING_TYPE_COURT => self::ICON_COURT,
            self::BUILDING_TYPE_DORM => self::ICON_DORM,
            self::BUILDING_TYPE_LIBRARY => self::ICON_LIBRARY,
            self::BUILDING_TYPE_FISHPOND => self::ICON_FISHPOND,
            self::BUILDING_TYPE_GATE => self::ICON_GATE,
            self::BUILDING_TYPE_FACILITY => self::ICON_FACILITY,
            self::BUILDING_TYPE_OTHER => self::ICON_PIN,
        ];
    }

    public static function normalizeBuildingType(
        ?string $buildingType,
        ?string $name = null,
        ?string $description = null
    ): string
    {
        $type = is_string($buildingType) ? trim($buildingType) : '';
        if ($type !== '') {
            $canonicalType = self::canonicalBuildingType($type);
            if ($canonicalType !== null) {
                return $canonicalType;
            }

            return mb_substr($type, 0, 50);
        }

        return self::inferBuildingTypeFromText($name, $description);
    }

    public static function normalizeMapIcon(
        ?string $iconKey,
        ?string $buildingType = null,
        ?string $name = null,
        ?string $description = null
    ): string
    {
        $icon = is_string($iconKey) ? trim($iconKey) : '';
        $icon = preg_replace('/[^A-Za-z0-9 _-]/', '', $icon ?? '') ?? '';
        $icon = trim($icon);
        $buildingTypeKey = self::normalizeBuildingType($buildingType, $name, $description);
        $defaultIcon = self::defaultIconByType()[$buildingTypeKey] ?? self::ICON_PIN;

        if ($icon === '' || in_array(Str::lower($icon), ['auto', 'default', 'system'], true)) {
            return $defaultIcon;
        }

        $canonicalIcon = self::canonicalIconKey($icon);
        if ($canonicalIcon !== null) {
            return $canonicalIcon;
        }

        return $defaultIcon;
    }

    /**
     * @return array{key: string, label: string, badge: string, color: string}
     */
    public function iconMeta(): array
    {
        $key = self::normalizeMapIcon($this->map_icon, $this->building_type);
        $catalog = self::mapIconCatalog();
        $catalogKey = Str::of($key)->lower()->replace(' ', '_')->replace('-', '_')->toString();

        if (array_key_exists($catalogKey, $catalog)) {
            $meta = $catalog[$catalogKey];

            return [
                'key' => $catalogKey,
                'label' => $meta['label'],
                'badge' => $meta['badge'],
                'color' => $meta['color'],
            ];
        }

        return [
            'key' => $key,
            'label' => $key,
            'badge' => $this->buildBadgeFromLabel($this->buildingTypeLabel()),
            'color' => $this->colorFromText($key),
        ];
    }

    private function buildBadgeFromLabel(string $label): string
    {
        $words = collect(preg_split('/\s+/', trim($label)) ?: [])
            ->filter(fn ($word) => $word !== '')
            ->values();

        if ($words->count() >= 2) {
            return Str::upper(Str::substr($words[0], 0, 1).Str::substr($words[1], 0, 1));
        }

        if ($words->count() === 1) {
            return Str::upper(Str::substr($words[0], 0, 2));
        }

        return 'CP';
    }

    private function colorFromText(string $text): string
    {
        $palette = ['#0ea5e9', '#2563eb', '#0891b2', '#7c3aed', '#0369a1', '#0f766e', '#4338ca', '#0d9488', '#b45309', '#334155'];
        $hash = abs(crc32(Str::lower($text)));
        $index = $hash % count($palette);

        return $palette[$index];
    }

    private static function canonicalBuildingType(string $rawType): ?string
    {
        $normalized = Str::of($rawType)
            ->lower()
            ->replace(['-', ' '], '_')
            ->trim('_')
            ->toString();

        $aliases = [
            'building' => self::BUILDING_TYPE_BUILDING,
            'bldg' => self::BUILDING_TYPE_BUILDING,
            'general_building' => self::BUILDING_TYPE_BUILDING,
            'admin' => self::BUILDING_TYPE_ADMIN,
            'administration' => self::BUILDING_TYPE_ADMIN,
            'admin_building' => self::BUILDING_TYPE_ADMIN,
            'academic' => self::BUILDING_TYPE_ACADEMIC,
            'school' => self::BUILDING_TYPE_ACADEMIC,
            'classroom' => self::BUILDING_TYPE_ACADEMIC,
            'academic_building' => self::BUILDING_TYPE_ACADEMIC,
            'laboratory' => self::BUILDING_TYPE_LAB,
            'lab' => self::BUILDING_TYPE_LAB,
            'office' => self::BUILDING_TYPE_OFFICE,
            'hall' => self::BUILDING_TYPE_HALL,
            'court' => self::BUILDING_TYPE_COURT,
            'gym' => self::BUILDING_TYPE_COURT,
            'gymnasium' => self::BUILDING_TYPE_COURT,
            'multipurpose_court' => self::BUILDING_TYPE_COURT,
            'multi_purpose_court' => self::BUILDING_TYPE_COURT,
            'multi-purpose_court' => self::BUILDING_TYPE_COURT,
            'basketball_court' => self::BUILDING_TYPE_COURT,
            'volleyball_court' => self::BUILDING_TYPE_COURT,
            'dorm' => self::BUILDING_TYPE_DORM,
            'dormitory' => self::BUILDING_TYPE_DORM,
            'home' => self::BUILDING_TYPE_DORM,
            'residence' => self::BUILDING_TYPE_DORM,
            'library' => self::BUILDING_TYPE_LIBRARY,
            'fishpond' => self::BUILDING_TYPE_FISHPOND,
            'fish_pond' => self::BUILDING_TYPE_FISHPOND,
            'pond' => self::BUILDING_TYPE_FISHPOND,
            'gate' => self::BUILDING_TYPE_GATE,
            'entrance' => self::BUILDING_TYPE_GATE,
            'facility' => self::BUILDING_TYPE_FACILITY,
            'other' => self::BUILDING_TYPE_OTHER,
        ];

        return $aliases[$normalized] ?? null;
    }

    private static function inferBuildingTypeFromText(?string $name, ?string $description = null): string
    {
        $haystack = Str::lower(trim(sprintf('%s %s', (string) $name, (string) $description)));
        if ($haystack === '') {
            return self::BUILDING_TYPE_BUILDING;
        }

        $keywordMap = [
            self::BUILDING_TYPE_COURT => ['court', 'multi purpose', 'multipurpose', 'gym', 'gymnasium', 'basketball', 'volleyball', 'badminton', 'covered court'],
            self::BUILDING_TYPE_FISHPOND => ['fishpond', 'fish pond', 'pond', 'fisheries', 'aquaculture'],
            self::BUILDING_TYPE_DORM => ['dorm', 'dormitory', 'home', 'house', 'residence'],
            self::BUILDING_TYPE_LIBRARY => ['library'],
            self::BUILDING_TYPE_GATE => ['gate', 'entrance', 'entry'],
            self::BUILDING_TYPE_ADMIN => ['admin', 'administration', 'registrar'],
            self::BUILDING_TYPE_OFFICE => ['office', 'hr', 'human resources'],
            self::BUILDING_TYPE_LAB => ['laboratory', 'lab'],
            self::BUILDING_TYPE_HALL => ['hall', 'auditorium', 'conference'],
            self::BUILDING_TYPE_ACADEMIC => ['building', 'school', 'classroom', 'college', 'it', 'marine', 'research', 'extension', 'agritech'],
        ];

        foreach ($keywordMap as $type => $keywords) {
            if (Str::contains($haystack, $keywords)) {
                return $type;
            }
        }

        return self::BUILDING_TYPE_BUILDING;
    }

    private static function canonicalIconKey(string $rawIcon): ?string
    {
        $normalized = Str::of($rawIcon)
            ->lower()
            ->replace(['-', ' '], '_')
            ->trim('_')
            ->toString();

        $aliases = [
            'building' => self::ICON_BUILDING,
            'admin' => self::ICON_ADMIN,
            'school' => self::ICON_SCHOOL,
            'academic' => self::ICON_SCHOOL,
            'lab' => self::ICON_LAB,
            'laboratory' => self::ICON_LAB,
            'office' => self::ICON_OFFICE,
            'hall' => self::ICON_HALL,
            'court' => self::ICON_COURT,
            'gym' => self::ICON_COURT,
            'gymnasium' => self::ICON_COURT,
            'multipurpose_court' => self::ICON_COURT,
            'multi_purpose_court' => self::ICON_COURT,
            'dorm' => self::ICON_DORM,
            'home' => self::ICON_DORM,
            'dormitory' => self::ICON_DORM,
            'library' => self::ICON_LIBRARY,
            'fishpond' => self::ICON_FISHPOND,
            'fish_pond' => self::ICON_FISHPOND,
            'pond' => self::ICON_FISHPOND,
            'gate' => self::ICON_GATE,
            'facility' => self::ICON_FACILITY,
            'pin' => self::ICON_PIN,
        ];

        if (isset($aliases[$normalized])) {
            return $aliases[$normalized];
        }

        $catalog = self::mapIconCatalog();
        if (isset($catalog[$normalized])) {
            return $normalized;
        }

        return null;
    }
}
