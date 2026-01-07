<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WorkFlow extends Model
{
    use HasFactory;

    public function details()
    {
        return $this->hasMany(WorkFlowDetail::class, 'work_flow_id', 'id');
    }
}
