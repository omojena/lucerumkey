<?php

namespace App\Http\Controllers;

/**
 * @OA\PathItem(path="/api/v1/petition-files")
 */
use App\Models\PetitionFiles;
use App\Http\Requests\StorePetitionFilesRequest;
use App\Http\Requests\UpdatePetitionFilesRequest;
use App\Http\Resources\PetitionFilesResource;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Traits\PaginationTrait;

class PetitionFilesController extends Controller
{
    use PaginationTrait;
    /**
     * Display a listing of the resource.
     */
    /**
     * @OA\Get(
     *     path="/api/v1/petition-files",
     *     summary="Get all petition files",
     *     description="Returns a paginated list of all non-deleted petition files",
     *     tags={"Petition Files"},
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
     *         description="Petition files retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/PetitionFiles")),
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
    public function index(Request $request)
    {
        $paginationParams = $this->validatePaginationParams($request);
        
        $validator = Validator::make($request->all(), [
            'study_petition_id'     => 'nullable|integer',
            'createdBy'     => 'nullable|integer',
            'ownerCompany'  => 'nullable|integer',
            'createdAfter'  => 'nullable|date|after_or_equal:createdBefore',
            'createdBefore' => 'nullable|date',
            'id'            => 'nullable',
            'valid'         => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->stream(function () use ($validator) {
                echo json_encode([
                    'error' => 'Error de validación',
                    'messages' => $validator->errors(),
                ]);
            }, 422, [
                'Content-Type' => 'application/json',
                'Content-Disposition' => 'attachment; filename="error.json"',
            ]);
        }

        try {
            $query = PetitionFiles::query();
            $createdBefore = $request->filled('createdBefore') ? Carbon::parse($request->createdBefore)->startOfDay() : null;
            $createdAfter = $request->filled('createdAfter') ? Carbon::parse($request->createdAfter)->endOfDay() : null;

            // Aplica los filtros
            if ($request->filled('study_petition_id')) {
                $query->where('study_petition_id', $request->study_petition_id);
            }            
            if ($createdBefore) {
                $query->where('created_at', '<=', $createdBefore);
            }
            if ($createdAfter) {
                $query->where('created_at', '>=', $createdAfter);
            }
            if ($request->filled('filetype')) {
                $query->where('filetype', $request->filetype);
            }
            if ($request->filled('valid')) {
                $query->where('valid', $request->valid);
            }
            if ($request->filled('name')) {
                $query->where('file', $request->name);
            }
            if ($request->filled('createdBy')) {
                $query->where('createdby', $request->createdBy);
            }
            if ($request->filled('ownerCompany')) {
                $query->where('ownercompany', $request->ownerCompany);
            }
            // Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $query->where('ownercompany', Auth::user()->company_id)->where('is_deleted', false);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $query->where('is_deleted', false);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            }
            // Verifica si hay resultados
            $petitionFiles = $query->paginate($paginationParams['per_page']);
            // Si no hay resultados, retorna un mensaje de error
            if ($petitionFiles->isEmpty()) {
                return response()->json([
                    "success" => false,
                    'message' => 'This model is Empty'
                ], Response::HTTP_NO_CONTENT);
            }
            // Retorna los resultados
            return PetitionFilesResource::collection($petitionFiles);

        } catch (\Throwable $th) {
            throw $th;
        } catch (ModelNotFoundException $e){
            return response()->json([
                'success' => false,
                'message' => 'petitionFiles not found.'
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'An error occurred while fetching petition files: ' . $e->getMessage()
            ], 500);
        }

    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request)
    {
        try{
            if (Auth::user()->role == 4) {
                $petitionFiles = PetitionFiles::where('is_deleted',false)->where('id',$request->study_petitions_file)->paginate($paginationParams['per_page']);
                if($petitionFiles->isEmpty()){
                    return response()->json([ 
                        "success" => false,
                        'message' => 'This model is Empty'
                    ], Response::HTTP_NO_CONTENT );
                } else {
                    return PetitionFilesResource::collection($petitionFiles);
                }
        }
            $petitionFiles = PetitionFiles::where('is_deleted',false)->where('ownercompany',Auth::user()->company_id)->
                                            where('id',$request->study_petitions_file)->paginate($paginationParams['per_page']);
            if($petitionFiles->isEmpty()){
                return response()->json([ 
                    "success" => false,
                    'message' => 'This model is Empty'
                ], Response::HTTP_NO_CONTENT );
            } else {
                return PetitionFilesResource::collection($petitionFiles);
            }
        } catch (ModelNotFoundException $e){
            return response()->json([
                'success' => false,
                'message' => 'petitionFiles not found.'
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'An error occurred while deleted file: ' . $e->getMessage()
            ], 500);
        } catch (\Throwable $th) {
            throw $th;
        }
    }
    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        try{
            $petitionFiles = PetitionFiles::where('is_deleted',false)->where('ownercompany',Auth()->user()->company_id)
                                    ->where('id',$request->study_petitions_file)
                                    ->firstOrFail();
            Storage::delete('public/' . $petitionFiles->filepath);
            $petitionFiles->is_deleted = true;
            $petitionFiles->save();
            
            return response()->json([
                "success" => true,
                "message" => "petitionFiles deleted successfully"
            ], Response::HTTP_OK);

        } catch (ModelNotFoundException $e){
            return response()->json([
                'success' => false,
                'message' => 'petitionFiles not found.'
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'An error occurred while deleted file: ' . $e->getMessage()
            ], 500);
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function upLoad_file_petition(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'studypetitionid' => ['required','integer',Rule::exists('study_petitions','id')],
                'file'            => 'required|file|mimes:zip,rar,7z', 
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error:',
                    'messages' => $validator->errors(),
                ], 422);
            }           

            $existingFile = PetitionFiles::where('study_petition_id', $request->studypetitionid)->first();

            /*if ($existingFile) {
                // El registro existe
                // Borra el archivo existente
                //Storage::delete('public/' . $existingFile->path);
                //$existingFile->delete();
                
                // Actualiza los datos del registro existente
                $existingFile->study_id         = $request->study;    
                $existingFile->file             = $request->file('file')->getClientOriginalName();
                $newFilePath                    = $request->file('file')->storeAs('Reports', $existingFile->file, 'public');
                $existingFile->filepath         = $newFilePath;
                $fullFilePath                   = storage_path('app/public/' . $newFilePath);
                $existingFile->lastupdatedby    = Auth()->user()->id;
                $existingFile->save();
                
                return response()->json([
                    'success' => true,
                    "message" => "the existing file has been modified and saved successfully"
                ]);
            } else {*/
                // El registro no existe, crea uno nuevo */
                $newFile = new PetitionFiles();
                $newFile->study_petition_id = $request->studypetitionid;
                $newFile->file              = $request->file('file')->getClientOriginalName();
                $newFile->filetype          = $request->file('file')->getClientOriginalExtension();
                $newFilePath                = $request->file('file')->storeAs('PetitionFiles', $newFile->file, 'public');
                $newFile->filepath          = $newFilePath;
                $newFile->filesize          = Storage::disk('public')->size($newFile->filepath);    	
                $newFile->createdby         = Auth()->user()->id;
                $newFile->lastupdatedby     = Auth()->user()->id;
                $newFile->ownercompany      = Auth()->user()->company_id;
                $fullFilePath               = storage_path('app/public/' . $newFilePath);
                $newFile->save();
                
                
                return response()->json([
                    "success" => true,
                    "id" => $newFile->id,
                    'path' => $newFile->filepath, 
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

    public function DownloadFilePetition($study_petitions_file)
    {
        try {
            $tps = PetitionFiles::where('is_deleted',false)->where('ownercompany',Auth()->user()->company_id)->
                                Where('id',$study_petitions_file)->firstOrFail();
                        
            if($tps)
            {                
                $pathToFile = Storage::path('public/'.$tps->filepath);
                $fileSize = Storage::disk('public')->size($tps->filepath);
                // Obtener el tipo MIME basado en la extensión
                $mimeType = Storage::mimeType('public/'.$tps->filepath);
                $headers = [
                    'Content-Type'  => $mimeType,
                    'file_name'     => 'attachment; filename="' . $tps->file . '"',
                    'id_file'       => $tps->id,
                    'file_size'     => $fileSize * 8,                
                ];                
                return response()->download($pathToFile, $tps->file,$headers);
                
            }

        } catch(ModelNotFoundException $e){
            return response()->json([
                'success' => false,
                'message' => 'MarkerFile not found.'
            ], Response::HTTP_NOT_FOUND);
            
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'An error occurred while upload the file: ' . $e->getMessage()
            ], 500);
        } 
    }
}
