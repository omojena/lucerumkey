<?php

namespace App\Http\Controllers\API;

/**
 * @OA\PathItem(path="/api/v1/subjects")
 */
use App\Http\Controllers\Controller;

use App\Models\Subject;
use App\Http\Requests\StoreSubjectRequest;
use App\Http\Requests\UpdateSubjectRequest;
use App\Http\Resources\StudyIDSubjectResource;
use App\Http\Resources\SubjectResources;
use App\Models\Dosage;
use App\Models\EEG;
use App\Models\ExperimentalCondition;
use App\Models\Group;
use App\Models\Study;
use App\Models\TimePoint;
use App\Models\User;
use App\Traits\PaginationTrait;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class SubjectController extends Controller
{
    use PaginationTrait;
    
    /**
     * @OA\Get(
     *     path="/api/v1/subjects",
     *     summary="Get all subjects",
     *     description="Returns a paginated list of all non-deleted subjects. Admin users see all subjects, regular users see only subjects from their company.",
     *     tags={"Subjects"},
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
     *         description="Subjects list retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Subject")),
     *             @OA\Property(property="current_page", type="integer"),
     *             @OA\Property(property="per_page", type="integer"),
     *             @OA\Property(property="total", type="integer")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="No subjects available",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="This model is associated with a company")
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
        
        $paginationParams = $this->validatePaginationParams($request);
        
        // Verifica el rol del usuario
        if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
            // Si el usuario es un usuario normal, se aplica filtro de empresa
            $subject = Subject::Where('is_deleted',false)
                ->where('ownercompany', Auth::user()->company_id)
                ->with('Study', 'Specie', 'Strain')
                ->paginate($paginationParams['per_page']);
        } elseif (Auth::user()->role == 4) {
            // Si el usuario es administrador, no se aplica filtro de empresa
            $subject = Subject::Where('is_deleted',false)
                ->with('Study', 'Specie', 'Strain')
                ->paginate($paginationParams['per_page']);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized role.'
            ], Response::HTTP_UNAUTHORIZED);
        }
    
        if ($subject->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            return response()->json([
                "success" => false,
                'message' => 'This model is associated with a company'
            ], Response::HTTP_BAD_REQUEST);
        } 
        // El registro no está vacío, devolver los recursos
        return SubjectResources::collection($subject);
}
        
    /**
     * @OA\Post(
     *     path="/api/v1/subjects",
     *     summary="Create a new subject",
     *     description="Creates a new subject with validation for unique UID within study",
     *     tags={"Subjects"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"studyid", "speciesid", "strainid", "groupid", "geneticmodtype", "sex", "age", "uid"},
     *             @OA\Property(
     *                 property="studyid",
     *                 type="integer",
     *                 description="ID of the study",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="speciesid",
     *                 type="integer",
     *                 description="ID of the species",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="strainid",
     *                 type="integer",
     *                 description="ID of the strain",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="groupid",
     *                 type="integer",
     *                 description="ID of the group",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="geneticmodtype",
     *                 type="integer",
     *                 description="Genetic modification type",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="sex",
     *                 type="string",
     *                 enum={"M", "F", "O"},
     *                 description="Subject sex (M=Male, F=Female, O=Other)",
     *                 example="M"
     *             ),
     *             @OA\Property(
     *                 property="age",
     *                 type="integer",
     *                 minimum=1,
     *                 description="Subject age",
     *                 example=25
     *             ),
     *             @OA\Property(
     *                 property="ageunit",
     *                 type="string",
     *                 enum={"Y", "M", "W", "D"},
     *                 description="Age unit (Y=Years, M=Months, W=Weeks, D=Days)",
     *                 example="Y"
     *             ),
     *             @OA\Property(
     *                 property="acclimationlengthUnit",
     *                 type="string",
     *                 enum={"W", "D"},
     *                 description="Acclimation length unit (W=Weeks, D=Days)",
     *                 example="W"
     *             ),
     *             @OA\Property(
     *                 property="acclimationlength",
     *                 type="integer",
     *                 description="Acclimation length",
     *                 example=2
     *             ),
     *             @OA\Property(
     *                 property="clinicalstatus",
     *                 type="string",
     *                 minLength=4,
     *                 description="Clinical status",
     *                 example="Healthy"
     *             ),
     *             @OA\Property(
     *                 property="ownercompany",
     *                 type="integer",
     *                 description="ID of the owning company",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="uid",
     *                 type="string",
     *                 minLength=1,
     *                 maxLength=255,
     *                 description="Unique identifier (must be unique within study)",
     *                 example="SUBJ001"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Subject created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="subjectid", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Created successfully")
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
                'studyid'           => ['required','integer',Rule::exists('studies', 'id')],
                'speciesid'         => ['required','integer',Rule::exists('species', 'id')],
                'strainid'          => ['required','integer',Rule::exists('strains', 'id')],
                'groupid'           => ['required','integer',Rule::exists('groups', 'id')],
                'geneticmodtype'    => 'required|integer',
                'sex'               => 'required|in:M,F,O',
                'age'               => 'required|integer|min:1',
                'ageunit'           => 'nullable|in:Y,M,W,D',
                'acclimationlengthUnit'  => 'nullable|in:W,D',
                'acclimationlength' => 'nullable|integer',
                'clinicalstatus'    => 'nullable|string|min:4',
                'createdby'         => 'nullable',
                'ownercompany'      => ['nullable','integer',Rule::exists('companies', 'id')],
                'uid'               => ['required','string','min:1','max:255',
                                        /*aqui la validacion es para que los nombres sean unicos para un mismo id del studio o sea para un mismo estudio 
                                        no se puede repetir ese nombre, menos cuando el estudio este eliminado *///ok
                                        Rule::unique('subjects')->where(function ($query) use ($request) {
                                            return $query->where('study_id', $request->studyid)->where('is_deleted', false); 
                                        }),
                                    ],  
            ]);
        
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {        
                $subject = new Subject();
                $subject->study_id          = $request->studyid;
                $subject->uid               = $request->uid;
                $subject->species_id        = $request->speciesid;
                $subject->strain_id         = $request->strainid;
                $subject->geneticmodtype    = $request->geneticmodtype;
                $subject->group_id          = $request->groupid;
                $subject->sex               = $request->sex;
                $subject->age               = $request->age;
                $subject->ageunit           = $request->ageunit;
                $subject->dob               = $request->dob;
                $subject->acclimationlength   = $request->acclimationlength;
                $subject->acclimationlengthUnit = $request->acclimationlengthUnit;
                $subject->clinicalstatus        = $request->clinicalstatus;
                $subject->active                = $request->has('active') ? $request->active : true;
                $subject->createdby             = Auth::user()->id;
                $subject->lastupdatedby         = Auth::user()->id;
                $subject->ownercompany          = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $subject->save();
    
                return response()->json([
                    "success" => true,
                    "subject" => $subject->id,
                    "message" => "Created successfully"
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
     *     path="/api/v1/subjects/{subject}",
     *     summary="Get a specific subject",
     *     description="Returns the details of a specific subject by ID",
     *     tags={"Subjects"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="subject",
     *         in="path",
     *         description="Subject ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Subject retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Subject"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Subject not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function show(Subject $subject)
    {
        try {
            		// Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $subject = Subject::Where('is_deleted',false)->where('ownercompany', Auth::user()->company_id)
                    ->with('Study', 'Specie', 'Strain')->findorfail($subject->id);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $subject = Subject::Where('is_deleted',false)->with('Study', 'Specie', 'Strain')->findorfail($subject->id);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
            // El registro no está vacío, devolver los recursos
            return SubjectResources::collection(collect([$subject]));

        } catch (\Throwable $th) {
            throw $th;
        } catch (ModelNotFoundException $e) {
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        }
    }

    /**
     * @OA\Put(
     *     path="/api/v1/subjects/{subject}",
     *     summary="Update a subject",
     *     description="Updates an existing subject with validation for unique UID within study",
     *     tags={"Subjects"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="subject",
     *         in="path",
     *         description="ID of the subject to update",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"studyid", "speciesid", "strainid", "groupid", "geneticmodtype", "sex", "age", "uid"},
     *             @OA\Property(
     *                 property="studyid",
     *                 type="integer",
     *                 description="ID of the study",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="speciesid",
     *                 type="integer",
     *                 description="ID of the species",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="strainid",
     *                 type="integer",
     *                 description="ID of the strain",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="groupid",
     *                 type="integer",
     *                 description="ID of the group",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="geneticmodtype",
     *                 type="integer",
     *                 description="Genetic modification type",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="sex",
     *                 type="string",
     *                 enum={"M", "F", "O"},
     *                 description="Subject sex (M=Male, F=Female, O=Other)",
     *                 example="M"
     *             ),
     *             @OA\Property(
     *                 property="age",
     *                 type="integer",
     *                 minimum=1,
     *                 description="Subject age",
     *                 example=25
     *             ),
     *             @OA\Property(
     *                 property="ageunit",
     *                 type="string",
     *                 enum={"Y", "M", "W", "D"},
     *                 description="Age unit (Y=Years, M=Months, W=Weeks, D=Days)",
     *                 example="Y"
     *             ),
     *             @OA\Property(
     *                 property="acclimationlengthUnit",
     *                 type="string",
     *                 enum={"W", "D"},
     *                 description="Acclimation length unit (W=Weeks, D=Days)",
     *                 example="W"
     *             ),
     *             @OA\Property(
     *                 property="acclimationlength",
     *                 type="integer",
     *                 description="Acclimation length",
     *                 example=2
     *             ),
     *             @OA\Property(
     *                 property="clinicalstatus",
     *                 type="string",
     *                 minLength=4,
     *                 description="Clinical status",
     *                 example="Healthy"
     *             ),
     *             @OA\Property(
     *                 property="ownercompany",
     *                 type="integer",
     *                 description="ID of the owning company",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="uid",
     *                 type="string",
     *                 minLength=1,
     *                 maxLength=255,
     *                 description="Unique identifier (must be unique within study)",
     *                 example="SUBJ001"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Subject updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="subjectid", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Updated successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation errors",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Subject not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function update(Request $request)
    {
        try {
            $subject = Subject::findorfail($request->subject);
            $study = Study::find($request->studyid);

            $validator = Validator::make($request->all(), [
                'studyid'           => ['required','integer',Rule::exists('studies', 'id')],
                'speciesid'         => ['required','integer',Rule::exists('species', 'id')],
                'strainid'          => ['required','integer',Rule::exists('strains', 'id')],
                'groupid'           => ['required','integer',Rule::exists('groups', 'id')],
                'geneticmodtype'    => 'required|integer',
                'sex'               => 'required|in:M,F,O',
                'age'               => 'required|integer|min:1',
                'ageunit'           => 'nullable|in:Y,M,W,D',
                'acclimationlengthUnit'  => 'nullable|in:W,D', 
                'acclimationlength' => 'nullable|integer',
                'clinicalstatus'    => 'nullable|string|min:4',
                'lastupdatedby'     => 'nullable',
                'ownercompany'      => ['nullable','integer',Rule::exists('companies', 'id')], 
                'uid'               => ['nullable','string','min:1','max:255',
                                        /*aqui la validacion es para que los nombres sean unicos para un mismo id del studio o sea para un mismo estudio 
                                        no se puede repetir ese nombre*///OK
                                        Rule::unique('subjects')->where(function ($query) use ($request) {
                                            return $query->where('study_id', $request->studyid)->where('is_deleted', false);
                                        })->ignore($subject->id),
                                    ],        
            ]);
        
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            }
            if ($study->ownercompany != Auth::user()->company_id) {
                return response()->json([
                    "success" => false,
                    "msg" => "This user does not have an associated company."
                ], Response::HTTP_BAD_REQUEST);

            } elseif ( $study->locked == false || $study->locked == true && $study->lockedby  == Auth::user()->id){             
                $subject->study_id          = $request->studyid;
                $study->version++; 
                $subject->uid               = $request->uid;           
                $subject->species_id        = $request->speciesid;
                $subject->strain_id         = $request->strainid; 
                $subject->geneticmodtype    = $request->geneticmodtype;
                $subject->group_id          = $request->groupid;
                $subject->sex               = $request->sex;
                $subject->age               = $request->age;
                $subject->ageunit           = $request->ageunit;
                $subject->dob               = $request->dob;
                $subject->acclimationlength   = $request->acclimationlength;
                $subject->acclimationlengthUnit = $request->acclimationlengthUnit;
                $subject->clinicalstatus        = $request->clinicalstatus;
                $subject->active                = $request->has('active') ? $request->active : true;
                $subject->lastupdatedby         = Auth::user()->id;
                $subject->ownercompany          = $request->has('ownercompany') ? $request->ownercompany : $subject->ownercompany;
                $subject->save();
                $study->save();

                return response()->json([
                    "success" => true,
                    "subject" => $subject->id,
                    "msg" => "Update successfully"
                ], Response::HTTP_OK);
            } else {
                return response()->json([
                    "success" => false,
                    "msg" => "This study not locked by this user."
                ], Response::HTTP_BAD_REQUEST);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                'error' => 'An error occurred while updating the species'. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        }        
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/subjects/{subject}",
     *     summary="Delete a subject",
     *     description="Deletes a subject (soft delete)",
     *     tags={"Subjects"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="subject",
     *         in="path",
     *         description="ID of the subject to delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Subject deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="subjectid", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Subject not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function destroy(Request $request)
    {
        try{
            if(Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3){
                $subject = Subject::Where('is_deleted', false)->findorfail($request->subject);
                if ($subject->ownercompany == Auth::user()->company_id){                    
                        $subject->delete();

                    return response()->json([
                        "success" => true,
                        "subject" => $subject->id,
                        "message" => "Deleted successfully"
                    ], Response::HTTP_OK);
                }
                return response()->json([
                    'success' => false,
                    'message' => 'Access denied: Owner company does not match.'
                ], 403);    

            }elseif (Auth::user()->role == 4) {
                $subject = Subject::Where('is_deleted', false)->findorfail($request->subject);
                $subject->delete();

                return response()->json([
                    "success" => true,
                    "subject" => $subject->id,
                    "message" => "Deleted successfully"
                ], Response::HTTP_OK);
            }
                return response()->json([
                    'success' => false,
                    'message' => 'Access denied: You do not have the right role.'
                ], 403);      
            } catch (ModelNotFoundException $e) {
                return response()->json([
                    'success' => false,
                    'message' => 'TimePoint not found.'
                ], Response::HTTP_NOT_FOUND);
            } catch (\Exception $e) {
                return response()->json([
                    'success' => false,
                    'message' => 'An error occurred: ' . $e->getMessage()
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
    }

    /**
     * Otras funciones extras
     */
    /**
     * @OA\Get(
     *     path="/api/v1/subjects/by-study",
     *     summary="Get subjects by study ID",
     *     description="Returns subjects filtered by study ID",
     *     tags={"Subjects"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="study_id",
     *         in="query",
     *         description="Study ID to filter subjects",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Subjects by study retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Subject"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Invalid study ID",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function getBy_StudyId(Request $request){
        $paginationParams = $this->validatePaginationParams($request);
        
        $subject = Subject::Where('is_deleted',false)
                    ->where('ownercompany', Auth::user()->company_id)
                    ->where('study_id',$request->studyid)
                    ->paginate($paginationParams['per_page']);

        if ($subject->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            return response()->json([
                'success' => false,
                'message' => 'This user does not have an associated company.'
            ], Response::HTTP_OK);
        } else {
            // El registro no está vacío, devolver los recursos
            return StudyIDSubjectResource::collection($subject);
        }   
    }

    /**
     * @OA\Get(
     *     path="/api/v1/subjects/all-study-ids",
     *     summary="Get all study IDs with subjects",
     *     description="Returns all study IDs that have associated subjects",
     *     tags={"Subjects"},
     *     security={{"Bearer": {}}},
     *     @OA\Response(
     *         response=200,
     *         description="Study IDs retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="array", @OA\Items(type="integer"))
     *         )
     *     )
     * )
     */
    public function getAll_StudyId(Request $request) {
        $paginationParams = $this->validatePaginationParams($request);
        
        $subject = Subject::Where('is_deleted',false)
                    ->where('ownercompany', Auth::user()->company_id)
                    ->whereNotNull('study_id')
                    ->paginate($paginationParams['per_page']);

        if ($subject->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            return response()->json([
                'success' => false,
                'message' => 'This user does not have an associated company.'
            ], Response::HTTP_OK);
        } else {
            // El registro no está vacío, devolver los recursos
            return StudyIDSubjectResource::collection($subject);
        }   
    }
    
    /**
     * Obtener el Subject por id de studio siempre que sea falso el manual subject 
     */
    /**
     * @OA\Get(
     *     path="/api/v1/subjects/study-ids",
     *     summary="Get study IDs with subject count",
     *     description="Returns study IDs with the count of subjects for each study",
     *     tags={"Subjects"},
     *     security={{"Bearer": {}}},
     *     @OA\Response(
     *         response=200,
     *         description="Study IDs with subject counts retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="array", @OA\Items(
     *                 @OA\Property(property="study_id", type="integer"),
     *                 @OA\Property(property="subject_count", type="integer")
     *             ))
     *         )
     *     )
     * )
     */
    public function GetallStudyId(Request $request){
        $study = Study::Where('is_deleted',false)->find($request->study);
        if (!$study) {
            return response()->json(['mensaje' => 'Not Found']);
        }
        if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
               $subjects = Subject::where('is_deleted', false)
                    ->where('ownercompany', Auth::user()->company_id)
                    ->where('study_id', $study->id)
                    ->paginate($paginationParams['per_page']);
                $dosages = Dosage::where('is_deleted', false)
                            ->where('ownercompany', Auth::user()->company_id)
                            ->where('study_id', $study->id)
                            ->paginate($paginationParams['per_page']);
                $groups = Group::where('is_deleted', false)
                            ->where('ownercompany', Auth::user()->company_id)
                            ->where('study_id', $study->id)
                            ->paginate($paginationParams['per_page']);
                $experimentals = ExperimentalCondition::where('is_deleted', false)
                                ->where('study_id', $study->id)
                                ->paginate($paginationParams['per_page']);
                $timepoints = TimePoint::where('is_deleted', false)
                            ->where('ownercompany', Auth::user()->company_id)
                            ->where('study_id', $study->id)
                            ->paginate($paginationParams['per_page']);

            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
               $subjects = Subject::where('is_deleted', false)
                                    ->where('study_id', $study->id)
                                    ->paginate($paginationParams['per_page']);
                $dosages = Dosage::where('is_deleted', false)
                            ->where('study_id', $study->id)
                            ->paginate($paginationParams['per_page']);

                $groups = Group::where('is_deleted', false)
                            ->where('study_id', $study->id)
                            ->paginate($paginationParams['per_page']);
                $experimentals = ExperimentalCondition::where('is_deleted', false)
                                ->where('study_id', $study->id)
                                ->paginate($paginationParams['per_page']);
                $timepoints = TimePoint::where('is_deleted', false)
                            ->where('study_id', $study->id)
                            ->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 

        return response()->json([
            "subject"                   => $subjects,
            "dosages"                   => $dosages,
            "timepoint"                 => $timepoints,
            "group"                     => $groups,
            "experimental condition"    => $experimentals
        ]);
        
    }

    /**
     * @OA\Get(
     *     path="/api/v1/subjects/by-study-id",
     *     summary="Get subjects by study ID",
     *     description="Returns subjects filtered by study ID with pagination",
     *     tags={"Subjects"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="study_id",
     *         in="query",
     *         description="Study ID to filter subjects",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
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
     *         description="Subjects by study retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Subject")),
     *             @OA\Property(property="current_page", type="integer"),
     *             @OA\Property(property="per_page", type="integer"),
     *             @OA\Property(property="total", type="integer")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Invalid study ID",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function SubjectByStudyId(Request $request){
        $study = Study::Where('is_deleted', false)->find($request->studyid);

        if (!$study) {
            return response()->json([
                'success' => false,
                'message' => 'Not Found'
            ], Response::HTTP_NOT_FOUND);
        }

        if ($study->manualsubjects) {
            return response()->json([
                'success' => false,
                'message' => 'This studio has the subjects manual in true'
            ]);
        }

        $subjects = Subject::where('is_deleted', false)
                    ->where('ownercompany', Auth::user()->company_id)
                    ->where('study_id', $request->studyid)
                    ->paginate($paginationParams['per_page']);

        if ($subjects->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'This user does not have an associated company.'
            ], Response::HTTP_NOT_FOUND);
        }
        return StudyIDSubjectResource::collection($subjects);
    }

    /**
     * @OA\Get(
     *     path="/api/v1/subjects/deleted-list",
     *     summary="Get deleted subjects",
     *     description="Returns a list of deleted subjects",
     *     tags={"Subjects"},
     *     security={{"Bearer": {}}},
     *     @OA\Response(
     *         response=200,
     *         description="Deleted subjects retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Subject"))
     *         )
     *     )
     * )
     */
    public function Deleted_by_list(Request $request){
        $paginationParams = $this->validatePaginationParams($request);
        
        $data = $request->json()->all();
        $list = [];
        foreach ($data['subject'] as $key){
            $subjects = Subject::Where('is_deleted',false)->Where('id',$key)->paginate($paginationParams['per_page']);
            foreach($subjects as $keys){
                $keys->is_deleted = true;    
                $keys->save();
            }
        }
        return response()->json([
            'success' => false,
            "message" => "Listing deleted successfully"
            ], Response::HTTP_OK);
    }
}
