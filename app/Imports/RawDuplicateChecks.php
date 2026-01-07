<?php

namespace App\Imports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithChunkReading;

/**
 * Import class for duplicate checking that reads raw CSV data
 * WITHOUT header processing - we handle headers via CSV mapping instead
 *
 * This avoids WithHeadingRow issues with:
 * - Duplicate column names
 * - Empty headers
 * - Special characters in headers
 */
class RawDuplicateChecks implements ToCollection, WithChunkReading
{
    public function __construct()
    {
        // No special initialization needed
    }

    /**
     * Process the collection - we don't do anything here
     * The actual processing happens in the controller using CSV mapping
     *
     * @param Collection $rows
     */
    public function collection(Collection $rows)
    {
        // Empty implementation - processing done in controller
    }

    public function chunkSize(): int
    {
        return 2000;
    }
}
