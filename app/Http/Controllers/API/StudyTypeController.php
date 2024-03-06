<?php

namespace App\Http\Controllers\API;
use  App\Http\Controllers\Controller;
use App\Models\StudyType;
use App\Http\Requests\UpdateStudyTypeRequest;
use App\Http\Resources\StudyTypeResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class StudyTypeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $studyType = StudyType::Where('is_deleted',false)->get();
        return StudyTypeResource::collection($studyType);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'          => 'required|string|max:255|min:3|unique:study_types,name',
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'error' => 'Error de validación',
                'messages' => $validator->errors(),
            ], 422); // Código de estado 422: Entidad no procesable
        }
        $studyType = new StudyType();
        $studyType->name            = $request->name;
        $studyType->createdby       = Auth::user()->id;
        $studyType->lastupdatedby   = Auth::user()->id;
        $studyType->save();

        return response()->json([
            "success" => true,
            "studyType" => $studyType->id,
            "msg" => "Created successfully"
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(StudyType $studytype)
    {
        $studyType = StudyType::Where('is_deleted',false)->Where('id',$studytype->id)->first();

        if (!$studyType) {
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], 404);
        } else {
            // El registro no está vacío, devolver los recursos
            return StudyTypeResource::collection(collect([$studyType]));
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        $studyType = StudyType::findorfail($request->studytype);
        $validator = Validator::make($request->all(), [
            'name'          => 'required|string|max:255|min:3|unique:study_types,name'.$studyType->id,
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'error' => 'Error de validación',
                'messages' => $validator->errors(),
            ], 422); // Código de estado 422: Entidad no procesable
        }
        $studyType->name            = $request->name;
        $studyType->lastupdatedby   = Auth::user()->id;
        $studyType->save();

        return response()->json([
            "success" => true,
            "studyType" => $studyType->id,
            "msg" => "Update successfully"
        ], 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        $studyType = StudyType::findorfail($request->studytype);
        $studyType->is_deleted = true;
        $studyType->save();

        return response()->json([
            "success" => true,
            "studyType" => $studyType->id,
            "msg" => "Deleted successfully"
        ], 200);
    }
}
