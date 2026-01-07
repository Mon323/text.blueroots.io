<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class LinodeObjectStorage
{
    private $accessKey;
    private $secretKey;
    private $region;
    private $bucket;
    private $endpoint;
    
    public function __construct()
    {
        $this->accessKey = env('LINODE_OBJECT_STORAGE_KEY');
        $this->secretKey = env('LINODE_OBJECT_STORAGE_SECRET');
        $this->region = env('LINODE_OBJECT_STORAGE_REGION', 'us-east-1');
        $this->bucket = env('LINODE_OBJECT_STORAGE_BUCKET', 'nexus-mms-files');
        $this->endpoint = env('LINODE_OBJECT_STORAGE_ENDPOINT');
        
        if (!$this->endpoint) {
            $this->endpoint = "{$this->region}.linodeobjects.com";
        }
    }
    
    /**
     * Upload file to Linode Object Storage
     */
    public function uploadFile(string $filePath, string $key, string $contentType = 'application/octet-stream'): string
    {
        if (!file_exists($filePath)) {
            throw new Exception("File not found: {$filePath}");
        }
        
        if (!$this->accessKey || !$this->secretKey) {
            throw new Exception("Linode Object Storage credentials not configured");
        }
        
        $url = "https://{$this->bucket}.{$this->endpoint}/{$key}";
        
        // Read file content
        $fileContent = file_get_contents($filePath);
        $contentLength = strlen($fileContent);
        
        // Create authentication headers
        $headers = $this->createHeaders($key, $contentType, $contentLength);
        
        try {
            $response = Http::withHeaders($headers)
                ->withBody($fileContent, $contentType)
                ->put($url);
            
            if (!$response->successful()) {
                throw new Exception("Upload failed: " . $response->body());
            }
            
            
            return $url;
            
        } catch (Exception $e) {
            Log::error("Linode Object Storage upload failed", [
                'error' => $e->getMessage(),
                'key' => $key
            ]);
            throw $e;
        }
    }
    
    /**
     * Delete file from Linode Object Storage
     */
    public function deleteFile(string $key): bool
    {
        if (!$this->accessKey || !$this->secretKey) {
            return false;
        }
        
        $url = "https://{$this->bucket}.{$this->endpoint}/{$key}";
        
        $headers = $this->createHeaders($key, '', 0, 'DELETE');
        
        try {
            $response = Http::withHeaders($headers)->delete($url);
            
            
            return $response->successful();
            
        } catch (Exception $e) {
            Log::error("Linode Object Storage delete failed", [
                'error' => $e->getMessage(),
                'key' => $key
            ]);
            return false;
        }
    }
    
    /**
     * Check if credentials are configured
     */
    public function isConfigured(): bool
    {
        return !empty($this->accessKey) && !empty($this->secretKey);
    }
    
    /**
     * Create AWS S3-compatible authentication headers
     */
    private function createHeaders(string $key, string $contentType, int $contentLength, string $method = 'PUT'): array
    {
        $timestamp = gmdate('Ymd\THis\Z');
        $date = gmdate('Ymd');
        
        // Create canonical request
        $canonicalUri = '/' . ltrim($key, '/');
        $canonicalQueryString = '';
        $canonicalHeaders = "host:{$this->bucket}.{$this->endpoint}\n";
        $canonicalHeaders .= "x-amz-acl:public-read\n";
        $canonicalHeaders .= "x-amz-content-sha256:UNSIGNED-PAYLOAD\n";
        $canonicalHeaders .= "x-amz-date:{$timestamp}\n";
        
        $signedHeaders = 'host;x-amz-acl;x-amz-content-sha256;x-amz-date';
        
        $canonicalRequest = implode("\n", [
            $method,
            $canonicalUri,
            $canonicalQueryString,
            $canonicalHeaders,
            $signedHeaders,
            'UNSIGNED-PAYLOAD'
        ]);
        
        // Create string to sign
        $algorithm = 'AWS4-HMAC-SHA256';
        $credentialScope = "{$date}/{$this->region}/s3/aws4_request";
        $stringToSign = implode("\n", [
            $algorithm,
            $timestamp,
            $credentialScope,
            hash('sha256', $canonicalRequest)
        ]);
        
        // Calculate signature
        $signature = $this->calculateSignature($stringToSign, $date);
        
        // Create authorization header
        $authorization = "{$algorithm} Credential={$this->accessKey}/{$credentialScope}, SignedHeaders={$signedHeaders}, Signature={$signature}";
        
        return [
            'Authorization' => $authorization,
            'Content-Type' => $contentType,
            'Content-Length' => (string) $contentLength,
            'X-Amz-Content-Sha256' => 'UNSIGNED-PAYLOAD',
            'X-Amz-Date' => $timestamp,
            'X-Amz-Acl' => 'public-read',
        ];
    }
    
    /**
     * Calculate AWS4 signature
     */
    private function calculateSignature(string $stringToSign, string $date): string
    {
        $kDate = hash_hmac('sha256', $date, 'AWS4' . $this->secretKey, true);
        $kRegion = hash_hmac('sha256', $this->region, $kDate, true);
        $kService = hash_hmac('sha256', 's3', $kRegion, true);
        $kSigning = hash_hmac('sha256', 'aws4_request', $kService, true);
        
        return hash_hmac('sha256', $stringToSign, $kSigning);
    }
}