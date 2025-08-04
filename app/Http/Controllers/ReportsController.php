<?php

namespace App\Http\Controllers;

/**
 * @OA\PathItem(path="/api/v1/reports")
 */
use App\Models\Reports;
use App\Http\Requests\StoreReportsRequest;
use App\Http\Requests\UpdateReportsRequest;
use App\Http\Resources\ReportsResource;
use App\Models\Study;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Traits\PaginationTrait;

class ReportsController extends Controller
{
    use PaginationTrait;
    
    /**
     * @OA\Get(
     *     path="/api/v1/reports",
     *     summary="Get all reports",
     *     description="Returns a paginated list of reports with role-based access control",
     *     tags={"Reports"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="Page number",
     *         required=false,
     *         @OA\Schema(type="integer", default=1)
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="Items per page",
     *         required=false,
     *         @OA\Schema(type="integer", default=15)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Reports retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Reports")),
     *             @OA\Property(property="current_page", type="integer"),
     *             @OA\Property(property="per_page", type="integer"),
     *             @OA\Property(property="total", type="integer")
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="No reports available",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="This model is empty")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function index(Request $request) {
        $paginationParams = $this->validatePaginationParams($request);
        
        try {
            // Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $reports = Reports::Where('is_deleted',false)->Where('ownercompany',Auth()->user()->company_id)
                        ->with('Study')->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $reports = Reports::Where('is_deleted',false)->with('Study')->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
                        
            if ($reports->isEmpty()) {
                return response()->json([
                    "success" => false,
                    "message" => "This model is empty"
                ], Response::HTTP_NO_CONTENT);                
            }
                return ReportsResource::collection($reports);

        } catch (\Throwable $th) {
            throw $th;
        }
    }

    /**
     * @OA\Post(
     *     path="/api/v1/reports",
     *     summary="Create a new report",
     *     description="Creates a new report record",
     *     tags={"Reports"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"studyid", "file"},
     *             @OA\Property(
     *                 property="studyid",
     *                 type="integer",
     *                 description="ID of the study",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="file",
     *                 type="string",
     *                 format="binary",
     *                 description="Report file to upload"
     *             ),
     *             @OA\Property(
     *                 property="filepath",
     *                 type="string",
     *                 description="File path (optional)",
     *                 example="/uploads/reports/"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Report created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Reports file created successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation errors",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function store(StoreReportsRequest $request)
    {
        try {
            $validator = Validator::make($request->all(),[
                'studyid'   => ['required','integer',Rule::exists('studies', 'id')],
                'file'      => ['required']
            ]);
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], Response::HTTP_INTERNAL_SERVER_ERROR); // Código de estado 422: Entidad no procesable
            }else{
                $studysubject = new Reports();
                $studysubject->study_id         = $request->studyid;
                $studysubject->file             = $request->file;
                $studysubject->filepath         = $request->filepath;
                $studysubject->createdby        = Auth()->user()->id;
                $studysubject->lastupdatedby    = Auth()->user()->id;
                $studysubject->ownercompany     = Auth()->user()->company_id;
                $studysubject->save();

                return response()->json([
                    "success" => true,
                    "message" => "Reports file created successfully"
                ], Response::HTTP_CREATED);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (Exception $e){
            return response()->json([
                "success" => false,
                "message" => "An error occurred" . $e->getMessage()
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/v1/reports/{reports}",
     *     summary="Get a specific report",
     *     description="Returns the details of a specific report by ID with role-based access control",
     *     tags={"Reports"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="reports",
     *         in="path",
     *         description="Report ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Report retrieved successfully",
     *         @OA\JsonContent(ref="#/components/schemas/Reports")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Report not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function show(Request $request)
    {
        try {
            // Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $reports = Reports::Where('is_deleted',false)->Where('ownercompany',Auth()->user()->company_id)
                                ->where('id',$request->report)->with('Study')->first();
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $reports = Reports::Where('is_deleted',false)->where('id',$request->report)->with('Study')->first();
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
            return ReportsResource::collection($reports);
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    /**
     * @OA\Put(
     *     path="/api/v1/reports/{reports}",
     *     summary="Update a report",
     *     description="Updates an existing report record",
     *     tags={"Reports"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="reports",
     *         in="path",
     *         description="ID of the report to update",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"studyid", "file"},
     *             @OA\Property(
     *                 property="studyid",
     *                 type="integer",
     *                 description="ID of the study",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="file",
     *                 type="string",
     *                 format="binary",
     *                 description="Report file to upload"
     *             ),
     *             @OA\Property(
     *                 property="filepath",
     *                 type="string",
     *                 description="File path (optional)",
     *                 example="/uploads/reports/"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Report updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Report updated successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation errors",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Report not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function update(UpdateReportsRequest $request, Reports $reports)
    {
        //
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/reports/{report}",
     *     summary="Delete a report",
     *     description="Soft deletes a report by setting is_deleted to true and removes the file from storage",
     *     tags={"Reports"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="report",
     *         in="path",
     *         description="ID of the report to delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Report deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="File deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Report not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function destroy(Request $request){
        $reports = Reports::Where('is_deleted', false)->findorfail($request->report);
        Storage::delete('public/' . $reports->filepath);
        $reports->is_deleted = True;
        $reports->save();

        return response()->json([
            "success" => true,
            "message" => "File deleted successfully"
        ], Response::HTTP_OK);
    }
    /**
     * @OA\Delete(
     *     path="/api/v1/reports/{report}/hard-delete",
     *     summary="Hard delete a report",
     *     description="Permanently deletes a report and removes the file from storage",
     *     tags={"Reports"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="report",
     *         in="path",
     *         description="ID of the report to hard delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Report hard deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="File deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Report not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function Hardelete(Request $request)
    {
        $reports = Reports::findorfail($request->report);
        Storage::delete('public/' . $reports->filepath);
        $reports->delete();

        return response()->json([
            "success" => true,
            "message" => "File deleted successfully"
        ], Response::HTTP_OK);
    }

    /**
     * @OA\Post(
     *     path="/api/v1/reports/upload",
     *     summary="Upload report file",
     *     description="Uploads a report file for a specific study",
     *     tags={"Reports"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"study", "file"},
     *             @OA\Property(
     *                 property="study",
     *                 type="integer",
     *                 description="ID of the study",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="file",
     *                 type="string",
     *                 format="binary",
     *                 description="Report file to upload"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="File uploaded successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="id", type="integer", example=1),
     *             @OA\Property(property="path", type="string", example="Reports/report.pdf"),
     *             @OA\Property(property="uploaded_date", type="string", format="date-time"),
     *             @OA\Property(property="message", type="string", example="File uploaded successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation errors",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function upLoad_file_report(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'study' => ['required','integer',Rule::exists('studies','id')],
                'file' => 'required|file', 
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error:',
                    'messages' => $validator->errors(),
                ], 422);
            }           

            $existingFile = Reports::where('study_id', $request->study)->first();
            $study = Study::find($request->study);

            /*if ($existingFile) {
                // El registro existe
                // Borra el archivo existente
                //Storage::delete('public/' . $existingFile->path);
                //$existingFile->delete();
                
                // Actualiza los datos del registro existente
                $existingFile->study_id         = $request->study;    
                $existingFile->file             = $request->file('file')->getClientOriginalName();
                $newFilePath                    = $request->file('file')->storeAs('Reports', $existingFile->file, 'public');
                $existingFile->filepath             = $newFilePath;
                $fullFilePath                   = storage_path('app/public/' . $newFilePath);
                $existingFile->lastupdatedby    = Auth()->user()->id;
                $existingFile->save();
                
                return response()->json([
                    'success' => true,
                    "message" => "the existing file has been modified and saved successfully"
                ]);
            } else {*/
                // El registro no existe, crea uno nuevo */
                $newFile = new Reports();
                $newFile->study_id      = $request->study;
                $newFile->file          = $request->file('file')->getClientOriginalName();
                $newFilePath            = $request->file('file')->storeAs('Reports', $newFile->file, 'public');
                $newFile->filepath      = $newFilePath;
                $newFile->filesize     = Storage::disk('public')->size($newFile->filepath);    	
                $newFile->createdby     = Auth()->user()->id;
                $fullFilePath           = storage_path('app/public/' . $newFilePath);
                $newFile->save();
                
                
                return response()->json([
                    "success" => true,
                    "id" => $newFile->id,
                    'path' => $newFile->filepath, 
                    'uploaded_date' => $newFile->created_at,
                    "message" => "File uploaded successfully"
                ]);
            //}            
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'An error occurred while upload the file: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR); // Código de estado 500
        }  
    }

    /**
     * @OA\Get(
     *     path="/api/v1/reports/download/{report_id}",
     *     summary="Download report file",
     *     description="Downloads a report file by ID",
     *     tags={"Reports"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="report_id",
     *         in="path",
     *         description="Report ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="File downloaded successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="File downloaded successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="File not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function download_file_report($report_id)
    {
        try {
            $validator = Validator::make(['report_id' => $report_id], [
                'report_id' => ['required','integer'],
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error:',
                    'messages' => $validator->errors(),
                ], 422);
            } 
            $tps = Reports::Where('id', $report_id)->first();
                        
            if($tps)
            {
                $pathToFile = Storage::path('public/Reports/' . $tps->file);
                $fileSize = Storage::disk('public')->size('Reports/' . $tps->file);
                $headers = [
                    'Content-Type' => 'application/json',
                    'file_name' => 'attachment; filename="' . $tps->file . '"',
                    'file_size' => $fileSize,                
                ];
                
                return response()->download($pathToFile, $tps->file,$headers);
            }

        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'An error occurred while upload the file: ' . $e->getMessage()
            ], 500);
        } 
    } 

    /**
     * @OA\Get(
     *     path="/api/v1/reports/filter",
     *     summary="Filter reports",
     *     description="Filters reports based on various criteria",
     *     tags={"Reports"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="studyid",
     *         in="query",
     *         description="Filter by study ID",
     *         required=false,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="filename",
     *         in="query",
     *         description="Filter by filename",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Filtered reports retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Reports"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function filterReports(Request $request){
        $query = Reports::query();

        if ($request->filled('studyid')) {
            $query->where('study_id', $request->studyid);
        }

        if ($request->filled('file')) {
            $query->where('file', 'like', '%' . $request->file . '%');
        }

        if ($request->filled('filepath')) {
            $query->where('filepath', 'like', '%' . $request->filepath . '%');
        }

        if ($request->filled('createdby')) {
            $query->where('createdby', $request->createdby);
        }

        if ($request->filled('lastupdatedby')) {
            $query->where('lastupdatedby', $request->lastupdatedby);
        }

        if ($request->filled('ownercompany')) {
            $query->where('ownercompany', $request->ownercompany);
        }

        // Finalmente obtener los resultados (puedes paginar si quieres)
        $results = $query->paginate($paginationParams['per_page']);

        return ReportsResource::collection($results);
    }

    public function reportbystudy(Request $request){
        try {
            $reports = Reports::where('is_deleted', false)
                            ->where('study_id', $request->studyid)
                            ->paginate($paginationParams['per_page']);

            // Verificar si se encontraron informes
            if ($reports->isEmpty()) {
                return response()->json([
                    "success" => false,
                    'message' => "This model is empty."
                ], Response::HTTP_OK);
            }
            // Crear un array con los resultados de studyReport
            $studyReports = $reports->map(function ($report) {
                return (new ReportsResource($report))->studyReport();
            });
            return response()->json($studyReports);
            
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                'message' => "An error occurred: " . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
        
    }
}
