<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\DosageResources;
use App\Http\Resources\LevelUnitbyDosageResources;
use App\Models\Dosage;
use App\Models\Study;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class DosageController extends Controller
{
    
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $dosage = Dosage::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)->with('DoseRoute')->get();
        if ($dosage->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            $mensaje = 'This user does not have an associated company.';
            return response()->json(['mensaje' => $mensaje]);
        } else {
            // El registro no está vacío, devolver los recursos
            return DosageResources::collection($dosage);
        }
        
    }

    
    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'studyid'       => ['required','integer',Rule::exists('studies', 'id')],
            'routeid'       => ['required','integer',Rule::exists('dose_routes', 'id')],
            'compoundid'    => ['required','integer',Rule::exists('compounds', 'id')],
            'ownercompany'  => ['nullable','integer',Rule::exists('companies', 'id')],
            'level'         => 'required',
            'levelunit'     => 'nullable',
            'name'          => ['required','string','min:3','max:255',
                                /*aqui la validacion es para que los nombres sean unicos para un mismo id del studio o sea para un mismo estudio 
                                no se puede repetir ese nombre*/
                                Rule::unique('dosages')->where(function ($query) use ($request) {
                                    return $query->where('study_id', $request->studyid)->where('is_deleted', false);
                                }),
                            ],    
        ]);
    
        if ($validator->fails()) {
            return response()->json([
                'error' => 'Error de validación',
                'messages' => $validator->errors(),
            ], 422); // Código de estado 422: Entidad no procesable
        }else{
            $dosage = new Dosage();
            $dosage->name           = $request->name;
            $dosage->study_id       = $request->studyid;
            $dosage->route_id       = $request->routeid;
            $dosage->compound_id    = $request->compoundid;
            $dosage->level          = $request->level;
            $dosage->levelunit_id   = $request->levelunit;
            $dosage->createdby      = Auth::user()->id;
            $dosage->ownercompany   = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
            $dosage->lastupdatedby  = Auth::user()->id;
            $dosage->save();
            /*Logs enviado en la db*/
            $this->logs($request->studyid, 'post', "se inserto un dosage", 'routa');

            return response()->json([
                "success" => true,
                "dosage" => $dosage->id,
                "msg"   => "Created successfully"
            ], Response::HTTP_CREATED);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request)
    {
        $dosage = Dosage::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)->Where('id',$request->dosage)->with('DoseRoute')->first();
        if (!$dosage) {
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        } else {
            // El registro no está vacío, devolver los recursos
            return DosageResources::collection(collect([$dosage]));
        }
    }

    
    /**
     * Update the specified resource in storage.
     */
    /**
     * The function updates a dosage record based on the provided request data, with validations and
     * checks related to the associated study and user permissions.
     * 
     * @param Request request The `update` function you provided is responsible for updating a dosage
     * record based on the data received in the request. Let's break down the parameters used in this
     * function:
     * 
     * @return The code snippet provided is a PHP function that handles the update of a dosage record
     * based on the data received in a request.
     */
    public function update(Request $request)
    {
        $dosage = Dosage::findorfail($request->dosage);
        $study = Study::find($request->studyid);

        $validator = Validator::make($request->all(), [
            'studyid'       => ['required','integer',Rule::exists('studies', 'id')],
            'routeid'       => ['required','integer',Rule::exists('dose_routes', 'id')],
            'compoundid'    => ['required','integer',Rule::exists('compounds', 'id')],
            'level'         => 'nullable',
            'levelunit'     => 'nullable',
            'ownercompany'  => ['nullable','integer',Rule::exists('companies', 'id')],
            'name'          => ['required','string','min:3','max:255',
                                /*aqui la validacion es para que los nombres sean unicos para un mismo id del studio o sea para un mismo estudio 
                                no se puede repetir ese nombre*/
                                Rule::unique('dosages')->where(function ($query) use ($request) {
                                    return $query->where('study_id', $request->studyid)->where('is_deleted', false);
                                })->ignore($dosage->id),
                                ],
                                /*function ($attribute, $value, $fail) use ($request) {
                                    $existing = Dosage::where('name', $value)
                                                    ->where('id', '!=', $request->dosage)
                                                    ->where('is_deleted', false)
                                                    ->first();                    
                                    if ($existing) {
                                        $fail('The name has already been taken.');
                                    }
                                },
                            ],*/    
        ]);
    
        if ($validator->fails()) {
            return response()->json([
                'error' => 'Error de validación',
                'messages' => $validator->errors(),
            ], 422); // Código de estado 422: Entidad no procesable
        }
        if ($study->ownercompany != Auth::user()->company_id) {
            return response()->json([
                "success" => false,
                "msg" => "This user does not have an associated company."
            ], Response::HTTP_BAD_REQUEST);

        }elseif($study->locked == false || $study->locked == true && $study->lockedby  == Auth::user()->id){
            $dosage->name           = $request->name;            
            $dosage->study_id       = $request->studyid;
            $study->version++;            
            $dosage->route_id       = $request->routeid;
            $dosage->compound_id    = $request->compoundid;
            $dosage->level          = $request->level;
            $dosage->levelunit_id   = $request->levelunit;
            $dosage->lastupdatedby  = Auth::user()->id;
            $dosage->ownercompany   = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
            $study->save();
            $dosage->save();

            /*Logs enviado en la db*/
            $this->logs($request->studyid, 'update', "se actualizo un dosage", 'routa');

            return response()->json([
                "success" => true,
                "dosage" => $dosage->id,
                "msg"   => "Update successfully"
            ] , Response::HTTP_OK);
        }else{
            return response()->json([
                "success" => false,
                "msg" => "This study not locked by this user."
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        $dosage = Dosage::findorfail($request->dosage);
        $dosage->delete();

        return response()->json([
            "success" => true,
            "dosage" => $dosage->id,
            "msg"   => "Deleted successfully"
        ] , Response::HTTP_OK);
    }

    public function getBy_StudyId(Request $request){
        $dosage = Dosage::Where('is_deleted',false)
                    ->Where('ownercompany', Auth::user()->company_id)
                    ->where('study_id',$request->studyid)
                    ->get();
        if ($dosage->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            $mensaje = 'not found records';
            return response()->json(['mensaje' => $mensaje]);
        } else {
            // El registro no está vacío, devolver los recursos
            return DosageResources::collection($dosage);
        } 
    }

    public function getAll_StudyId(){
        $dosage = Dosage::Where('is_deleted',false)
                    ->Where('ownercompany', Auth::user()->company_id)
                    ->whereNotNull('study_id')
                    ->get();
        if ($dosage->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            $mensaje = 'not found records';
            return response()->json(['mensaje' => $mensaje]);
        } else {
            // El registro no está vacío, devolver los recursos
            return DosageResources::collection($dosage);
        }
    }

    /**
     * Obtener el Group por id de studio siempre que sea falso el manual subject 
     */
    public function DosageByStudyId(Request $request){
        $study = Study::Where('is_deleted', false)->find($request->studyid);

        if (!$study) {
            return response()->json(['mensaje' => 'Not Found']);
        }
        if ($study->manualsubjects) {
            return response()->json(['mensaje' => 'This studio has the subjects manual in true']);
        }
        $dosages = Dosage::where('is_deleted', false)
                    ->where('study_id', $request->studyid)
                    ->get();

        if ($dosages->isEmpty()) {
            return response()->json(['mensaje' => 'Not Found']);
        }

        return DosageResources::collection($dosages);
    }

    /***
     * Delete dosage by study and compound ID
     */
    public function DeleteDosage(Request $request){
        $dosages = Dosage::where('compound_id',$request->compound)->where('study_id',$request->study)->get();
        foreach($dosages as $dosage) {
            $dosage->is_deleted = true;
            $dosage->save();
        }
        return response()->json([
            "success" => true,
            "msg"   => "Dosages Deleted successfully"
        ] , 200);
    }

    public function LevelUnitByDosage(Request $request){
        $dosage = Dosage::Where('is_deleted', false)->where('id',$request->dosage)->with('Level')->get();
        return LevelUnitbyDosageResources::collection($dosage);
    }

    public function LevelUnitByDosage_all(Request $request){
        $dosage = Dosage::where('is_deleted', false)
                ->with('Level')
                ->get();
                /*->unique(function ($item) {
                    return $item->LevelUnit->id; // Puedes utilizar una propiedad única de LevelUnit
                });*/
                //return $dosage;
        return LevelUnitbyDosageResources::collection($dosage); 
                
    }

    /**
     * Hard delete dosage by id study and id compound
     */
    public function DeleteDosagebyCompound(Request $request){

        try {
            $id_study = $request->study;
            $id_compound = $request->compound;

            $dosages = Dosage::where('study_id', $id_study)
            ->where('compound_id', $id_compound)
            ->get();

            // Verificar si hay dosis para eliminar
            if ($dosages->isEmpty()) {
                return response()->json([
                    "success" => false,
                    "msg" => "No dosages found for the given study and compound."
                ], Response::HTTP_NOT_FOUND);
            }
            
            $dosages->each(function ($dosage) {
                $dosage->delete();
            });

            // Confirmar la transacción
            DB::commit();
            return response()->json([
                "success" => true,
                "msg" => "Dosages deleted successfully."
            ], Response::HTTP_OK);
        
        }catch (\Throwable $th) {

            throw $th;

        }
        
    }
}
