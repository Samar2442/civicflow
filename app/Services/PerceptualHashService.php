<?php

namespace App\Services;

use App\Models\IncidentEvidence;
use Illuminate\Support\Facades\Storage;

class PerceptualHashService
{
    public function computeDHashFromFile(string $fullPath, string $mimeType): ?array
    {
        if (! extension_loaded('gd') || ! is_file($fullPath)) {
            return null;
        }

        $src = match ($mimeType) {
            'image/jpeg' => @imagecreatefromjpeg($fullPath),
            'image/png' => @imagecreatefrompng($fullPath),
            default => null,
        };

        if (! $src) {
            return null;
        }

        $resized = imagecreatetruecolor(9, 8);
        imagecopyresampled($resized, $src, 0, 0, 0, 0, 9, 8, imagesx($src), imagesy($src));

        $gray = [];
        for ($y = 0; $y < 8; $y++) {
            for ($x = 0; $x < 9; $x++) {
                $rgb = imagecolorat($resized, $x, $y);
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;
                $gray[$y][$x] = (int) round(0.299 * $r + 0.587 * $g + 0.114 * $b);
            }
        }

        imagedestroy($src);
        imagedestroy($resized);

        $bits = '';
        $ones = 0;
        for ($y = 0; $y < 8; $y++) {
            for ($x = 0; $x < 8; $x++) {
                $bit = $gray[$y][$x] > $gray[$y][$x + 1] ? '1' : '0';
                if ($bit === '1') {
                    $ones++;
                }
                $bits .= $bit;
            }
        }

        $hex = '';
        for ($i = 0; $i < 64; $i += 4) {
            $hex .= dechex((int) bindec(substr($bits, $i, 4)));
        }

        // Solid/blank/low-entropy images have near-0 or near-64 ones; flag as generic warning.
        $isGeneric = $ones <= 3 || $ones >= 61;

        return [
            'hash_hex' => $hex,
            'is_generic_warning' => $isGeneric,
        ];
    }

    public function computeAndStoreForEvidence(IncidentEvidence $evidence): ?string
    {
        if ($evidence->evidence_type !== 'image') {
            return null;
        }

        $fullPath = Storage::disk($evidence->disk)->path($evidence->path);
        $result = $this->computeDHashFromFile($fullPath, $evidence->mime_type);

        if (! $result) {
            return null;
        }

        $evidence->incident()->first()?->evidence()->where('id', $evidence->id)->exists();

        \App\Models\ImagePerceptualHash::updateOrCreate(
            ['incident_evidence_id' => $evidence->id],
            [
                'incident_id' => $evidence->incident_id,
                'algorithm' => 'dhash_64',
                'hash_hex' => $result['hash_hex'],
                'is_generic_warning' => $result['is_generic_warning'],
                'computed_at' => now(),
            ]
        );

        return $result['hash_hex'];
    }

    public function hammingDistance(string $hexA, string $hexB): int
    {
        if (strlen($hexA) !== 16 || strlen($hexB) !== 16) {
            return 64;
        }

        $distance = 0;
        for ($i = 0; $i < 16; $i++) {
            $xor = hexdec($hexA[$i]) ^ hexdec($hexB[$i]);
            $distance += substr_count(decbin($xor), '1');
        }

        return $distance;
    }

    public function similarityScore(string $hexA, string $hexB): float
    {
        $dist = $this->hammingDistance($hexA, $hexB);

        return round(max(0.0, (1 - ($dist / 64)) * 100), 2);
    }
}
