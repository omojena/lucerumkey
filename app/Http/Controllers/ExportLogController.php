<?php

namespace App\Http\Controllers;

/**
 * @OA\PathItem(path="/api/v1/export-logs")
 */
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use OwenIt\Auditing\Models\Audit;
use App\Traits\PaginationTrait;

class ExportLogController extends Controller
{
    use PaginationTrait;
    
    /**
     * @OA\Post(
     *     path="/api/v1/export-logs/json",
     *     summary="Export audit logs to JSON",
     *     description="Exports audit logs to JSON format with optional filtering by date range, user, and company",
     *     tags={"Export Logs"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=false,
     *         @OA\JsonContent(
     *             @OA\Property(
     *                 property="minDateTime",
     *                 type="string",
     *                 format="date-time",
     *                 description="Minimum date and time for filtering (optional)",
     *                 example="2024-01-01T00:00:00Z"
     *             ),
     *             @OA\Property(
     *                 property="maxDateTime",
     *                 type="string",
     *                 format="date-time",
     *                 description="Maximum date and time for filtering (optional, must be after minDateTime)",
     *                 example="2024-12-31T23:59:59Z"
     *             ),
     *             @OA\Property(
     *                 property="userId",
     *                 type="integer",
     *                 description="User ID for filtering (optional)",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="companyId",
     *                 type="integer",
     *                 description="Company ID for filtering (optional)",
     *                 example=1
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Audit logs exported successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             description="JSON file containing audit logs"
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation errors",
     *         @OA\JsonContent(
     *             @OA\Property(property="error", type="string", example="Validation error"),
     *             @OA\Property(property="messages", type="object", description="Validation error messages")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="error", type="string", example="Error processing request"),
     *             @OA\Property(property="message", type="string", example="Detailed error message")
     *         )
     *     )
     * )
     */
    public function exportToJson(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'minDateTime' => 'nullable|date',
            'maxDateTime' => 'nullable|date|after_or_equal:minDateTime',
            'userId'      => 'nullable|integer',
            'companyId'   => 'nullable|integer',
        ]);

        if ($validator->fails()) {
            return response()->stream(function () use ($validator) {
                echo json_encode([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ]);
            }, 422, [
                'Content-Type' => 'application/json',
                'Content-Disposition' => 'attachment; filename="error.json"',
            ]);
        }

        try {
            $start = $request->filled('minDateTime') ? Carbon::parse($request->minDateTime)->startOfDay() : null;
            $end = $request->filled('maxDateTime') ? Carbon::parse($request->maxDateTime)->endOfDay() : null;

            $query = Audit::query();

            if ($request->filled('userId')) {
                $query->where('user_id', $request->userId);
            }
            if ($request->filled('companyId')) {
                $query->where('company_id', $request->companyId);
            }

            if ($start && $end) {
                $query->whereBetween('created_at', [$start, $end]);
            } elseif ($start) {
                $query->where('created_at', '>=', $start);
            } elseif ($end) {
                $query->where('created_at', '<=', $end);
            }

            $audits = $query->paginate($paginationParams['per_page']);
            
            $json = $audits->toJson();

            $filename = 'audits.json';

            return response()->stream(function () use ($json) {
                echo $json;
            }, 200, [
                'Content-Type' => 'application/json',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            ]);
            //return $json;
            
        } catch (\Exception $e) {
            return response()->stream(function () use ($e) {
                echo json_encode([
                    'error' => 'Error processing request',
                    'message' => $e->getMessage(),
                ]);
            }, 500, [
                'Content-Type' => 'application/json',
                'Content-Disposition' => 'attachment; filename="error.json"',
            ]);
            
        }
    }                         
                        
}
