<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * TestRun Model
 *
 * Represents a complete E2E test run with its aggregate results.
 *
 * @property int $id
 * @property string $run_id
 * @property string $trigger_type
 * @property \Carbon\Carbon $started_at
 * @property \Carbon\Carbon|null $completed_at
 * @property int|null $duration_seconds
 * @property string $status
 * @property int $tests_passed
 * @property int $tests_failed
 * @property string|null $artifacts_path
 * @property bool $email_sent
 * @property string|null $commit_hash
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class TestRun extends Model
{
    protected $fillable = [
        'run_id',
        'trigger_type',
        'started_at',
        'completed_at',
        'duration_seconds',
        'status',
        'tests_passed',
        'tests_failed',
        'artifacts_path',
        'email_sent',
        'commit_hash',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'email_sent' => 'boolean',
        'duration_seconds' => 'integer',
        'tests_passed' => 'integer',
        'tests_failed' => 'integer',
    ];

    /**
     * Get all test run details for this run.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function details()
    {
        return $this->hasMany(TestRunDetail::class);
    }

    /**
     * Get only failed/error test details.
     *
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getFailedTests()
    {
        return $this->details()->whereIn('status', ['failed', 'error'])->get();
    }
}
