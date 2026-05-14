<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Contracts\UserServiceInterface;
use App\Http\Resources\UserResource;
use App\Http\Requests\CreateUserRequest;
use App\Http\Requests\UpdateUserRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Exceptions\BusinessException;

class UserController extends Controller
{
    protected $userService;

    public function __construct(UserServiceInterface $userService)
    {
        $this->userService = $userService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        try {
            $perPage = $request->get('per_page', 15);
            $items = $this->userService->getPaginated($perPage);

            return UserResource::collection($items);
        } catch (\Illuminate\Database\QueryException $e) {
            throw new BusinessException('Database error occurred while retrieving users', [], 'DATA_INTEGRITY_ERROR', null, $e);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve users', [], 'OPERATION_FAILED', null, $e);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(CreateUserRequest $request)
    {
        try {
            $data = $request->validated();
            // Hash password if provided
            if (isset($data['password'])) {
                $data['password'] = bcrypt($data['password']);
            }

            $item = $this->userService->create($data);

            return response()->json([
                'success' => true,
                'data' => $item
            ], Response::HTTP_CREATED);
        } catch (\Illuminate\Database\QueryException $e) {
            throw new BusinessException('Database error occurred while creating user', [], 'DATA_INTEGRITY_ERROR', null, $e);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to create user', [], 'OPERATION_FAILED', null, $e);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        try {
            $item = $this->userService->findById($id);

            if (!$item) {
                return response()->json(['message' => 'User not found'], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $item
            ]);
        } catch (\Illuminate\Database\QueryException $e) {
            throw new BusinessException('Database error occurred while retrieving user', [], 'DATA_INTEGRITY_ERROR', null, $e);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve user', [], 'OPERATION_FAILED', null, $e);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateUserRequest $request, $id)
    {
        try {
            $data = $request->validated();
            // Hash password if provided
            if (isset($data['password']) && !empty($data['password'])) {
                $data['password'] = bcrypt($data['password']);
            } else {
                unset($data['password']);
            }

            $item = $this->userService->update($id, $data);

            if (!$item) {
                return response()->json(['message' => 'User not found'], 404);
            }

            return new UserResource($item);
        } catch (\Illuminate\Database\QueryException $e) {
            throw new BusinessException('Database error occurred while updating user', [], 'DATA_INTEGRITY_ERROR', null, $e);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to update user', [], 'OPERATION_FAILED', null, $e);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        try {
            $deleted = $this->userService->delete($id);

            if (!$deleted) {
                return response()->json(['message' => 'User not found'], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'User deleted successfully'
            ], 200);
        } catch (\Illuminate\Database\QueryException $e) {
            throw new BusinessException('Database error occurred while deleting user', [], 'DATA_INTEGRITY_ERROR', null, $e);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to delete user', [], 'OPERATION_FAILED', null, $e);
        }
    }

    /**
     * Suspend a user account.
     */
    public function suspend($id)
    {
        try {
            $authUser = auth()->user();
            if ($authUser && (int) $authUser->id === (int) $id) {
                return response()->json([
                    'success' => false,
                    'message' => 'You cannot suspend your own account.'
                ], 422);
            }

            $item = $this->userService->update($id, ['is_active' => false]);

            if (!$item) {
                return response()->json(['message' => 'User not found'], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'User account suspended successfully.',
                'data' => $item
            ]);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to suspend user', [], 'OPERATION_FAILED', null, $e);
        }
    }
}
