<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\UserDevice;
use Illuminate\Http\Request;

class DeviceController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'fcm_token' => 'required|string|max:512',
            'platform' => 'required|in:android,ios',
        ]);

        $device = UserDevice::query()->updateOrCreate(
            ['fcm_token' => $validated['fcm_token']],
            [
                'user_id' => $request->user()->id,
                'platform' => $validated['platform'],
                'last_seen_at' => now(),
            ],
        );

        return ApiResponse::success([
            'id' => $device->id,
            'platform' => $device->platform,
        ], [], $device->wasRecentlyCreated ? 201 : 200);
    }

    public function destroy(Request $request)
    {
        $validated = $request->validate([
            'fcm_token' => 'required|string|max:512',
        ]);

        $request->user()->devices()
            ->where('fcm_token', $validated['fcm_token'])
            ->delete();

        return ApiResponse::success(['message' => 'Device unregistered.']);
    }
}
