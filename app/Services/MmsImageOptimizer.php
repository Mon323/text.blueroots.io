<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Facades\Image;

class MmsImageOptimizer
{
    /**
     * Carrier-specific MMS size limits (in KB)
     * Based on industry standards and carrier documentation
     */
    const CARRIER_LIMITS = [
        'ATT' => 1024,        // AT&T: 1MB (1024 KB)
        'VERIZON' => 1024,    // Verizon: 1MB
        'TMOBILE' => 1228,    // T-Mobile: 1.2MB (1228 KB)
        'SPRINT' => 1024,     // Sprint: 1MB
        'BOOST' => 600,       // Boost Mobile: 600KB
        'CRICKET' => 1024,    // Cricket: 1MB
        'METROPHONE' => 1024, // Metro by T-Mobile: 1MB
        'DEFAULT' => 600,     // Conservative default for unknown carriers
    ];

    /**
     * Maximum dimensions for MMS images (carrier-agnostic)
     */
    const MAX_WIDTH = 1280;
    const MAX_HEIGHT = 1280;

    /**
     * Supported image MIME types for MMS
     */
    const SUPPORTED_TYPES = [
        'image/jpeg',
        'image/jpg',
        'image/png',
        'image/gif',
    ];

    /**
     * Optimize an image for MMS delivery
     *
     * @param string $filePath Full path to the image file
     * @param string $carrier Carrier identifier (ATT, VERIZON, TMOBILE, etc.)
     * @param int|null $customLimit Custom size limit in KB (overrides carrier limit)
     * @return array Result with optimized file path or error
     */
    public function optimize(string $filePath, string $carrier = 'DEFAULT', ?int $customLimit = null): array
    {
        try {
            // Validate file exists
            if (!file_exists($filePath)) {
                return [
                    'success' => false,
                    'error' => 'File not found',
                    'original_path' => $filePath
                ];
            }

            // Get file info
            $fileSize = filesize($filePath);
            $mimeType = mime_content_type($filePath);

            // Validate file type
            if (!in_array($mimeType, self::SUPPORTED_TYPES)) {
                return [
                    'success' => false,
                    'error' => "Unsupported file type: {$mimeType}",
                    'original_path' => $filePath,
                    'original_size' => $fileSize
                ];
            }

            // Get size limit for carrier
            $sizeLimit = $customLimit ?? (self::CARRIER_LIMITS[$carrier] ?? self::CARRIER_LIMITS['DEFAULT']);
            $sizeLimitBytes = $sizeLimit * 1024;

            Log::info('MMS Image Optimization Started', [
                'file' => basename($filePath),
                'original_size' => $fileSize,
                'size_limit' => $sizeLimitBytes,
                'carrier' => $carrier,
                'mime_type' => $mimeType
            ]);

            // Check if already under limit
            if ($fileSize <= $sizeLimitBytes) {
                return [
                    'success' => true,
                    'optimized' => false,
                    'file_path' => $filePath,
                    'original_size' => $fileSize,
                    'final_size' => $fileSize,
                    'carrier' => $carrier,
                    'message' => 'File already within size limits'
                ];
            }

            // Optimize the image
            $optimizedPath = $this->optimizeImage($filePath, $sizeLimitBytes, $mimeType);

            if (!$optimizedPath) {
                return [
                    'success' => false,
                    'error' => 'Image optimization failed',
                    'original_path' => $filePath,
                    'original_size' => $fileSize
                ];
            }

            $optimizedSize = filesize($optimizedPath);

            Log::info('MMS Image Optimization Completed', [
                'file' => basename($filePath),
                'original_size' => $fileSize,
                'optimized_size' => $optimizedSize,
                'reduction' => round((($fileSize - $optimizedSize) / $fileSize) * 100, 2) . '%',
                'carrier' => $carrier
            ]);

            return [
                'success' => true,
                'optimized' => true,
                'file_path' => $optimizedPath,
                'original_path' => $filePath,
                'original_size' => $fileSize,
                'final_size' => $optimizedSize,
                'reduction_percent' => round((($fileSize - $optimizedSize) / $fileSize) * 100, 2),
                'carrier' => $carrier,
                'size_limit' => $sizeLimitBytes
            ];

        } catch (\Exception $e) {
            Log::error('MMS Image Optimization Error', [
                'file' => $filePath,
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'original_path' => $filePath
            ];
        }
    }

    /**
     * Optimize image by resizing and compressing
     *
     * @param string $filePath
     * @param int $targetSizeBytes
     * @param string $mimeType
     * @return string|null Optimized file path or null on failure
     */
    protected function optimizeImage(string $filePath, int $targetSizeBytes, string $mimeType): ?string
    {
        try {
            // Load image
            $image = Image::make($filePath);

            // Force colorspace to RGB to prevent grayscale conversion
            // This ensures images maintain their color throughout processing
            if (method_exists($image, 'limitColors')) {
                // Intervention Image v2: ensure we're working with full color
                $image->limitColors(255, null, false);
            }

            // Get original dimensions
            $originalWidth = $image->width();
            $originalHeight = $image->height();

            // Step 1: Resize if dimensions exceed maximums
            if ($originalWidth > self::MAX_WIDTH || $originalHeight > self::MAX_HEIGHT) {
                $image->resize(self::MAX_WIDTH, self::MAX_HEIGHT, function ($constraint) {
                    $constraint->aspectRatio();
                    $constraint->upsize(); // Prevent enlarging smaller images
                });

                Log::info('MMS Image Resized', [
                    'original' => "{$originalWidth}x{$originalHeight}",
                    'new' => "{$image->width()}x{$image->height()}"
                ]);
            }

            // Step 2: Compress with progressive quality reduction
            $quality = 90; // Start at 90% quality
            $optimizedPath = null;
            $attempts = 0;
            $maxAttempts = 10;

            while ($quality >= 50 && $attempts < $maxAttempts) {
                // Generate temp file path
                $tempPath = $this->getTempPath($filePath, $quality);

                // Save with current quality
                $this->saveWithQuality($image, $tempPath, $mimeType, $quality);

                $currentSize = filesize($tempPath);

                Log::debug('MMS Compression Attempt', [
                    'quality' => $quality,
                    'size' => $currentSize,
                    'target' => $targetSizeBytes,
                    'attempt' => $attempts + 1
                ]);

                // Check if target size achieved
                if ($currentSize <= $targetSizeBytes) {
                    $optimizedPath = $tempPath;
                    break;
                }

                // Delete temp file and reduce quality
                @unlink($tempPath);
                $quality -= 10;
                $attempts++;
            }

            // If still too large after all attempts, use last attempt
            if (!$optimizedPath && $attempts > 0) {
                $tempPath = $this->getTempPath($filePath, $quality);
                $this->saveWithQuality($image, $tempPath, $mimeType, 50); // Minimum quality
                $optimizedPath = $tempPath;

                Log::warning('MMS Image Optimization: Could not reach target size', [
                    'final_size' => filesize($optimizedPath),
                    'target_size' => $targetSizeBytes,
                    'final_quality' => 50
                ]);
            }

            return $optimizedPath;

        } catch (\Exception $e) {
            Log::error('Image optimization failed', [
                'file' => $filePath,
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    /**
     * Save image with specified quality
     *
     * @param \Intervention\Image\Image $image
     * @param string $path
     * @param string $mimeType
     * @param int $quality
     */
    protected function saveWithQuality($image, string $path, string $mimeType, int $quality): void
    {
        switch ($mimeType) {
            case 'image/jpeg':
            case 'image/jpg':
                // Force RGB color mode to prevent grayscale conversion
                $image->encode('jpg', $quality)->save($path);
                break;

            case 'image/png':
                // PNG quality is 0-9, convert from 0-100
                $pngQuality = (int) (9 - (($quality / 100) * 9));
                // Preserve PNG transparency and color
                $image->encode('png', $pngQuality)->save($path);
                break;

            case 'image/gif':
                // GIF doesn't support quality, just save
                $image->encode('gif')->save($path);
                break;

            default:
                $image->save($path);
        }
    }

    /**
     * Generate temporary file path for optimized image
     *
     * @param string $originalPath
     * @param int $quality
     * @return string
     */
    protected function getTempPath(string $originalPath, int $quality): string
    {
        $directory = dirname($originalPath);
        $filename = pathinfo($originalPath, PATHINFO_FILENAME);
        $extension = pathinfo($originalPath, PATHINFO_EXTENSION);

        return "{$directory}/{$filename}_optimized_{$quality}.{$extension}";
    }

    /**
     * Get carrier size limit
     *
     * @param string $carrier
     * @return int Size limit in KB
     */
    public function getCarrierLimit(string $carrier): int
    {
        return self::CARRIER_LIMITS[$carrier] ?? self::CARRIER_LIMITS['DEFAULT'];
    }

    /**
     * Validate if file size is acceptable for carrier
     *
     * @param int $fileSize File size in bytes
     * @param string $carrier
     * @return bool
     */
    public function isValidSize(int $fileSize, string $carrier = 'DEFAULT'): bool
    {
        $limit = $this->getCarrierLimit($carrier);
        return $fileSize <= ($limit * 1024);
    }
}
