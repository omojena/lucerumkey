<?php

namespace App\Http\Controllers\API;


use App\Http\Controllers\Controller;
use App\Http\Resources\CompoundSubClassResource;
use App\Models\CompoundSubclass;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class CompoundSubclassController extends Controller
{
    
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $compoundSubclass = CompoundSubclass::where('is_deleted', false)
            ->where('ownercompany', Auth::user()->company_id)
            ->get();

        if ($compoundSubclass->isEmpty()) {
            return response()->json([
                "success" => true,
                'message' => 'This model is empty.'
            ], Response::HTTP_OK);
        } else {
            return CompoundSubClassResource::collection($compoundSubclass);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'ownercompany'    => ['nullable','integer',Rule::exists('companies', 'id')],
            'name'            => ['required','string','min:1','max:255',
                                    /*aqui la validacion es para que los nombres sean unicos para un mismo id de compañia o sea para una misma compañia
                                    no se puede repetir ese nombre*/
                                    Rule::unique('compound_subclasses')->where(function ($query) use ($request) {
                                        return $query->where('ownercompany', Auth::user()->company_id)->where('is_deleted', false);
                                    }),
                                ],
            
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => 'Error de validación',
                'messages' => $validator->errors(),
            ], 422);
        }

        $compoundSubclass = new CompoundSubclass();
        $compoundSubclass->name             = $request->name;
        $compoundSubclass->uid              = Hash::make($request->name);
        $compoundSubclass->createdby        = Auth::user()->id;
        $compoundSubclass->lastupdatedby    = Auth::user()->id;
        $compoundSubclass->ownercompany     = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
        $compoundSubclass->save();

        return response()->json([
            "success" => true,
            "compoundSubclassid" => $compoundSubclass->id,
            "msg" => "Created successfully"
        ], Response::HTTP_CREATED);
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request)
    {
        $compoundSubclass = CompoundSubclass::where('is_deleted', false)
            ->where('ownercompany', Auth::user()->company_id)
            ->where('id', $request->compoundsubclass)
            ->first();

        if (!$compoundSubclass) {
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        } else {
            return CompoundSubClassResource::collection(collect([$compoundSubclass]));
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        $compoundSubclass = CompoundSubclass::findOrFail($request->compoundsubclass);

        $validator = Validator::make($request->all(), [            
            'ownercompany'    => ['nullable','integer',Rule::exists('companies', 'id')],          
            'name'            => ['required','string','min:1','max:255',
                                    /*aqui la validacion es para que los nombres sean unicos para un mismo id de compañia o sea para una misma compañia
                                    no se puede repetir ese nombre*/
                                    Rule::unique('compound_subclasses')->where(function ($query) use ($request) {
                                        return $query->where('ownercompany', Auth::user()->company_id)->where('is_deleted', false);
                                    })->ignore($compoundSubclass->id),
                                ],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => 'Error de validación',
                'messages' => $validator->errors(),
            ], 422);
        }

        if ($compoundSubclass->ownercompany == Auth::user()->company_id) {
            $compoundSubclass->name             = $request->name;
            $compoundSubclass->uid              = Hash::make($request->name);
            $compoundSubclass->lastupdatedby    = Auth::user()->id;
            $compoundSubclass->ownercompany     = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
            $compoundSubclass->save();

            return response()->json([
                "success" => true,
                "compoundSubclassid" => $compoundSubclass->id,
                "msg" => "Update successfully"
            ], Response::HTTP_OK);
        } else {
            return response()->json([
                "success" => false,
                "msg" => "This user does not have an associated company."
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        $compoundSubclass = CompoundSubclass::findOrFail($request->compoundsubclass);
        $compoundSubclass->is_deleted = true;
        $compoundSubclass->deleted_at = Carbon::now();
        $compoundSubclass->save();

        //Actualizar registros en cascada relacionados
        $this->deleteCompoundSubClassCascade($compoundSubclass);

        return response()->json([
            "success" => true,
            "compound" => $compoundSubclass->id,
            "msg" => "Deleted successfully"
        ], Response::HTTP_OK);
    }
}
