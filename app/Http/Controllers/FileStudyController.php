<?php

namespace App\Http\Controllers;

/**
 * @OA\PathItem(path="/api/v1/file-studies")
 */
use App\Models\FileStudy;
use App\Http\Requests\StoreFileStudyRequest;
use App\Http\Requests\UpdateFileStudyRequest;
use App\Http\Resources\FileStudyResource;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Traits\PaginationTrait;

class FileStudyController extends Controller
{
    use PaginationTrait;
    
    /**
     * @OA\Get(
     *     path="/api/v1/file-studies",
     *     summary="Get all file studies",
     *     description="Returns a paginated list of all non-deleted file studies",
     *     tags={"File Studies"},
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
     *         description="File studies retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/FileStudy")),
     *             @OA\Property(property="current_page", type="integer"),
     *             @OA\Property(property="per_page", type="integer"),
     *             @OA\Property(property="total", type="integer")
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
        $fileStudies = FileStudy::paginate($this->getPerPage($request));
        return $this->successResponse(FileStudyResource::collection($fileStudies));
    }

    /**
     * Upload a file to study
     */
    public function upLoad_file_studyId(Request $request)
    {
        $existingFile = FileStudy::where('study_id', $request->study)->where('file', $request->file('file')->getClientOriginalName())->first();
        $study = Study::find($request->study);

        if ($existingFile) {
            // El registro existe
            // Borra el archivo existente
            Storage::delete('public/' . $existingFile->path);
            
            // Actualiza los datos del registro existente
            $existingFile->file = $request->file('file')->getClientOriginalName();
            $newFilePath = $request->file('file')->storeAs('FilesStudy', $existingFile->file, 'public');
            $existingFile->path = $newFilePath;
            $existingFile->filesize     = Storage::disk('public')->size($existingFile->filepath);
            $fullFilePath = storage_path('app/public/' . $newFilePath);
            $existingFile->save();
            // Se le pasa aqui la url completa donde se guarda el fichero subido */
            $study->batchfileaddress = $fullFilePath;
            $study->save();
            
            
            return response()->json(["msg" => "El archivo existente ha sido actualizado"]);
        } else {
            // El registro no existe, crea uno nuevo */
            $newFile = new FileStudy();
            $newFile->study_id  = $request->study;
            $newFile->file      = $request->file('file')->getClientOriginalName();
            $newFilePath        = $request->file('file')->storeAs('FilesStudy', $newFile->file, 'public');
            $newFile->path      = $newFilePath;
            $newFile->filesize  = Storage::disk('public')->size($newFile->filepath);
            $fullFilePath = storage_path('app/public/' . $newFilePath);
            $newFile->save();
            // Se le pasa aqui la url completa donde se guarda el fichero subido */
            $study->batchfileaddress = $fullFilePath;
            $study->save();
            
            return response()->json(['path' => $newFile->file, "msg" => "Archivo subido correctamente"]);
        }    
    }

    /**
     * Download Dicoms
     */
    public function download_file_study(Request $request)
    {
        $tps = FileStudy::where('study_id', $request->study)->where('file',$request->file)->first();
                        
        if($tps)
        {
            $pathToFile = Storage::path('public/FilesStudy/' . $tps->file);
            $fileSize = Storage::disk('public')->size('FilesStudy/' . $tps->file);
            $headers = [
                'Content-Type' => 'application/json',
                'file_name' => 'attachment; filename="' . $tps->file . '"',
                'file_size' => $fileSize * 8,                
            ];
            
            return response()->download($pathToFile, $tps->file,$headers);
        }
    }
}

