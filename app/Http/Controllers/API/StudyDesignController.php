<?php

namespace App\Http\Controllers\API;
use  App\Http\Controllers\Controller;

use App\Models\StudyDesign;
use App\Http\Requests\StoreStudyDesignRequest;
use App\Http\Requests\UpdateStudyDesignRequest;
use App\Http\Resources\StudyDesignResource;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Traits\PaginationTrait;

/**
 * @OA\PathItem(
 *     path="/api/v1/study-designs"
 * )
 */
class StudyDesignController extends Controller
{
    use PaginationTrait;
    
    /**
     * @OA\Get(
     *     path="/api/v1/study-designs",
     *     summary="Get all study designs",
     *     description="Returns a paginated list of all study designs with role-based filtering",
     *     tags={"StudyDesigns"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="Page number for pagination",
     *         required=false,
     *         @OA\Schema(type="integer", default=1)
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="Number of items per page",
     *         required=false,
     *         @OA\Schema(type="integer", default=15)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Study designs retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/StudyDesign")),
     *             @OA\Property(property="current_page", type="integer", example=1),
     *             @OA\Property(property="last_page", type="integer", example=5),
     *             @OA\Property(property="per_page", type="integer", example=15),
     *             @OA\Property(property="total", type="integer", example=75)
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="No study designs found",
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
        
        // Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $design = StudyDesign::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $design = StudyDesign::Where('is_deleted',false)->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            }            
            if ($design->isEmpty()){
                return response()->json([
                    'success' => false,
                    'message' => 'This model is empty'
                ], Response::HTTP_OK);
            }
            return StudyDesignResource::collection($design);
        
        
    }

    /**
     * @OA\Post(
     *     path="/api/v1/study-designs",
     *     summary="Create a new study design",
     *     description="Creates a new study design record",
     *     tags={"StudyDesigns"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name"},
     *             @OA\Property(
     *                 property="name",
     *                 type="string",
     *                 description="Study design name (must be unique)",
     *                 example="Randomized Controlled Trial"
     *             ),
     *             @OA\Property(
     *                 property="ownercompany",
     *                 type="integer",
     *                 description="ID of the owning company",
     *                 example=1
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Study design created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="Study Design", type="integer", example=1),
     *             @OA\Property(property="msg", type="string", example="Study Design created correctly")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation errors",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name'          => 'required|string|max:255|min:3|unique:study_designs,name',
                'ownercompany'    => ['nullable','integer',Rule::exists('companies', 'id')],
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                $design = new StudyDesign();
                $design->name             = $request->name;
                $design->createdby        = Auth::user()->id;
                $design->ownercompany     = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $design->lastupdatedby    = Auth::user()->id;
                $design->save();
    
                return response()->json([
                    "success" => true,
                    "Study Design" => $design->id,
                    "msg" => "Study Design created correctly"
                ], Response::HTTP_CREATED);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                'error' => 'An error occurred while updating the species'. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/v1/study-designs/{studydesign}",
     *     summary="Get a specific study design",
     *     description="Returns the details of a specific study design by ID with role-based filtering",
     *     tags={"StudyDesigns"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="studydesign",
     *         in="path",
     *         description="Study design ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Study design retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/StudyDesign"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Study design not found",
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
                $design = StudyDesign::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)->findorfail($request->studydesign)->first();    
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $design = StudyDesign::Where('is_deleted',false)->findorfail($request->studydesign)->first();    
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            }             
            return StudyDesignResource::collection(collect([$design]));
            
        } catch (\Throwable $th) {
            throw $th;

        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                'error' => 'An error occurred while updating the species'. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * @OA\Put(
     *     path="/api/v1/study-designs/{studydesign}",
     *     summary="Update a study design",
     *     description="Updates an existing study design record",
     *     tags={"StudyDesigns"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="studydesign",
     *         in="path",
     *         description="ID of the study design to update",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name"},
     *             @OA\Property(
     *                 property="name",
     *                 type="string",
     *                 description="Study design name (must be unique)",
     *                 example="Randomized Controlled Trial"
     *             ),
     *             @OA\Property(
     *                 property="ownercompany",
     *                 type="integer",
     *                 description="ID of the owning company",
     *                 example=1
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Study design updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="Study Design", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Study Design Updated correctly")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation errors",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Study design not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function update(Request $request)
    {
        try {
            $design = StudyDesign::findorfail($request->studydesign);
            $validator = Validator::make($request->all(), [
                'name'          => 'required|string|max:255|min:3|unique:study_designs,name,'. $design->id,
                'ownercompany'    => ['nullable','integer',Rule::exists('companies', 'id')],
            ]);
        
        if ($validator->fails()) {
            return response()->json([
                'error' => 'Validation error',
                'messages' => $validator->errors(),
            ], 422); // Código de estado 422: Entidad no procesable
        } else {
            $design->name             = $request->name;
            $design->ownercompany     = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
            $design->lastupdatedby    = Auth::user()->id;
            $design->save();

            return response()->json([
                "success" => true,
                "Study Design" => $design->id,
                "message" => "Study Design Updated correctly"
            ], Response::HTTP_OK);
        }

        } catch (\Throwable $th) {
            throw $th;
        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                'error' => 'An error occurred while updating the species'. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }        
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/study-designs/{studydesign}",
     *     summary="Delete a study design",
     *     description="Deletes a study design record (soft delete) with cascade updates to related studies",
     *     tags={"StudyDesigns"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="studydesign",
     *         in="path",
     *         description="ID of the study design to delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Study design deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="Study Design", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Study design not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function destroy(Request $request)
    {
        try {
            $design = StudyDesign::Where('is_deleted', false)->findorfail($request->studydesign);
            $design->is_deleted = true;
            $design->deleted_at = Carbon::now();
            $design->save();

            // Actualizar los registros Study relacionados
            $this->deleteStudyCascade('design_id', $design->id);

            return response()->json([
                "success" => true,
                "Study Design" => $design->id,
                "message"   => "Deleted successfully"
            ], Response::HTTP_OK);    
        } catch (\Throwable $th) {
            throw $th;
        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                'error' => 'An error occurred: '. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }          
    }
}
