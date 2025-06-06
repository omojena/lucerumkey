<?php

namespace App\Http\Controllers;

use App\Models\StudyPetition;
use App\Http\Requests\StoreStudyPetitionRequest;
use App\Http\Requests\UpdateStudyPetitionRequest;
use App\Http\Resources\StudyPetitionResource;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class StudyPetitionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        if(Auth::user()->role == 4){
            $studyPetition = StudyPetition::where('is_deleted',false)->get();
            if($studyPetition->isEmpty()){
                return response()->json([ 
                    "success" => false,
                    'message' => 'This model is Empty'
                ], Response::HTTP_NO_CONTENT);
            } else {
                return StudyPetitionResource::collection($studyPetition);
            }
        } else {
            $studyPetition = StudyPetition::where('is_deleted',false)->where('ownercompany',Auth::user()->company_id)->get();
            if($studyPetition->isEmpty()){
                return response()->json([ 
                    "success" => false,
                    'message' => 'This model is Empty'
                ], Response::HTTP_NO_CONTENT);
            } else {
                return StudyPetitionResource::collection($studyPetition);
            }
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'status'            => ['nullable','in:"Pendant","Processing","Completed","Rejected","Draft"'],
                'valid'             =>  'required|boolean|min:1|max:255',
                'name'              => ['required','string','min:1','max:255',
                                        /*aqui la validacion es para que los nombres sean unicos para un mismo id del studio o sea para un mismo estudio 
                                        no se puede repetir ese nombre*/
                                            Rule::unique('study_petitions')->where(function ($query) use ($request) {
                                                return $query->where('ownercompany', Auth()->user()->company_id)->where('is_deleted', false); 
                                        }),
                                    ],
            ]);
        
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], Response::HTTP_UNPROCESSABLE_ENTITY); // Código de estado 422: Entidad no procesable
            } else {
                $studyPetition = new StudyPetition();
                $studyPetition->name            = $request->name;
                $studyPetition->status          = $request->status;
                $studyPetition->valid           = $request->valid;
                $studyPetition->createdby       = Auth()->user()->id;
                $studyPetition->lastupdatedby   = Auth()->user()->id;
                $studyPetition->ownercompany    = Auth()->user()->company_id;
                $studyPetition->save();
    
                return response()->json([
                    "success"   => true,
                    "studyPetition" => $studyPetition->id,
                    "message"   => "Created successfully"
                ], Response::HTTP_CREATED);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (ModelNotFoundException $e){
            return response()->json([
                'success' => false,
                'message' => 'studyPetition not found.'
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'An error occurred while upload the file: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR); // Código de estado 500
        }  
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request)
    {
        try {
            if(Auth::user()->role == 4){
                $studyPetition = StudyPetition::where('is_deleted',false)->where('id',$request->study_petition)->get();
                if($studyPetition->isEmpty()){
                    return response()->json([ 
                        "success" => false,
                        'message' => 'This model is Empty'
                    ], Response::HTTP_NO_CONTENT);
                } else {
                    return StudyPetitionResource::collection($studyPetition);
                }
            } else {
                $studyPetition = StudyPetition::where('is_deleted',false)->where('ownercompany',Auth::user()->company_id)->
                                        where('id',$request->study_petition)->get();
                if($studyPetition->isEmpty()){
                    return response()->json([ 
                        "success" => false,
                        'message' => 'This model is Empty'
                    ], Response::HTTP_NO_CONTENT);
                } else {
                    return StudyPetitionResource::collection($studyPetition);
                }
            }
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        try {
            $studyPetition = StudyPetition::where('is_deleted',false)->where('id',$request->study_petition)->first();
            $validator = Validator::make($request->all(), [
                'status'            => ['nullable','in:"Pendant","Processing","Completed","Rejected","Draft"'],
                'valid'             =>  'required|boolean',
                'name'              => ['required','string','min:1','max:255',
                                        /*aqui la validacion es para que los nombres sean unicos para un mismo id del studio o sea para un mismo estudio 
                                        no se puede repetir ese nombre*/
                                            Rule::unique('study_petitions')->where(function ($query) use ($request) {
                                                return $query->where('ownercompany', Auth()->user()->company_id)->where('is_deleted', false); 
                                        }),
                                    ],            
            ]);
        
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], Response::HTTP_UNPROCESSABLE_ENTITY); // Código de estado 422: Entidad no procesable
            } else {
                $studyPetition->name            = $request->name;
                $studyPetition->status          = $request->status;
                $studyPetition->valid           = $request->valid;
                $studyPetition->createdby       = Auth()->user()->id;
                $studyPetition->lastupdatedby   = Auth()->user()->id;
                $studyPetition->ownercompany    = Auth()->user()->company_id;
                $studyPetition->save();
    
                return response()->json([
                    "success"   => true,
                    "studyPetition" => $studyPetition->id,
                    "message"   => "Updated successfully"
                ], Response::HTTP_CREATED);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (ModelNotFoundException $e){
            return response()->json([
                'success' => false,
                'message' => 'studyPetition not found.'
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'An error occurred while upload the file: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR); // Código de estado 500
        }  
    }
    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {        
        try {
            $studyPetition = StudyPetition::findorfail($request->study_petition);
            $studyPetition->is_deleted = true;              
            $studyPetition->save();
            
            return response()->json([
                "success" => true,
                "studyPetition" => $studyPetition->id,
                "message" => "Deleted successfully"
            ], Response::HTTP_NO_CONTENT);
        } catch (\Throwable $th) {
            throw $th;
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
    
}
