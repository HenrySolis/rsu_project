<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\UbigeoDepartment;
use App\Models\UbigeoProvince;
use Illuminate\Http\JsonResponse;

class UbigeoController extends Controller
{
    public function departments(): JsonResponse
    {
        return response()->json([
            'data' => UbigeoDepartment::orderBy('name')->get(['id', 'name', 'code']),
        ]);
    }

    public function provinces(UbigeoDepartment $department): JsonResponse
    {
        return response()->json([
            'data' => $department->provinces()->orderBy('name')->get(['id', 'name', 'code']),
        ]);
    }

    public function districts(UbigeoProvince $province): JsonResponse
    {
        return response()->json([
            'data' => $province->districts()->orderBy('name')->get(['id', 'name', 'code']),
        ]);
    }
}
