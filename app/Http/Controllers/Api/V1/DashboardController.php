<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Incident;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function kpis()
    {
        $now = Carbon::now();

        $opened = Incident::where('status', 'open')->count();
        $resolved = Incident::where('status', 'resolved')->count();

        $violations = Incident::where('status', '!=', 'resolved')
            ->where(function ($query) use ($now) {
                $query->where('mtta_deadline', '<', $now->toDateTimeString())
                    ->orWhere('mttr_deadline', '<', $now->toDateTimeString());
            })
            ->count();

        return response()->json([
            'kpis' => [
                'open_incidents' => $opened,
                'resolved_incidents' => $resolved,
                'sla_violations' => $violations,
            ],
        ], 200);
    }
}
