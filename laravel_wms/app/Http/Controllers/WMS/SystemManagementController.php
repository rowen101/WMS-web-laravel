<?php

namespace App\Http\Controllers\WMS;

use App\Http\Controllers\Controller;
use App\Models\ApplicationSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;

class SystemManagementController extends Controller
{
    /**
     * Display the system settings form
     */
    public function index()
    {
        $settings = ApplicationSetting::first() ?? new ApplicationSetting([
            'appname' => '',
            'warehouse' => '',
            'address' => '',
            'phone' => '',
            'website' => '',
        ]);

        return Inertia::render('WMS/system-admin/appSetting/index', [
            'settings' => [
                'id' => $settings->id ?? null,
                'appname' => $settings->appname,
                'warehouse' => $settings->warehouse,
                'address' => $settings->address,
                'phone' => $settings->phone,
                'website' => $settings->website,
            ],
        ]);
    }

    /**
     * Store or update application settings
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'appname' => 'nullable|string|max:255',
            'warehouse' => 'nullable|string|max:255',
            'address' => 'nullable|string',
            'phone' => 'nullable|string|max:20',
            'website' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            // Get existing settings or create new one
            $settings = ApplicationSetting::first();

            if ($settings) {
                // Update existing record
                $settings->update([
                    'appname' => $request->appname,
                    'warehouse' => $request->warehouse,
                    'address' => $request->address,
                    'phone' => $request->phone,
                    'website' => $request->website,
                ]);

                $message = 'Application settings updated successfully.';
            } else {
                // Create new record (ensures only one row)
                ApplicationSetting::create([
                    'appname' => $request->appname,
                    'warehouse' => $request->warehouse,
                    'address' => $request->address,
                    'phone' => $request->phone,
                    'website' => $request->website,
                ]);

                $message = 'Application settings created successfully.';
            }

            return redirect()
                ->route('wms.system-management.index')
                ->with('success', $message);

        } catch (\Exception $e) {
            return redirect()
                ->back()
                ->with('error', 'Failed to save application settings: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Get application settings (JSON response for API calls)
     */
    public function getSettings()
    {
        $settings = ApplicationSetting::first();

        if (!$settings) {
            return response()->json([
                'message' => 'No settings found'
            ], 404);
        }

        return response()->json([
            'data' => [
                'id' => $settings->id,
                'appname' => $settings->appname,
                'warehouse' => $settings->warehouse,
                'address' => $settings->address,
                'phone' => $settings->phone,
                'website' => $settings->website,
            ]
        ]);
    }
}
