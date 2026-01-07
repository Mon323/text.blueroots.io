<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;

class MmsFileConverter
{
    const MAX_FILE_SIZE = 500000; // 500KB - optimal for all carriers
    const MAX_VIDEO_DURATION = 20; // 20 seconds max
    const MAX_VIDEO_SIZE = 500000; // 500KB for videos
    
    // Image dimensions for different orientations
    const IMAGE_DIMENSIONS = [
        'portrait' => ['width' => 640, 'height' => 1138], // 16:9 aspect ratio
        'landscape' => ['width' => 1280, 'height' => 720], // 16:9 aspect ratio
        'square' => ['width' => 480, 'height' => 480]
    ];
    
    const SUPPORTED_IMAGE_FORMATS = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'];
    const SUPPORTED_VIDEO_FORMATS = ['mp4', 'mov', 'avi', 'mkv', '3gp', 'webm'];
    
    private $outputDir;
    
    public function __construct()
    {
        $this->outputDir = storage_path('app/public/mms_converted/');
        if (!file_exists($this->outputDir)) {
            mkdir($this->outputDir, 0755, true);
        }
    }
    
    /**
     * Convert and optimize file for MMS delivery
     */
    public function convertFile($filePath, $originalFilename = null)
    {
        if (!file_exists($filePath)) {
            throw new \Exception("File not found: {$filePath}");
        }
        
        $fileSize = filesize($filePath);
        $fileExtension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $originalFilename = $originalFilename ?: basename($filePath);
        
        Log::info('MMS File Converter - Starting conversion', [
            'original_file' => $originalFilename,
            'file_path' => $filePath,
            'original_size' => $fileSize,
            'extension' => $fileExtension
        ]);
        
        // Check if file is already within size limit and is in correct format
        if ($fileSize <= self::MAX_FILE_SIZE && $this->isOptimalFormat($filePath, $fileExtension)) {
            Log::info('MMS File Converter - File already optimal, no conversion needed');
            return $filePath;
        }
        
        // Determine file type and convert accordingly
        if (in_array($fileExtension, self::SUPPORTED_IMAGE_FORMATS)) {
            return $this->convertImage($filePath, $originalFilename);
        } elseif (in_array($fileExtension, self::SUPPORTED_VIDEO_FORMATS)) {
            return $this->convertVideo($filePath, $originalFilename);
        } else {
            throw new \Exception("Unsupported file format: {$fileExtension}");
        }
    }
    
