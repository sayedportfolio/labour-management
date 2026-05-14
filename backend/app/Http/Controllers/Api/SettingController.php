<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Contracts\SettingServiceInterface;
use App\Http\Resources\SettingResource;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Exceptions\BusinessException;

class SettingController extends Controller
{
    protected $settingService;

    public function __construct(SettingServiceInterface $settingService)
    {
        $this->settingService = $settingService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        try {
            $perPage = $request->get('per_page', 15);
            $items = $this->settingService->getPaginated($perPage);

            return SettingResource::collection($items);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve settings', [], 0, $e);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $data = $request->all();
            $item = $this->settingService->create($data);

            return (new SettingResource($item))
                ->response()
                ->setStatusCode(Response::HTTP_CREATED);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to create setting', [], 0, $e);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        try {
            $item = $this->settingService->findById($id);

            if (!$item) {
                return response()->json(['message' => 'Setting not found'], 404);
            }

            return new SettingResource($item);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve setting', [], 0, $e);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        try {
            $data = $request->all();
            $item = $this->settingService->update($id, $data);

            if (!$item) {
                return response()->json(['message' => 'Setting not found'], 404);
            }

            return new SettingResource($item);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to update setting', [], 0, $e);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        try {
            $deleted = $this->settingService->delete($id);

            if (!$deleted) {
                return response()->json(['message' => 'Setting not found'], 404);
            }

            return response()->json(['message' => 'Setting deleted successfully'], 200);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to delete setting', [], 0, $e);
        }
    }
}
