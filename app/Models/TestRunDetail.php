<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * TestRunDetail Model
 *
 * Represents the result of a single test within an E2E test run.
 *
 * @property int $id
 * @property int $test_run_id
 * @property string $test_name
 * @property string $status
 * @property float $duration_seconds
 * @property string|null $error_message
 * @property string|null $screenshot_path
 * @property string|null $log_path
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class TestRunDetail extends Model
{
    protected $fillable = [
        'test_run_id',
        'test_name',
        'status',
        'duration_seconds',
        'error_message',
        'screenshot_path',
        'log_path',
    ];

    protected $casts = [
        'duration_seconds' => 'float',
    ];

    /**
     * Get the parent test run.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function testRun()
    {
        return $this->belongsTo(TestRun::class);
    }
}
