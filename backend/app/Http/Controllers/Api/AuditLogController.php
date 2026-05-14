<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Contracts\AuditLogServiceInterface;
use App\Http\Resources\AuditLogResource;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Exceptions\BusinessException;
use App\Models\AuditLog;
use Carbon\Carbon;

class AuditLogController extends Controller
{
    protected $auditLogService;

    public function __construct(AuditLogServiceInterface $auditLogService)
    {
        $this->auditLogService = $auditLogService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        try {
            $perPage = (int) $request->get('per_page', 15);
            $search = trim((string) $request->get('search', ''));
            $action = trim((string) $request->get('action', ''));
            $dateFrom = $request->get('date_from');
            $dateTo = $request->get('date_to');

            $query = AuditLog::query()->orderByDesc('created_at');

            if ($search !== '') {
                $query->where(function ($q) use ($search) {
                    $q->where('action', 'like', "%{$search}%")
                        ->orWhere('module', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhere('ip_address', 'like', "%{$search}%")
                        ->orWhere('event', 'like', "%{$search}%")
                        ->orWhere('user_id', 'like', "%{$search}%");
                });
            }

            if ($action !== '') {
                $query->where('action', $action);
            }

            if (!empty($dateFrom)) {
                $query->where('created_at', '>=', Carbon::parse($dateFrom)->startOfDay());
            }

            if (!empty($dateTo)) {
                $query->where('created_at', '<=', Carbon::parse($dateTo)->endOfDay());
            }

            $items = $query->paginate($perPage);

            return AuditLogResource::collection($items);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve auditlogs', [], 0, $e);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $data = $request->all();
            $item = $this->auditLogService->create($data);

            return (new AuditLogResource($item))
                ->response()
                ->setStatusCode(Response::HTTP_CREATED);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to create auditlog', [], 0, $e);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        try {
            $item = $this->auditLogService->findById($id);

            if (!$item) {
                return response()->json(['message' => 'AuditLog not found'], 404);
            }

            return new AuditLogResource($item);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve auditlog', [], 0, $e);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        try {
            $data = $request->all();
            $item = $this->auditLogService->update($id, $data);

            if (!$item) {
                return response()->json(['message' => 'AuditLog not found'], 404);
            }

            return new AuditLogResource($item);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to update auditlog', [], 0, $e);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        try {
            $deleted = $this->auditLogService->delete($id);

            if (!$deleted) {
                return response()->json(['message' => 'AuditLog not found'], 404);
            }

            return response()->json(['message' => 'AuditLog deleted successfully'], 200);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to delete auditlog', [], 0, $e);
        }
    }
}
