<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Handles secure upload, content validation, replacement, and deletion of event posters
 * on Laravel's `public` filesystem disk (`storage/app/public/posters/`).
 */
class PosterService
{
    private const DIRECTORY = 'posters';

    private const BLOCKED_EXTENSIONS = [
        'php', 'phtml', 'php3', 'php4', 'php5', 'phar',
        'html', 'htm', 'js', 'mjs', 'css', 'svg', 'svgz',
        'exe', 'dll', 'bat', 'cmd', 'sh', 'ps1',
    ];

    private const MIME_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/pjpeg' => 'jpg',
        'image/jfif' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
        'image/bmp' => 'bmp',
        'image/x-ms-bmp' => 'bmp',
        'image/tiff' => 'tiff',
        'image/avif' => 'avif',
        'image/heic' => 'heic',
        'image/heif' => 'heif',
        'image/x-icon' => 'ico',
        'image/vnd.microsoft.icon' => 'ico',
    ];

    /** Image types validated via PHP getimagesize() when supported. */
    private const RASTER_IMAGETYPES = [
        IMAGETYPE_JPEG,
        IMAGETYPE_PNG,
        IMAGETYPE_GIF,
        IMAGETYPE_BMP,
        IMAGETYPE_TIFF_II,
        IMAGETYPE_TIFF_MM,
        IMAGETYPE_ICO,
        IMAGETYPE_WEBP,
    ];

    public function store(UploadedFile $file, ?string $oldPath = null): string
    {
        if (! $file->isValid()) {
            throw new RuntimeException('The poster upload failed: ' . $file->getErrorMessage());
        }

        $clientExt = strtolower((string) $file->getClientOriginalExtension());
        if (in_array($clientExt, self::BLOCKED_EXTENSIONS, true)) {
            throw new RuntimeException('This file extension is not allowed for event posters.');
        }

        $detectedMime = strtolower((string) $file->getMimeType());
        if (! str_starts_with($detectedMime, 'image/') || $detectedMime === 'image/svg+xml') {
            throw new RuntimeException('Unsupported file type. Please upload a valid raster image file (SVG is not allowed).');
        }

        $realPath = $file->getRealPath();
        if (! $realPath || ! is_file($realPath)) {
            throw new RuntimeException('The uploaded poster file could not be read.');
        }

        $this->validateImageContents($realPath, $detectedMime);

        $extension = self::MIME_EXTENSIONS[$detectedMime]
            ?? strtolower((string) ($file->guessExtension() ?: $clientExt));

        $extension = preg_replace('/[^a-z0-9]/', '', $extension) ?: 'img';
        if (in_array($extension, self::BLOCKED_EXTENSIONS, true)) {
            throw new RuntimeException('Unsupported image extension.');
        }

        $disk = Storage::disk('public');
        if (! $disk->exists(self::DIRECTORY)) {
            $disk->makeDirectory(self::DIRECTORY);
        }

        $filename = Str::uuid()->toString() . '.' . $extension;
        $storedPath = $file->storeAs(self::DIRECTORY, $filename, 'public');

        if ($storedPath === false || ! $disk->exists($storedPath) || $disk->size($storedPath) <= 0) {
            if ($storedPath !== false && $disk->exists($storedPath)) {
                $disk->delete($storedPath);
            }
            throw new RuntimeException('Failed to save the event poster to public storage.');
        }

        if ($oldPath && $oldPath !== $storedPath) {
            $this->delete($oldPath);
        }

        return $storedPath;
    }

    public function delete(?string $path): void
    {
        if (! filled($path)) {
            return;
        }

        // Guard against path traversal.
        if (! str_starts_with($path, self::DIRECTORY . '/') || str_contains($path, '..')) {
            return;
        }

        $disk = Storage::disk('public');
        if ($disk->exists($path)) {
            $disk->delete($path);
        }
    }

    /**
     * Validate actual file contents, not just extension or declared MIME.
     */
    private function validateImageContents(string $realPath, string $detectedMime): void
    {
        $info = @getimagesize($realPath);
        if (is_array($info) && isset($info[0], $info[1], $info[2]) && $info[0] > 0 && $info[1] > 0) {
            // Confirm detected image type is a known safe raster format.
            if (defined('IMAGETYPE_AVIF')) {
                $allowed = [...self::RASTER_IMAGETYPES, IMAGETYPE_AVIF];
            } else {
                $allowed = self::RASTER_IMAGETYPES;
            }
            if (in_array($info[2], $allowed, true)) {
                return;
            }
        }

        // Fallback magic-byte check for AVIF / HEIC / HEIF ISO BMFF containers
        // (older GD builds may not return dimensions via getimagesize()).
        if (in_array($detectedMime, ['image/avif', 'image/heic', 'image/heif'], true)) {
            $header = (string) @file_get_contents($realPath, false, null, 0, 32);
            if (strlen($header) >= 12 && substr($header, 4, 4) === 'ftyp') {
                $brand = strtolower(substr($header, 8, 8));
                foreach (['avif', 'avis', 'heic', 'heix', 'hevc', 'hevx', 'mif1', 'msf1', 'heif'] as $sig) {
                    if (str_contains($brand, $sig)) {
                        return;
                    }
                }
            }
        }

        // Check BMP / TIFF / ICO magic signatures if getimagesize failed on minimal files.
        $head = (string) @file_get_contents($realPath, false, null, 0, 8);
        if ($detectedMime === 'image/bmp' || $detectedMime === 'image/x-ms-bmp') {
            if (str_starts_with($head, 'BM')) {
                return;
            }
        }
        if ($detectedMime === 'image/tiff' && (str_starts_with($head, "II*\0") || str_starts_with($head, "MM\0*"))) {
            return;
        }
        if (in_array($detectedMime, ['image/x-icon', 'image/vnd.microsoft.icon'], true) && str_starts_with($head, "\0\0\x01\0")) {
            return;
        }

        // Reject embedded PHP/HTML script payloads masquerading as images.
        $sample = strtolower((string) @file_get_contents($realPath, false, null, 0, 512));
        if (str_contains($sample, '<?php') || str_contains($sample, '<script') || str_contains($sample, '<svg')) {
            throw new RuntimeException('Malicious or unsupported content detected in the uploaded file.');
        }

        throw new RuntimeException('The uploaded file is not a valid image.');
    }
}
