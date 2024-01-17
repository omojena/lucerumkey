<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\CompoundResources;
use App\Models\Compound;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class CompoundController extends Controller
{
    private  $idusercompany;
    public function __construct()
    {
        $this->idusercompany = Auth::user()->company_id;
    }
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $compound = Compound::Where('ownercompany', $this->idusercompany)->with('EfectonSleep')->get();
        if ($compound->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            $mensaje = 'This user does not have an associated company.';
            return response()->json(['mensaje' => $mensaje]);
        } else {
            // El registro no está vacío, devolver los recursos
            return CompoundResources::collection($compound);
        }
        
        
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'                  => 'required|min:3|max:255|unique:compounds,name,',
            'effectonsleepid'       => ['required','integer',Rule::exists('effecton_sleeps', 'id')],
            'compoundclassid'       => ['required','integer',Rule::exists('compound_classes', 'id')],
            'compoundsubclassid'    => ['required','integer',Rule::exists('compound_subclasses', 'id')],
            'targetid'              => ['required','integer',Rule::exists('targets', 'id')],
            'targetselectivity'     => 'nullable|min:1|string',
            'synonyms'              => 'nullable|min:1|string',
            'tradenames'            => 'nullable|min:1|string',
            'chemicalstructure'     => 'nullable|min:1|string',
            'casregistrynumber'     => 'nullable|min:1|string',
            'indication'            =>'nullable|min:1|string',
            'bioactivity'           =>'nullable|min:1|string',
            'description'           =>'nullable|min:1|string',
            'abusepotential'        =>'nullable|boolean',
            'createdby'             =>['required','integer',Rule::exists('users', 'id')],
            'ownercompany'          =>['required','integer',Rule::exists('companies', 'id')],
        ]);
    
        if ($validator->fails()) {
            return response()->json([
                'error' => 'Error de validación',
                'messages' => $validator->errors(),
            ], 422); // Código de estado 422: Entidad no procesable
        }else{
            $compound = new Compound();
            $compound->name                 = $request->name;
            $compound->uid                  = Hash::make($request->name);
            $compound->effectonsleep_id     = $request->effectonsleepid;
            $compound->compoundclass_id     = $request->compoundclassid;
            $compound->compoundsubclass_id  = $request->compoundsubclassid;
            $compound->target_id            = $request->targetid;
            $compound->targetselectivity    = $request->targetselectivity;
            $compound->synonyms             = $request->synonyms;
            $compound->tradenames           = $request->tradenames;
            $compound->chemicalstructure    = $request->chemicalstructure;
            $compound->casregistrynumber    = $request->casregistrynumber;
            $compound->indication           = $request->indication;
            $compound->description          = $request->description;
            $compound->bioactivity          = $request->bioactivity;
            $compound->abusepotential       = $request->abusepotential;
            $compound->createdby            = Auth::user()->id;
            $compound->lastupdatedby        = Auth::user()->id;
            $compound->ownercompany         = $request->ownercompany;
            $compound->save();

            return response()->json([
                "success"   => true,
                "compound"  => $compound,
                "msg"       => "Created successfully"
            ]);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Compound $compound)
    {
        $compound = Compound::Where('ownercompany', $this->idusercompany)->Where('id',$compound->id)->with('EfectonSleep')->get();
        if ($compound->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            $mensaje = 'This user does not have an associated company.';
            return response()->json(['mensaje' => $mensaje]);
        } else {
            // El registro no está vacío, devolver los recursos
            return CompoundResources::collection($compound);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        $compound = Compound::findorfail($request->compound);
        $validator = Validator::make($request->all(), [
            'name'                  => 'required|min:3|max:255|unique:compounds,name,'.$compound->id,
            'effectonsleepid'       => ['required','integer',Rule::exists('effecton_sleeps', 'id')],
            'compoundclassid'       => ['required','integer',Rule::exists('compound_classes', 'id')],
            'compoundsubclassid'    => ['required','integer',Rule::exists('compound_subclasses', 'id')],
            'targetid'              => ['required','integer',Rule::exists('targets', 'id')],
            'targetselectivity'     => 'nullable|min:1|string',
            'synonyms'              => 'nullable|min:1|string',
            'tradenames'            => 'nullable|min:1|string',
            'chemicalstructure'     => 'nullable|min:1|string',
            'casregistrynumber'     => 'nullable|min:1|string',
            'indication'            =>'nullable|min:1|string',
            'bioactivity'           =>'nullable|min:1|string',
            'description'           =>'nullable|min:1|string',
            'abusepotential'        =>'nullable|boolean',
            'lastupdatedby'         => ['required','integer',Rule::exists('users', 'id')],
            'ownercompany'          => ['required','integer',Rule::exists('companies', 'id')],
        ]);
    
        if ($validator->fails()) {
            return response()->json([
                'error' => 'Error de validación',
                'messages' => $validator->errors(),
            ], 422); // Código de estado 422: Entidad no procesable
        }elseif($compound->ownercompany == $this->idusercompany){
            $compound->name                 = $request->name;
            $compound->uid                  = Hash::make($request->name);
            $compound->effectonsleep_id     = $request->effectonsleepid;
            $compound->compoundclass_id     = $request->compoundclassid; 
            $compound->compoundsubclass_id  = $request->compoundsubclassid;
            $compound->target_id            = $request->targetid;
            $compound->targetselectivity    = $request->targetselectivity;
            $compound->synonyms             = $request->synonyms;
            $compound->tradenames           = $request->tradenames;
            $compound->chemicalstructure    = $request->chemicalstructure;
            $compound->casregistrynumber    = $request->casregistrynumber;
            $compound->indication           = $request->indication;
            $compound->description          = $request->description;
            $compound->bioactivity          = $request->bioactivity;
            $compound->abusepotential       = $request->abusepotential;
            $compound->lastupdatedby        = Auth::user()->id;
            $compound->ownercompany         = $request->ownercompany;
            $compound->save();

            return response()->json([
                "success"   => true,
                "compound"  => $compound->id,
                "msg"       => "Update successfully"
            ]);
        }else{
            return response()->json([
                "success" => false,
                "msg" => "This user does not have an associated company."
            ], 400);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        $compound = Compound::findorfail($request->compound);
        $compound->is_deleted = true;
        $compound->save();

        return response()->json([
            "success"   => true,
            "compound"  => $compound->id,
            "msg"       => "Deleted successfully"
        ]);
    }
}