    /**
     * Convert and optimize image for MMS
     */
    private function convertImage($filePath, $originalFilename)
    {
        try {
            $outputFilename = $this->generateOutputFilename($originalFilename, 'jpg');
            $outputPath = $this->outputDir . $outputFilename;
            
            // Load image with Intervention Image
            $manager = new ImageManager(new Driver());
            $image = $manager->read($filePath);
            
            // Get original dimensions
            $originalWidth = $image->width();
            $originalHeight = $image->height();
            
            Log::info('MMS Image Converter - Original dimensions', [
                'width' => $originalWidth,
                'height' => $originalHeight,
                'aspect_ratio' => round($originalWidth / $originalHeight, 2)
            ]);
            
            // Determine optimal dimensions based on aspect ratio
            $targetDimensions = $this->getOptimalImageDimensions($originalWidth, $originalHeight);
            
            // Handle animated GIFs specially - keep as GIF but optimize
            if (strtolower(pathinfo($filePath, PATHINFO_EXTENSION)) === 'gif') {
                return $this->optimizeAnimatedGif($filePath, $originalFilename);
            }
            
            // Resize image to optimal dimensions  
            $image = $image->coverDown($targetDimensions['width'], $targetDimensions['height']);
            
            // Convert to JPEG and optimize quality for file size
            $quality = 85; // Start with high quality
            do {
                $encoded = $image->toJpeg($quality);
                file_put_contents($outputPath, $encoded);
                $newSize = filesize($outputPath);
                
                Log::info('MMS Image Converter - Quality adjustment', [
                    'quality' => $quality,
                    'file_size' => $newSize,
                    'target_size' => self::MAX_FILE_SIZE
                ]);
                
                if ($newSize <= self::MAX_FILE_SIZE) {
                    break;
                }
                
                $quality -= 10; // Reduce quality
                
            } while ($quality > 20 && $newSize > self::MAX_FILE_SIZE);
            
            // If still too large, reduce dimensions further
            if ($newSize > self::MAX_FILE_SIZE) {
                $scaleFactor = sqrt(self::MAX_FILE_SIZE / $newSize);
                $newWidth = (int)($targetDimensions['width'] * $scaleFactor);
                $newHeight = (int)($targetDimensions['height'] * $scaleFactor);
                
                $image = $manager->read($filePath);
                $image = $image->coverDown($newWidth, $newHeight);
                $encoded = $image->toJpeg(75);
                file_put_contents($outputPath, $encoded);
                $newSize = filesize($outputPath);
                
                Log::info('MMS Image Converter - Final dimension reduction', [
                    'new_width' => $newWidth,
                    'new_height' => $newHeight,
                    'final_size' => $newSize
                ]);
            }
            
            Log::info('MMS Image Converter - Conversion complete', [
                'original_size' => filesize($filePath),
                'new_size' => $newSize,
                'compression_ratio' => round((1 - $newSize / filesize($filePath)) * 100, 2) . '%',
                'output_path' => $outputPath
            ]);
            
            return $outputPath;
            
        } catch (\Exception $e) {
            Log::error('MMS Image Converter - Failed', [
                'error' => $e->getMessage(),
                'file' => $filePath
            ]);
            throw new \Exception("Image conversion failed: " . $e->getMessage());
        }
    }
    
    /**
     * Optimize animated GIF without converting to static image
     */
    private function optimizeAnimatedGif($filePath, $originalFilename)
    {
        $outputFilename = $this->generateOutputFilename($originalFilename, 'gif');
        $outputPath = $this->outputDir . $outputFilename;
        
        // For now, just copy if under size limit, otherwise we'd need ImageMagick for GIF optimization
        $originalSize = filesize($filePath);
        if ($originalSize <= 600000) { // 600KB limit for GIFs as per best practices
            copy($filePath, $outputPath);
            Log::info('MMS GIF Converter - GIF copied as-is (under size limit)');
            return $outputPath;
        }
        
        // If too large, convert first frame to JPEG
        Log::warning('MMS GIF Converter - GIF too large, converting first frame to JPEG');
        return $this->convertImage($filePath, $originalFilename);
    }
    
    /**
     * Convert and optimize video for MMS
     */
    private function convertVideo($filePath, $originalFilename)
    {
        // For video conversion, we'd typically use FFmpeg
        // This is a simplified version - in production you'd want proper video processing
        
        Log::info('MMS Video Converter - Starting video conversion');
        
        $outputFilename = $this->generateOutputFilename($originalFilename, 'mp4');
        $outputPath = $this->outputDir . $outputFilename;
        
        // Check if FFmpeg is available
        if (!$this->isFFmpegAvailable()) {
            throw new \Exception('FFmpeg is required for video conversion but not available');
        }
        
        // Build FFmpeg command for MMS optimization
        $ffmpegCmd = sprintf(
            'ffmpeg -i %s -vcodec libx264 -acodec aac -vf "scale=480:640:force_original_aspect_ratio=decrease,pad=480:640:(ow-iw)/2:(oh-ih)/2" -t %d -fs %d -y %s 2>&1',
            escapeshellarg($filePath),
            self::MAX_VIDEO_DURATION,
            self::MAX_VIDEO_SIZE,
            escapeshellarg($outputPath)
        );
        
        Log::info('MMS Video Converter - FFmpeg command', ['command' => $ffmpegCmd]);
        
        exec($ffmpegCmd, $output, $returnCode);
        
        if ($returnCode !== 0 || !file_exists($outputPath)) {
            Log::error('MMS Video Converter - FFmpeg failed', [
                'return_code' => $returnCode,
                'output' => implode("\n", $output)
            ]);
            throw new \Exception('Video conversion failed');
        }
        
        $newSize = filesize($outputPath);
        Log::info('MMS Video Converter - Conversion complete', [
            'original_size' => filesize($filePath),
            'new_size' => $newSize,
            'output_path' => $outputPath
        ]);
        
        return $outputPath;
    }
    
