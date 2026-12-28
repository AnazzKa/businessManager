<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\BusinessSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BusinessSettingController extends BaseController
{
    public function show(Request $request): JsonResponse
    {
        $settings = BusinessSetting::where('user_id', $request->user()->id)->first();

        return $this->success($settings, 'Business settings retrieved');
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'business_name' => ['sometimes', 'string', 'max:255'],
            'owner_name' => ['sometimes', 'string', 'max:255'],
            'mobile' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'logo_path' => ['nullable', 'string'],
            'gst_number' => ['nullable', 'string', 'max:50'],
            'currency' => ['sometimes', 'string', 'max:10'],
            'timezone' => ['sometimes', 'string', 'max:50'],
        ]);

        $settings = BusinessSetting::updateOrCreate(
            ['user_id' => $request->user()->id],
            $validated
        );

        return $this->success($settings, 'Business settings updated');
    }
}
