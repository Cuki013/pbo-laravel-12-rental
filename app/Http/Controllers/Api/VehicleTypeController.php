<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\VehicleTypeResource;
use App\Models\VehicleType;

class VehicleTypeController extends Controller
{
    public function index()
    {
        $types = VehicleType::withCount('vehicles')->orderBy('nama_jenis')->get();

        return VehicleTypeResource::collection($types);
    }
}
