<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\Sync\PushSyncRequest;
use App\Http\Requests\Api\V1\Sync\RegisterDeviceRequest;
use App\Services\Sync\SyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SyncController extends BaseController
{
    public function __construct(private SyncService $syncService)
    {
    }

    public function registerDevice(RegisterDeviceRequest $request): JsonResponse
    {
        $data = array_merge($request->validated(), ['user_id' => $request->user()->id]);
        $device = $this->syncService->registerDevice($data);

        return $this->success([
            'device_uuid' => $device->device_uuid,
            'device_name' => $device->device_name,
            'platform' => $device->platform,
            'is_active' => $device->is_active,
            'last_sync_at' => $device->last_sync_at?->toIso8601String(),
        ], 'Device registered successfully');
    }

    public function push(PushSyncRequest $request): JsonResponse
    {
        $result = $this->syncService->push(
            $request->input('device_uuid'),
            $request->input('changes')
        );

        $message = sprintf(
            'Sync push completed: %d accepted, %d rejected, %d conflicts',
            count($result['accepted']),
            count($result['rejected']),
            count($result['conflicts'])
        );

        return $this->success($result, $message);
    }

    public function pull(Request $request): JsonResponse
    {
        $request->validate([
            'device_uuid' => 'required|string',
            'cursor' => 'nullable|string',
        ]);

        $result = $this->syncService->pull(
            $request->input('device_uuid'),
            $request->input('cursor')
        );

        return $this->success($result, 'Sync pull completed');
    }

    public function bootstrap(Request $request): JsonResponse
    {
        $result = $this->syncService->bootstrap();

        return $this->success($result, 'Bootstrap data retrieved');
    }

    public function status(Request $request): JsonResponse
    {
        $request->validate([
            'device_uuid' => 'required|string',
        ]);

        $result = $this->syncService->getStatus($request->input('device_uuid'));

        return $this->success($result, 'Sync status retrieved');
    }
}
