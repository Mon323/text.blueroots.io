<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;

class SmartImportService
{
    protected CloudConvertService $cloudConvert;
    protected string $pandasServiceUrl;

    /**
     * File formats that can be directly processed (no conversion needed)
     */
    const DIRECT_FORMATS = ['csv', 'txt', 'tsv'];

    public function __construct(
        ?CloudConvertService $cloudConvert = null,
        ?string $pandasServiceUrl = null
    ) {
        $this->cloudConvert = $cloudConvert ?? new CloudConvertService();
        $this->pandasServiceUrl = $pandasServiceUrl ?? config('services.pandas.url', env('PANDAS_SERVICE_URL', 'http://pandas-microservice:8001'));
    }

    /**
     * Smart import pipeline: upload → convert (if needed) → analyze → normalize
     *
     * @param UploadedFile $file Uploaded file from user
     * @param array $options Import options
     * @return array Result with normalized contacts or error
     */
    public function import(UploadedFile $file, array $options = []): array
    {
        try {
            Log::info('SmartImport: Starting import pipeline', [
                'filename' => $file->getClientOriginalName(),
                'size' => $file->getSize(),
                'mime_type' => $file->getMimeType()
            ]);

            // Step 1: Detect file format
            $format = $this->detectFormat($file);
            if (!$format) {
                return [
                    'success' => false,
                    'error' => 'Unable to detect file format'
                ];
            }

            Log::info('SmartImport: Format detected', ['format' => $format]);

            // Step 2: Convert to CSV if needed
            $csvPath = null;
            if (in_array($format, self::DIRECT_FORMATS)) {
                // Already CSV-compatible, use directly
                $csvPath = $file->getRealPath();
                Log::info('SmartImport: File is CSV-compatible, skipping conversion');
            } else {
                // Convert using CloudConvert
                Log::info('SmartImport: Converting file to CSV', ['format' => $format]);

                $conversionResult = $this->cloudConvert->convertToCsv(
                    $file->getRealPath(),
                    $format
                );

                if (!$conversionResult['success']) {
                    return [
                        'success' => false,
                        'error' => 'File conversion failed: ' . $conversionResult['error'],
                        'stage' => 'conversion'
                    ];
                }

                $csvPath = $conversionResult['file_path'];
                Log::info('SmartImport: Conversion completed', ['csv_path' => $csvPath]);
            }

            // Step 3: Analyze CSV with Pandas microservice
            Log::info('SmartImport: Analyzing CSV with Pandas microservice');

            $analysisResult = $this->analyzeCsv($csvPath);
            if (!$analysisResult['success']) {
                return [
                    'success' => false,
                    'error' => 'CSV analysis failed: ' . $analysisResult['error'],
                    'stage' => 'analysis'
                ];
            }

            Log::info('SmartImport: Analysis completed', [
                'total_rows' => $analysisResult['data']['total_rows'],
                'total_columns' => $analysisResult['data']['total_columns'],
                'phone_column' => $analysisResult['data']['phone_column']
            ]);

            // Step 4: Auto-select columns or use user overrides
            $columnMapping = $this->prepareColumnMapping(
                $analysisResult['data'],
                $options
            );

            if (!$columnMapping['phone_column']) {
                return [
                    'success' => false,
                    'error' => 'Phone number column not found or not specified',
                    'stage' => 'column_mapping',
                    'analysis' => $analysisResult['data'],
                    'message' => 'Please specify the phone number column manually'
                ];
            }

            // Step 5: Normalize data
            Log::info('SmartImport: Normalizing contacts', [
                'phone_column' => $columnMapping['phone_column'],
                'name_columns' => $columnMapping['name_columns']
            ]);

            $normalizeResult = $this->normalizeCsv($csvPath, $columnMapping);
            if (!$normalizeResult['success']) {
                return [
                    'success' => false,
                    'error' => 'Data normalization failed: ' . $normalizeResult['error'],
                    'stage' => 'normalization'
                ];
            }

            Log::info('SmartImport: Import completed successfully', [
                'contacts_normalized' => $normalizeResult['data']['contacts_normalized'],
                'skipped_rows' => $normalizeResult['data']['skipped_rows']
            ]);

            return [
                'success' => true,
                'stage' => 'completed',
                'data' => [
                    'total_processed' => $normalizeResult['data']['total_processed'],
                    'contacts_normalized' => $normalizeResult['data']['contacts_normalized'],
                    'skipped_rows' => $normalizeResult['data']['skipped_rows'],
                    'contacts' => $normalizeResult['data']['contacts']
                ],
                'analysis' => $analysisResult['data'],
                'column_mapping' => $columnMapping,
                'original_format' => $format
            ];

        } catch (\Exception $e) {
            Log::error('SmartImport: Pipeline failed', [
                'error' => $e->getMessage(),
                'file' => $file->getClientOriginalName()
            ]);

            return [
                'success' => false,
                'error' => 'Import pipeline failed: ' . $e->getMessage(),
                'stage' => 'unknown'
            ];
        }
    }

