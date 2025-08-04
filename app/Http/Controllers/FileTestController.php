<?php

namespace App\Http\Controllers;

/**
 * @OA\PathItem(path="/api/v1/file-tests")
 */
use App\Models\FileTest;
use App\Http\Requests\StoreFileTestRequest;
use App\Http\Requests\UpdateFileTestRequest;
use App\Http\Resources\FileTestResource;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Traits\PaginationTrait;

class FileTestController extends Controller
{
    use PaginationTrait;
    
    /**
     * @OA\Get(
     *     path="/api/v1/file-tests",
     *     summary="Get all file tests",
     *     description="Returns a paginated list of all non-deleted file tests",
     *     tags={"File Tests"},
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
     *         description="File tests retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/FileTest")),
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
        $fileTests = FileTest::paginate($this->getPerPage($request));
        return $this->successResponse(FileTestResource::collection($fileTests));
    }

    /**
     * UpLoad files eegID
     */

    public function upLoad_file_eegId(Request $request)
    {
        $fileName = $request->file('file')->getClientOriginalName();
        $existingFile = FileTest::where('eeg_id', $request->eegid)->first();
        $eeg = EEG::findOrFail($request->eegid);
    
        if ($existingFile) {
            // Si existe un archivo, lo eliminamos
            Storage::delete('public/' . $existingFile->path);
            $existingFile->delete();
        }        
        $newFile = new FileTest();
        $newFile->eeg_id = $request->eegid;
        $newFile->file = $fileName;
        $newFile->path = $request->file('file')->storeAs('FilesEEG', $fileName, 'public');    
        $eeg->filepath = $newFile->path;
    
        // Guardamos tanto el nuevo archivo como el EEG
        $newFile->save();
        $eeg->save();
    
        return response()->json([
            "success" => true,
            'path' => $newFile->file, 
            "message" => "file upload successfully"]);
    }

    /**
     * Download eegId
     */
    public function download_file_eegId($eegid)
    {
        $tps = FileTest::where('eeg_id', $eegid)->first();
        if($tps)
        {
            $pathToFile = Storage::path('public/FilesEEG/' . $tps->file);
            $fileSize = Storage::disk('public')->size('FilesEEG/' . $tps->file);
            $headers = [
                'Content-Type' => 'application/json',
                'file_name' => 'attachment; filename="' . $tps->file . '"',
                'file_size' => $fileSize * 8,                
            ];   
            return response()->download($pathToFile, $tps->file,$headers);
        }
    }   
        
}