    /**
     * Determine optimal image dimensions based on original aspect ratio
     */
    private function getOptimalImageDimensions($width, $height)
    {
        $aspectRatio = $width / $height;
        
        if ($aspectRatio > 1.5) {
            // Landscape
            return self::IMAGE_DIMENSIONS['landscape'];
        } elseif ($aspectRatio < 0.7) {
            // Portrait
            return self::IMAGE_DIMENSIONS['portrait'];
        } else {
            // Square or near-square
            return self::IMAGE_DIMENSIONS['square'];
        }
    }
    
    /**
     * Check if file is already in optimal format
     */
    private function isOptimalFormat($filePath, $extension)
    {
        // JPEG images under size limit are considered optimal
        return in_array($extension, ['jpg', 'jpeg']) && filesize($filePath) <= self::MAX_FILE_SIZE;
    }
    
    /**
     * Generate output filename with timestamp to avoid conflicts
     */
    private function generateOutputFilename($originalFilename, $newExtension)
    {
        $baseName = pathinfo($originalFilename, PATHINFO_FILENAME);
        $timestamp = time();
        return "{$baseName}_{$timestamp}_mms.{$newExtension}";
    }
    
    /**
     * Check if FFmpeg is available for video processing
     */
    private function isFFmpegAvailable()
    {
        exec('which ffmpeg', $output, $returnCode);
        return $returnCode === 0;
    }
    
    /**
     * Clean up old converted files (call periodically)
     */
    public function cleanupOldFiles($olderThanHours = 24)
    {
        $cutoffTime = time() - ($olderThanHours * 3600);
        $files = glob($this->outputDir . '*_mms.*');
        
        $deletedCount = 0;
        foreach ($files as $file) {
            if (filemtime($file) < $cutoffTime) {
                unlink($file);
                $deletedCount++;
            }
        }
        
        Log::info('MMS File Converter - Cleanup completed', [
            'deleted_files' => $deletedCount,
            'cutoff_hours' => $olderThanHours
        ]);
        
        return $deletedCount;
    }
    
    /**
     * Get file info for logging/debugging
     */
    public function getFileInfo($filePath)
    {
        if (!file_exists($filePath)) {
            return null;
        }
        
        $fileSize = filesize($filePath);
        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $mimeType = mime_content_type($filePath);
        
        $info = [
            'path' => $filePath,
            'size' => $fileSize,
            'size_kb' => round($fileSize / 1024, 2),
            'extension' => $extension,
            'mime_type' => $mimeType,
            'is_image' => in_array($extension, self::SUPPORTED_IMAGE_FORMATS),
            'is_video' => in_array($extension, self::SUPPORTED_VIDEO_FORMATS),
            'needs_conversion' => $fileSize > self::MAX_FILE_SIZE || !$this->isOptimalFormat($filePath, $extension)
        ];
        
        // Add image-specific info
        if ($info['is_image'] && function_exists('getimagesize')) {
            $imageInfo = getimagesize($filePath);
            if ($imageInfo) {
                $info['width'] = $imageInfo[0];
                $info['height'] = $imageInfo[1];
                $info['aspect_ratio'] = round($imageInfo[0] / $imageInfo[1], 2);
            }
        }
        
        return $info;
    }
}