    /**
     * Analyze CSV only (no normalization)
     */
    public function analyzeOnly(UploadedFile $file): array
    {
        try {
            $format = $this->detectFormat($file);
            if (!$format) {
                return [
                    'success' => false,
                    'error' => 'Unable to detect file format'
                ];
            }

            // Convert if needed
            $csvPath = null;
            if (in_array($format, self::DIRECT_FORMATS)) {
                $csvPath = $file->getRealPath();
            } else {
                $conversionResult = $this->cloudConvert->convertToCsv(
                    $file->getRealPath(),
                    $format
                );

                if (!$conversionResult['success']) {
                    return $conversionResult;
                }

                $csvPath = $conversionResult['file_path'];
            }

            // Analyze
            return $this->analyzeCsv($csvPath);

        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Analyze CSV using Pandas microservice
     */
    protected function analyzeCsv(string $csvPath): array
    {
        try {
            $response = Http::timeout(60)
                ->attach('file', file_get_contents($csvPath), basename($csvPath))
                ->post($this->pandasServiceUrl . '/analyze');

            if (!$response->successful()) {
                throw new \Exception('Pandas service error: ' . $response->body());
            }

            $data = $response->json();

            return [
                'success' => true,
                'data' => $data
            ];

        } catch (\Exception $e) {
            Log::error('SmartImport: Pandas analysis failed', [
                'error' => $e->getMessage(),
                'csv_path' => $csvPath
            ]);

            return [
                'success' => false,
                'error' => 'Analysis failed: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Normalize CSV using Pandas microservice
     */
    protected function normalizeCsv(string $csvPath, array $columnMapping): array
    {
        try {
            $response = Http::timeout(120)
                ->attach('file', file_get_contents($csvPath), basename($csvPath))
                ->post($this->pandasServiceUrl . '/normalize', [
                    'phone_column' => $columnMapping['phone_column'],
                    'first_name_column' => $columnMapping['first_name_column'] ?? null,
                    'last_name_column' => $columnMapping['last_name_column'] ?? null,
                    'full_name_column' => $columnMapping['full_name_column'] ?? null,
                    'email_column' => $columnMapping['email_column'] ?? null,
                ]);

            if (!$response->successful()) {
                throw new \Exception('Pandas service error: ' . $response->body());
            }

            $data = $response->json();

            return [
                'success' => true,
                'data' => $data
            ];

        } catch (\Exception $e) {
            Log::error('SmartImport: Pandas normalization failed', [
                'error' => $e->getMessage(),
                'csv_path' => $csvPath
            ]);

            return [
                'success' => false,
                'error' => 'Normalization failed: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Prepare column mapping from analysis and user options
     */
    protected function prepareColumnMapping(array $analysisData, array $options): array
    {
        // Start with auto-detected mappings
        $mapping = [
            'phone_column' => $options['phone_column'] ?? $analysisData['phone_column'] ?? null,
            'email_column' => $options['email_column'] ?? $analysisData['email_column'] ?? null,
            'first_name_column' => null,
            'last_name_column' => null,
            'full_name_column' => null,
            'name_columns' => []
        ];

        // Map name columns from auto-detection
        foreach ($analysisData['column_mappings'] as $columnMapping) {
            if ($columnMapping['mapped_to'] === 'first_name') {
                $mapping['first_name_column'] = $columnMapping['detected_column'];
                $mapping['name_columns'][] = $columnMapping['detected_column'];
            } elseif ($columnMapping['mapped_to'] === 'last_name') {
                $mapping['last_name_column'] = $columnMapping['detected_column'];
                $mapping['name_columns'][] = $columnMapping['detected_column'];
            } elseif ($columnMapping['mapped_to'] === 'full_name') {
                $mapping['full_name_column'] = $columnMapping['detected_column'];
                $mapping['name_columns'][] = $columnMapping['detected_column'];
            }
        }

        // Override with user-specified columns
        if (isset($options['first_name_column'])) {
            $mapping['first_name_column'] = $options['first_name_column'];
        }
        if (isset($options['last_name_column'])) {
            $mapping['last_name_column'] = $options['last_name_column'];
        }
        if (isset($options['full_name_column'])) {
            $mapping['full_name_column'] = $options['full_name_column'];
        }

        return $mapping;
    }

    /**
     * Detect file format from uploaded file
     */
    protected function detectFormat(UploadedFile $file): ?string
    {
        $extension = strtolower($file->getClientOriginalExtension());

        // Check if supported
        if ($this->cloudConvert->isFormatSupported($extension)) {
            return $extension;
        }

        // Try to detect from MIME type
        $mimeType = $file->getMimeType();
        $mimeMap = [
            'text/csv' => 'csv',
            'text/plain' => 'txt',
            'text/tab-separated-values' => 'tsv',
            'application/vnd.ms-excel' => 'xls',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
            'application/pdf' => 'pdf',
            'application/json' => 'json',
            'application/xml' => 'xml',
            'text/xml' => 'xml'
        ];

        return $mimeMap[$mimeType] ?? null;
    }

    /**
     * Check if Pandas microservice is available
     */
    public function isPandasServiceHealthy(): bool
    {
        try {
            $response = Http::timeout(5)->get($this->pandasServiceUrl . '/health');
            return $response->successful();
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Get supported formats
     */
    public function getSupportedFormats(): array
    {
        return $this->cloudConvert->getSupportedFormats();
    }
}
