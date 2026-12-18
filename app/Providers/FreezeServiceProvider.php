<?php

namespace App\Providers;

use App\Models\Assessment;
use App\Models\AssessmentResult;
use App\Models\Attendance;
use App\Models\AttendanceRecord;
use App\Models\ReportComment;
use App\Support\Freeze\Freeze;
use Illuminate\Support\ServiceProvider;

class FreezeServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        foreach ([Assessment::class, AssessmentResult::class, ReportComment::class, Attendance::class, AttendanceRecord::class] as $class) {
            $class::creating(function ($model) { Freeze::guard($model, 'created'); });
            $class::updating(function ($model) { Freeze::guard($model, 'updated'); });
            $class::deleting(function ($model) { Freeze::guard($model, 'deleted'); });
        }
    }
}