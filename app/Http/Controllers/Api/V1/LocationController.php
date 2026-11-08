<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Services\LocationService;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    public function index(Request $request, LocationService $locations)
    {
        $province = $request->query('province');
        $district = $request->query('district');
        $municipality = $request->query('municipality');

        if ($municipality && $district) {
            return ApiResponse::success([
                'wards' => $locations->wards($district, $municipality),
            ]);
        }

        if ($district) {
            return ApiResponse::success([
                'municipalities' => $locations->municipalities($district),
            ]);
        }

        if ($province) {
            return ApiResponse::success([
                'districts' => $locations->districts($province),
            ]);
        }

        return ApiResponse::success([
            'provinces' => $locations->provinces(),
        ]);
    }
}
