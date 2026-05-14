<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Contracts\RoleServiceInterface;
use App\Http\Resources\RoleResource;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Exceptions\BusinessException;

class RoleController extends Controller
{
    protected $roleService;

    public function __construct(RoleServiceInterface $roleService)
    {
        $this->roleService = $roleService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        try {
            $perPage = $request->get('per_page', 15);
            $items = $this->roleService->getPaginated($perPage);

            return RoleResource::collection($items);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve roles', [], 0, $e);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $data = $request->all();
            $item = $this->roleService->create($data);

            return (new RoleResource($item))
                ->response()
                ->setStatusCode(Response::HTTP_CREATED);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to create role', [], 0, $e);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        try {
            $item = $this->roleService->findById($id);

            if (!$item) {
                return response()->json(['message' => 'Role not found'], 404);
            }

            return new RoleResource($item);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve role', [], 0, $e);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        try {
            $data = $request->all();
            $item = $this->roleService->update($id, $data);

            if (!$item) {
                return response()->json(['message' => 'Role not found'], 404);
            }

            return new RoleResource($item);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to update role', [], 0, $e);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        try {
            $deleted = $this->roleService->delete($id);

            if (!$deleted) {
                return response()->json(['message' => 'Role not found'], 404);
            }

            return response()->json(['message' => 'Role deleted successfully'], 200);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to delete role', [], 0, $e);
        }
    }
}
