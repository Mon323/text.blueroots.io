<?php

namespace App\Services;

use Exception;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MmsFileProcessor
{
    // MMS-compatible MIME types
    const SUPPORTED_IMAGES = [
        'image/jpeg', 'image/jpg', 'image/png', 'image/gif'
    ];
    
    const SUPPORTED_VIDEOS = [
        'video/mp4', 'video/mpeg', 'video/quicktime'
    ];
    
    const SUPPORTED_AUDIO = [
        'audio/mpeg', 'audio/mp3', 'audio/wav', 'audio/aac'
    ];
    
    // Conversion mappings
    const IMAGE_CONVERSIONS = [
        'image/webp' => 'image/jpeg',
        'image/bmp' => 'image/jpeg', 
        'image/tiff' => 'image/jpeg',
        'image/x-icon' => 'image/png'
    ];
    
    // File size limits (bytes)
    const MAX_IMAGE_SIZE = 5 * 1024 * 1024; // 5MB
    const MAX_VIDEO_SIZE = 10 * 1024 * 1024; // 10MB
    const MAX_AUDIO_SIZE = 5 * 1024 * 1024; // 5MB
    
    private $linodeConfig;
    
    public function __construct()
    {
        $this->linodeConfig = [
            'key' => env('LINODE_OBJECT_STORAGE_KEY'),
            'secret' => env('LINODE_OBJECT_STORAGE_SECRET'),
            'region' => env('LINODE_OBJECT_STORAGE_REGION', 'us-east-1'),
            'bucket' => env('LINODE_OBJECT_STORAGE_BUCKET', 'nexus-mms-files'),
            'endpoint' => env('LINODE_OBJECT_STORAGE_ENDPOINT')
        ];
    }
    
    /**
     * Process and upload MMS files
     */
    public function processFiles(array $files): array
    {
        $processedFiles = [];
        
        foreach ($files as $file) {
            if (!$file instanceof UploadedFile) {
                continue;
            }
            
            try {
                $result = $this->processSingleFile($file);
                if ($result) {
                    $processedFiles[] = $result;
                }
            } catch (Exception $e) {
                \Log::error("MMS file processing failed: " . $e->getMessage(), [
                    'file' => $file->getClientOriginalName()
                ]);
                // Continue processing other files
            }
        }
        
        return $processedFiles;
    }
    
    /**
     * Process a single file
     */
    private function processSingleFile(UploadedFile $file): ?array
    {
        $originalMimeType = $file->getMimeType();
        $originalSize = $file->getSize();
        
        // Validate file type
        if (!$this->isValidMmsFile($originalMimeType)) {
            throw new Exception("Unsupported file type: {$originalMimeType}");
        }
        
        // Validate file size
        $this->validateFileSize($originalMimeType, $originalSize);
        
        // Generate unique filename
        $uuid = Str::uuid();
        $tempPath = storage_path("app/temp/{$uuid}");
        
        // Process based on file type
        if ($this->isImage($originalMimeType)) {
            return $this->processImage($file, $tempPath, $uuid);
        } elseif ($this->isVideo($originalMimeType)) {
            return $this->processVideo($file, $tempPath, $uuid);
        } elseif ($this->isAudio($originalMimeType)) {
            return $this->processAudio($file, $tempPath, $uuid);
        }
        
        return null;
    }
    
    /**
     * Process image files with conversion and optimization
     */
    private function processImage(UploadedFile $file, string $tempPath, string $uuid): array
    {
        $originalMimeType = $file->getMimeType();
        $targetMimeType = $this->getTargetMimeType($originalMimeType);
        $targetExtension = $this->getExtensionFromMimeType($targetMimeType);
        
        // Check if we can process this image with GD
        $image = $this->createImageResource($file, $originalMimeType);
        
        if ($image) {
            // GD processing available - optimize and convert
            try {
                $optimizedImage = $this->optimizeImage($image, $targetMimeType);
                
                // Save processed image to temp file
                $processedFile = $tempPath . '.' . $targetExtension;
                $this->saveImageResource($optimizedImage, $processedFile, $targetMimeType);
                
                // Clean up GD resources
                imagedestroy($image);
                if ($optimizedImage !== $image) {
                    imagedestroy($optimizedImage);
                }
                
                $fileSize = filesize($processedFile);
                
            } catch (\Exception $e) {
                // Fall back to uploading original file
                \Log::warning("Image optimization failed, uploading original: " . $e->getMessage());
                $processedFile = $tempPath . '.' . $file->getClientOriginalExtension();
                $file->move(dirname($processedFile), basename($processedFile));
                $targetMimeType = $originalMimeType;
                $targetExtension = $file->getClientOriginalExtension();
                $fileSize = $file->getSize();
            }
            
        } else {
            // No GD support or unsupported format - upload original file
            \Log::info("GD processing not available, uploading original image file");
            $processedFile = $tempPath . '.' . $file->getClientOriginalExtension();
            
            // Ensure directory exists
            $dir = dirname($processedFile);
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            
            // Get file size before moving (as temp file might be cleaned up)
            $fileSize = $file->getSize();
            
            // Move file to our temp location
            $file->move($dir, basename($processedFile));
            $targetMimeType = $originalMimeType;
            $targetExtension = $file->getClientOriginalExtension();
        }
        
        // Upload to Linode CDN
        $cdnUrl = $this->uploadToLinode($processedFile, $uuid . '.' . $targetExtension, $targetMimeType);
        
        // Clean up temp file
        unlink($processedFile);
        
        return [
            'original_name' => $file->getClientOriginalName(),
            'cdn_url' => $cdnUrl,
            'mime_type' => $targetMimeType,
            'size' => $fileSize,
            'uuid' => $uuid
        ];
    }
    
    /**
     * Process video files (basic validation, upload as-is)
     */
    private function processVideo(UploadedFile $file, string $tempPath, string $uuid): array
    {
        $mimeType = $file->getMimeType();
        $extension = $file->getClientOriginalExtension();
        
        // For now, upload video files as-is since FFmpeg not available
        $tempFile = $tempPath . '.' . $extension;
        $file->move(dirname($tempFile), basename($tempFile));
        
        $cdnUrl = $this->uploadToLinode($tempFile, $uuid . '.' . $extension, $mimeType);
        
        unlink($tempFile);
        
        return [
            'original_name' => $file->getClientOriginalName(),
            'cdn_url' => $cdnUrl,
            'mime_type' => $mimeType,
            'size' => $file->getSize(),
            'uuid' => $uuid
        ];
    }
    
    /**
     * Process audio files (basic validation, upload as-is)
     */
    private function processAudio(UploadedFile $file, string $tempPath, string $uuid): array
    {
        $mimeType = $file->getMimeType();
        $extension = $file->getClientOriginalExtension();
        
        $tempFile = $tempPath . '.' . $extension;
        $file->move(dirname($tempFile), basename($tempFile));
        
        $cdnUrl = $this->uploadToLinode($tempFile, $uuid . '.' . $extension, $mimeType);
        
        unlink($tempFile);
        
        return [
            'original_name' => $file->getClientOriginalName(),
            'cdn_url' => $cdnUrl,
            'mime_type' => $mimeType,
            'size' => $file->getSize(),
            'uuid' => $uuid
        ];
    }
    
    /**
     * Upload file to Linode Object Storage
     */
    private function uploadToLinode(string $filePath, string $fileName, string $mimeType): string
    {
        $linodeStorage = new LinodeObjectStorage();
        
        // If Linode not configured, fall back to local storage
        if (!$linodeStorage->isConfigured()) {
            \Log::warning("Linode credentials not configured, using local storage");
            
            // Copy to local uploads directory as fallback
            $localPath = public_path('uploads/' . $fileName);
            copy($filePath, $localPath);
            
            return asset('uploads/' . $fileName);
        }
        
        try {
            $key = 'mms/' . $fileName;
            $cdnUrl = $linodeStorage->uploadFile($filePath, $key, $mimeType);
            
            \Log::info("File uploaded to Linode CDN", [
                'filename' => $fileName,
                'url' => $cdnUrl
            ]);
            
            return $cdnUrl;
            
        } catch (\Exception $e) {
            \Log::error("Linode upload failed, using local fallback", [
                'error' => $e->getMessage(),
                'filename' => $fileName
            ]);
            
            // Fallback to local storage
            $localPath = public_path('uploads/' . $fileName);
            copy($filePath, $localPath);
            
            return asset('uploads/' . $fileName);
        }
    }
    
    /**
     * Helper methods
     */
    private function isValidMmsFile(string $mimeType): bool
    {
        return $this->isImage($mimeType) || $this->isVideo($mimeType) || $this->isAudio($mimeType);
    }
    
    private function isImage(string $mimeType): bool
    {
        return in_array($mimeType, self::SUPPORTED_IMAGES) || 
               array_key_exists($mimeType, self::IMAGE_CONVERSIONS);
    }
    
    private function isVideo(string $mimeType): bool
    {
        return in_array($mimeType, self::SUPPORTED_VIDEOS);
    }
    
    private function isAudio(string $mimeType): bool
    {
        return in_array($mimeType, self::SUPPORTED_AUDIO);
    }
    
    private function validateFileSize(string $mimeType, int $size): void
    {
        if ($this->isImage($mimeType) && $size > self::MAX_IMAGE_SIZE) {
            throw new Exception("Image file too large. Max size: " . (self::MAX_IMAGE_SIZE / 1024 / 1024) . "MB");
        }
        
        if ($this->isVideo($mimeType) && $size > self::MAX_VIDEO_SIZE) {
            throw new Exception("Video file too large. Max size: " . (self::MAX_VIDEO_SIZE / 1024 / 1024) . "MB");
        }
        
        if ($this->isAudio($mimeType) && $size > self::MAX_AUDIO_SIZE) {
            throw new Exception("Audio file too large. Max size: " . (self::MAX_AUDIO_SIZE / 1024 / 1024) . "MB");
        }
    }
    
    private function getTargetMimeType(string $originalMimeType): string
    {
        return self::IMAGE_CONVERSIONS[$originalMimeType] ?? $originalMimeType;
    }
    
    private function getExtensionFromMimeType(string $mimeType): string
    {
        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'video/mp4' => 'mp4',
            'audio/mpeg' => 'mp3'
        ];
        
        return $extensions[$mimeType] ?? 'bin';
    }
    
    private function createImageResource(UploadedFile $file, string $mimeType)
    {
        $tempFile = $file->getPathname();
        
        try {
            switch ($mimeType) {
                case 'image/jpeg':
                case 'image/jpg':
                    if (function_exists('imagecreatefromjpeg')) {
                        return imagecreatefromjpeg($tempFile);
                    }
                    break;
                case 'image/png':
                    if (function_exists('imagecreatefrompng')) {
                        return imagecreatefrompng($tempFile);
                    }
                    break;
                case 'image/gif':
                    if (function_exists('imagecreatefromgif')) {
                        return imagecreatefromgif($tempFile);
                    }
                    break;
                case 'image/webp':
                    if (function_exists('imagecreatefromwebp')) {
                        return imagecreatefromwebp($tempFile);
                    }
                    break;
                case 'image/bmp':
                    if (function_exists('imagecreatefrombmp')) {
                        return imagecreatefrombmp($tempFile);
                    }
                    break;
            }
        } catch (\Exception $e) {
            \Log::warning("Image processing function failed: " . $e->getMessage());
        }
        
        return false;
    }
    
    private function optimizeImage($image, string $targetMimeType)
    {
        if (!$image || !function_exists('imagesx') || !function_exists('imagesy')) {
            return $image;
        }
        
        $width = imagesx($image);
        $height = imagesy($image);
        
        // Resize if image is too large (max 1920px width)
        $maxWidth = 1920;
        if ($width > $maxWidth && function_exists('imagecreatetruecolor') && function_exists('imagecopyresampled')) {
            $newHeight = ($height * $maxWidth) / $width;
            $resized = imagecreatetruecolor($maxWidth, $newHeight);
            
            // Preserve transparency for PNG/GIF
            if (($targetMimeType === 'image/png' || $targetMimeType === 'image/gif') && 
                function_exists('imagealphablending') && function_exists('imagesavealpha')) {
                imagealphablending($resized, false);
                imagesavealpha($resized, true);
            }
            
            imagecopyresampled($resized, $image, 0, 0, 0, 0, $maxWidth, $newHeight, $width, $height);
            return $resized;
        }
        
        return $image;
    }
    
    private function saveImageResource($image, string $path, string $mimeType): void
    {
        // Ensure directory exists
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        
        switch ($mimeType) {
            case 'image/jpeg':
                if (function_exists('imagejpeg')) {
                    imagejpeg($image, $path, 85); // 85% quality
                } else {
                    throw new Exception("JPEG processing not supported");
                }
                break;
            case 'image/png':
                if (function_exists('imagepng')) {
                    imagepng($image, $path, 6); // Compression level 6
                } else {
                    throw new Exception("PNG processing not supported");
                }
                break;
            case 'image/gif':
                if (function_exists('imagegif')) {
                    imagegif($image, $path);
                } else {
                    throw new Exception("GIF processing not supported");
                }
                break;
        }
    }
}