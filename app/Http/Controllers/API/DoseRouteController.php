<?php

namespace App\Http\Controllers\API;
use App\Http\Controllers\Controller;
use App\Http\Resources\DosageRouteResource;
use App\Models\DoseRoute;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class DoseRouteController extends Controller
{
    
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $doseRoute = DoseRoute::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)->get();
        return DosageRouteResource::collection($doseRoute);
    }

    
    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'          => 'required|max:255|min:1|string|unique:dose_routes,name',
            'ownercompany'  => ['nullable','integer',Rule::exists('companies', 'id')],

        ]);
    
        if ($validator->fails()) {
            return response()->json([
                'error' => 'Error de validación',
                'messages' => $validator->errors(),
            ], 422); // Código de estado 422: Entidad no procesable
        }else{
        $doseRoute = new DoseRoute();
        $doseRoute->name            = $request->name;
        $doseRoute->createdby       = Auth::user()->id;
        $doseRoute->ownercompany    = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
        $doseRoute->lastupdatedby   = Auth::user()->id;
        $doseRoute->save();

            return response()->json([
                "success" => true,
                "doseRoute" => $doseRoute->id,
                "msg"   => "Created successfully"
            ], Response::HTTP_CREATED);
    }

    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request)
    {
        $doseRoute = DoseRoute::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)->Where('id',$request->dosageroute)->first();
        if (!$doseRoute) {
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        } else {
            return DosageRouteResource::collection(collect([$doseRoute]));
        }
    }

    
    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        $doseRoute = DoseRoute::find($request->dosageroute);

        $validator = Validator::make($request->all(), [
            'name'          => 'required|max:255|min:1|string|unique:dose_routes,name,  '.$doseRoute->id,
            'lastupdatedby' => ['nullable','integer',Rule::exists('users', 'id')],
            'ownercompany'  => ['nullable','integer',Rule::exists('companies', 'id')], 
        ]);
    
        if ($validator->fails()) {
            return response()->json([
                'error' => 'Error de validación',
                'messages' => $validator->errors(),
            ], 422); // Código de estado 422: Entidad no procesable
        }
        if($doseRoute->ownercompany == Auth::user()->company_id) {
            $doseRoute->name            = $request->name;
            $doseRoute->lastupdatedby   = Auth::user()->id;
            $doseRoute->ownercompany    = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
            $doseRoute->save();

            return response()->json([
                "success" => true,
                "doseRoute" => $doseRoute->id,
                "msg"   => "Update successfully"
            ], Response::HTTP_OK);
        }
    
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        $doseRoute = DoseRoute::findorfail($request->dosageroute);
        $doseRoute->is_deleted = true;
        $doseRoute->deleted_at = Carbon::now();
        $doseRoute->save();

        // Actualizar los registros en cascada relacionados
        $this->deleteDoseRouteCascade($doseRoute);

        return response()->json([
            "success" => true,
            "doseRoute" => $doseRoute->id,
            "msg"   => "Deleted successfully"
        ], Response::HTTP_OK);
    }
}
