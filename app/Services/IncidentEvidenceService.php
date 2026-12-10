<?php

namespace App\Services;

use App\Models\Incident;
use App\Models\IncidentEvidence;
use App\Models\IncidentReport;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class IncidentEvidenceService
{
    private const ALLOWED_MIME_TYPES = [
        'image/jpeg' => 'image',
        'image/png' => 'image',
        'image/webp' => 'image',
        'application/pdf' => 'document',
        'video/mp4' => 'video',
    ];

    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function store(
        User $actor,
        Incident $incident,
        UploadedFile $file,
        ?IncidentReport $report = null,
    ): IncidentEvidence {
        $mimeType = $file->getMimeType() ?? 'application/octet-stream';
        if (! array_key_exists($mimeType, self::ALLOWED_MIME_TYPES)) {
            throw new \InvalidArgumentException("Unsupported or unsafe MIME type: {$mimeType}");
        }

        $evidenceType = self::ALLOWED_MIME_TYPES[$mimeType];
        $extension = strtolower($file->getClientOriginalExtension() ?: 'bin');
        $uuid = Str::uuid()->toString();
        $directory = sprintf('incidents/%d/%d', $incident->municipality_id, $incident->id);
        $filename = "{$uuid}.{$extension}";

        $path = $file->storeAs($directory, $filename, 'local');

        $width = null;
        $height = null;
        $thumbnailPath = null;

        if ($evidenceType === 'image') {
            $fullPath = Storage::disk('local')->path($path);
            $info = @getimagesize($fullPath);
            if ($info !== false) {
                $width = $info[0];
                $height = $info[1];
            }
            $thumbnailPath = $this->generateThumbnail($fullPath, $directory, $uuid, $mimeType);
        }

        $evidence = IncidentEvidence::create([
            'incident_id' => $incident->id,
            'incident_report_id' => $report?->id,
            'municipality_id' => $incident->municipality_id,
            'uploaded_by' => $actor->id,
            'disk' => 'local',
            'path' => $path,
            'thumbnail_path' => $thumbnailPath,
            'original_name' => basename($file->getClientOriginalName()),
            'mime_type' => $mimeType,
            'extension' => $extension,
            'size_bytes' => $file->getSize(),
            'width' => $width,
            'height' => $height,
            'evidence_type' => $evidenceType,
            'is_public' => false,
        ]);

        $this->auditLogger->log(
            action: 'incident.evidence_uploaded',
            actor: $actor,
            auditable: $evidence,
            newValues: ['incident_id' => $incident->id, 'mime_type' => $mimeType, 'size_bytes' => $evidence->size_bytes],
            municipalityId: $incident->municipality_id,
        );

        return $evidence;
    }

    public function delete(User $actor, IncidentEvidence $evidence, ?string $reason = null): void
    {
        $evidence->update(['deleted_by' => $actor->id]);
        $evidence->delete();

        $this->auditLogger->log(
            action: 'incident.evidence_deleted',
            actor: $actor,
            auditable: $evidence,
            metadata: ['reason' => $reason, 'original_name' => $evidence->original_name],
            municipalityId: $evidence->municipality_id,
        );
    }

    private function generateThumbnail(string $sourcePath, string $directory, string $uuid, string $mimeType): ?string
    {
        if (! extension_loaded('gd')) {
            return null;
        }

        $src = match ($mimeType) {
            'image/jpeg' => @imagecreatefromjpeg($sourcePath),
            'image/png' => @imagecreatefrompng($sourcePath),
            default => null,
        };

        if (! $src) {
            return null;
        }

        $origW = imagesx($src);
        $origH = imagesy($src);
        if ($origW <= 0 || $origH <= 0) {
            imagedestroy($src);
            return null;
        }

        $maxDim = 320;
        $scale = min($maxDim / $origW, $maxDim / $origH, 1.0);
        $newW = max(1, (int) round($origW * $scale));
        $newH = max(1, (int) round($origH * $scale));

        $thumb = imagecreatetruecolor($newW, $newH);
        imagecopyresampled($thumb, $src, 0, 0, 0, 0, $newW, $newH, $origW, $origH);

        $thumbRelative = "{$directory}/thumbs/{$uuid}_thumb.jpg";
        $thumbFull = Storage::disk('local')->path($thumbRelative);
        @mkdir(dirname($thumbFull), 0775, true);
        imagejpeg($thumb, $thumbFull, 80);

        imagedestroy($src);
        imagedestroy($thumb);

        return $thumbRelative;
    }
}
