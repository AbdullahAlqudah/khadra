<?php

namespace App\Shared\Http\Controllers\Reference;

use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class CountryController
{
    public function index(): JsonResponse
    {
        $countries = DB::table('countries')
            ->where('is_active', true)
            ->select([
                'id',
                'iso2',
                'iso3',
                'name_ar',
                'name_en',
                'phone_code',
            ])
            ->orderBy('name_en')
            ->get();

        return ApiResponse::success(
            $countries,
            'Countries retrieved successfully.'
        );
    }
}