<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class CloudConvertService
{
    protected $apiKey;
    protected $baseUrl = 'https://api.cloudconvert.com/v2';
    protected $sandbox = false;

    /**
     * Supported input formats for contact import
     */
    const SUPPORTED_FORMATS = [
        // Spreadsheets
        'xlsx', 'xls', 'xlsm', 'xlsb', 'ods', 'numbers',
        // Databases
        'db', 'dbf', 'mdb', 'accdb',
        // Text/Data
        'csv', 'tsv', 'txt', 'json', 'xml',
        // Documents (extract tables)
        'pdf', 'doc', 'docx', 'odt', 'rtf',
        // Other
        'html', 'htm', 'vcf', 'ldif'
    ];

    public function __construct(?string $apiKey = null, bool $sandbox = false)
    {
        $this->apiKey = $apiKey ?? config('services.cloudconvert.api_key', env('CLOUDCONVERT_API_KEY'));
        $this->sandbox = $sandbox || config('services.cloudconvert.sandbox', false);

        if ($this->sandbox) {
            $this->baseUrl = 'https://api.sandbox.cloudconvert.com/v2';
        }
    }

    /**
     * Convert file to CSV format
     *
     * @param string $inputFilePath Local file path or URL
     * @param string $inputFormat Original file format (xlsx, pdf, json, etc.)
     * @param array $options Conversion options
     * @return array Result with CSV file path or error
     */
    public function convertToCsv(string $inputFilePath, string $inputFormat, array $options = []): array
    {
        try {
            if (!$this->apiKey) {
                return [
                    'success' => false,
                    'error' => 'CloudConvert API key not configured'
                ];
            }

            // Validate format is supported
            if (!$this->isFormatSupported($inputFormat)) {
                return [
                    'success' => false,
                    'error' => "Format '{$inputFormat}' is not supported for conversion"
                ];
            }

            Log::info('CloudConvert: Starting conversion', [
                'input_format' => $inputFormat,
                'input_file' => basename($inputFilePath),
                'options' => $options
            ]);

            // Step 1: Create job
            $jobResponse = $this->createJob($inputFormat);
            if (!$jobResponse['success']) {
                return $jobResponse;
            }

            $jobId = $jobResponse['job_id'];
            $uploadTaskId = $jobResponse['upload_task_id'];
            $uploadUrl = $jobResponse['upload_url'];
            $uploadParameters = $jobResponse['upload_parameters'];

            // Step 2: Upload file
            $uploadResponse = $this->uploadFile($uploadUrl, $uploadParameters, $inputFilePath);
            if (!$uploadResponse['success']) {
                return $uploadResponse;
            }

            // Step 3: Wait for conversion to complete
            $waitResponse = $this->waitForJob($jobId);
            if (!$waitResponse['success']) {
                return $waitResponse;
            }

            // Step 4: Download converted CSV
            $downloadResponse = $this->downloadResult($jobId);
            if (!$downloadResponse['success']) {
                return $downloadResponse;
            }

            Log::info('CloudConvert: Conversion completed successfully', [
                'job_id' => $jobId,
                'output_file' => $downloadResponse['file_path']
            ]);

            return [
                'success' => true,
                'file_path' => $downloadResponse['file_path'],
                'job_id' => $jobId,
                'original_format' => $inputFormat,
                'converted_format' => 'csv'
            ];

        } catch (\Exception $e) {
            Log::error('CloudConvert: Conversion failed', [
                'error' => $e->getMessage(),
                'input_format' => $inputFormat,
                'file' => basename($inputFilePath)
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Create a conversion job
     */
    protected function createJob(string $inputFormat): array
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type' => 'application/json'
            ])->post($this->baseUrl . '/jobs', [
                'tasks' => [
                    'import-file' => [
                        'operation' => 'import/upload'
                    ],
                    'convert-file' => [
                        'operation' => 'convert',
                        'input' => 'import-file',
                        'input_format' => $inputFormat,
                        'output_format' => 'csv',
                        'engine' => 'office', // Use office engine for best compatibility
                        'filename' => 'converted.csv'
                    ],
                    'export-file' => [
                        'operation' => 'export/url',
                        'input' => 'convert-file'
                    ]
                ],
                'tag' => 'nexus-sms-import'
            ]);

            if (!$response->successful()) {
                throw new \Exception('CloudConvert API error: ' . $response->body());
            }

            $data = $response->json();
            $uploadTask = collect($data['data']['tasks'])->firstWhere('name', 'import-file');

            return [
                'success' => true,
                'job_id' => $data['data']['id'],
                'upload_task_id' => $uploadTask['id'],
                'upload_url' => $uploadTask['result']['form']['url'] ?? null,
                'upload_parameters' => $uploadTask['result']['form']['parameters'] ?? []
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => 'Failed to create CloudConvert job: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Upload file to CloudConvert
     */
    protected function uploadFile(string $uploadUrl, array $uploadParameters, string $filePath): array
    {
        try {
            // Build multipart form data with CloudConvert parameters
            $multipart = [];

            // Add form parameters from CloudConvert
            foreach ($uploadParameters as $key => $value) {
                $multipart[] = [
                    'name' => $key,
                    'contents' => $value
                ];
            }

            // Add file
            $multipart[] = [
                'name' => 'file',
                'contents' => fopen($filePath, 'r'),
                'filename' => basename($filePath)
            ];

            $response = Http::asMultipart()->post($uploadUrl, $multipart);

            if (!$response->successful()) {
                throw new \Exception('Upload failed: ' . $response->body());
            }

            return ['success' => true];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => 'Failed to upload file: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Wait for job to complete (with timeout)
     */
    protected function waitForJob(string $jobId, int $timeoutSeconds = 300): array
    {
        $startTime = time();
        $maxWaitTime = $timeoutSeconds;

        while ((time() - $startTime) < $maxWaitTime) {
            try {
                $response = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $this->apiKey
                ])->get($this->baseUrl . '/jobs/' . $jobId);

                if (!$response->successful()) {
                    throw new \Exception('Failed to check job status: ' . $response->body());
                }

                $data = $response->json();
                $status = $data['data']['status'];

                Log::debug('CloudConvert: Job status', [
                    'job_id' => $jobId,
                    'status' => $status
                ]);

                if ($status === 'finished') {
                    return ['success' => true, 'data' => $data['data']];
                }

                if ($status === 'error') {
                    $errorMessage = $data['data']['tasks'][0]['message'] ?? 'Unknown error';
                    return [
                        'success' => false,
                        'error' => 'Conversion failed: ' . $errorMessage
                    ];
                }

                // Wait 2 seconds before checking again
                sleep(2);

            } catch (\Exception $e) {
                return [
                    'success' => false,
                    'error' => 'Failed to wait for job: ' . $e->getMessage()
                ];
            }
        }

        return [
            'success' => false,
            'error' => 'Job timeout: conversion took longer than ' . $maxWaitTime . ' seconds'
        ];
    }

    /**
     * Download converted file
     */
    protected function downloadResult(string $jobId): array
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey
            ])->get($this->baseUrl . '/jobs/' . $jobId);

            if (!$response->successful()) {
                throw new \Exception('Failed to get job result: ' . $response->body());
            }

            $data = $response->json();
            $exportTask = collect($data['data']['tasks'])->firstWhere('name', 'export-file');

            if (!$exportTask || !isset($exportTask['result']['files'][0]['url'])) {
                throw new \Exception('Export URL not found in job result');
            }

            $downloadUrl = $exportTask['result']['files'][0]['url'];
            $filename = $exportTask['result']['files'][0]['filename'] ?? 'converted_' . time() . '.csv';

            // Download file content
            $fileContent = Http::get($downloadUrl)->body();

            // Save to storage
            $storagePath = 'imports/cloudconvert/' . $filename;
            Storage::put($storagePath, $fileContent);

            return [
                'success' => true,
                'file_path' => Storage::path($storagePath),
                'storage_path' => $storagePath,
                'filename' => $filename
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => 'Failed to download result: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Check if format is supported
     */
    public function isFormatSupported(string $format): bool
    {
        return in_array(strtolower($format), self::SUPPORTED_FORMATS);
    }

    /**
     * Get list of supported formats
     */
    public function getSupportedFormats(): array
    {
        return self::SUPPORTED_FORMATS;
    }

    /**
     * Detect file format from path
     */
    public function detectFormat(string $filePath): ?string
    {
        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        return $this->isFormatSupported($extension) ? $extension : null;
    }
}
