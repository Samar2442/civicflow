<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiskFactorConfiguration extends Model
{
    public const DEFAULT_WEIGHTS = [
        'safety' => 0.30,
        'public_impact' => 0.20,
        'location_importance' => 0.15,
        'issue_duration' => 0.10,
        'emergency_potential' => 0.15,
        'infrastructure_vulnerability' => 0.10,
    ];

    public const DEFAULT_BANDS = [
        'low' => [0, 19.99],
        'moderate' => [20, 39.99],
        'high' => [40, 59.99],
        'very_high' => [60, 79.99],
        'critical' => [80, 100],
    ];

    public const DEFAULT_DUPLICATE_WEIGHTS = [
        'geo' => 0.35,
        'category' => 0.20,
        'text' => 0.20,
        'image' => 0.20,
        'time' => 0.05,
    ];

    protected $fillable = [
        'municipality_id',
        'weights',
        'bands',
        'duplicate_weights',
        'version',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'weights' => 'array',
            'bands' => 'array',
            'duplicate_weights' => 'array',
        ];
    }

    public function municipality(): BelongsTo
    {
        return $this->belongsTo(Municipality::class);
    }

    public static function forMunicipality(?int $municipalityId): self
    {
        $config = $municipalityId
            ? static::where('municipality_id', $municipalityId)->first()
            : null;

        if ($config) {
            return $config;
        }

        return static::firstOrCreate(
            ['municipality_id' => null],
            [
                'weights' => self::DEFAULT_WEIGHTS,
                'bands' => self::DEFAULT_BANDS,
                'duplicate_weights' => self::DEFAULT_DUPLICATE_WEIGHTS,
                'version' => 'v1.0',
            ]
        );
    }
}
