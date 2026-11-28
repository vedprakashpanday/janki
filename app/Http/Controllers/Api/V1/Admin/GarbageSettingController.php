<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\GarbageCleanerSetting;

class GarbageSettingController extends Controller
{
    public function index()
    {
        $settings = GarbageCleanerSetting::all();
        return response()->json(['status' => 'success', 'data' => $settings]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'settings' => 'required|array',
            'settings.*.table_name' => 'required|string',
            'settings.*.model_class' => 'required|string',
            'settings.*.retention_period' => 'required|in:daily,weekly,half_monthly,monthly,half_yearly,yearly,never',
        ]);

        foreach ($request->settings as $setting) {
            GarbageCleanerSetting::updateOrCreate(
                ['table_name' => $setting['table_name']],
                [
                    'model_class' => $setting['model_class'],
                    'retention_period' => $setting['retention_period']
                ]
            );
        }

        return response()->json(['status' => 'success', 'message' => 'Garbage collection settings updated successfully!']);
    }
}