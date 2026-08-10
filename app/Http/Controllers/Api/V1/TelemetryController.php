<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use Illuminate\Http\Request;

class TelemetryController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'hostname' => ['required', 'string', 'max:255'],
            'ip_address' => ['required', 'string', 'max:45'],
            'mac_address' => ['required', 'string', 'max:17'],
            'status' => ['required', 'string', 'max:50'],
        ]);

        $asset = Asset::updateOrCreate(
            [
                'hostname' => $data['hostname'],
            ],
            [
                'ip_address' => $data['ip_address'],
                'mac_address' => $data['mac_address'],
                'api_token' => $request->input('api_token', ''),
                'status' => $data['status'],
            ]
        );

        return response()->json([
            'message' => 'Telemetria recebida com sucesso.',
            'asset' => $asset,
        ], 201);
    }
}
