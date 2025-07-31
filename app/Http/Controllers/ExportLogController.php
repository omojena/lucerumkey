<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use OwenIt\Auditing\Models\Audit;
use App\Traits\PaginationTrait;

class ExportLogController extends Controller
{
    use PaginationTrait;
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
