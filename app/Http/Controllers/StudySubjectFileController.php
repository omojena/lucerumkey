<?php

namespace App\Http\Controllers;

use App\Models\StudySubjectFile;
use App\Http\Requests\StoreStudySubjectFileRequest;
use App\Http\Requests\UpdateStudySubjectFileRequest;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class StudySubjectFileController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try {
            $studysubject = StudySubjectFile::all();
            if ($studysubject->isEmpty()) {
                return response()->json([
                    "success" => false,
                    "message" => "This model is empty"
                ], Response::HTTP_OK);                
            }
            return $studysubject;
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(),[
                
            ]);

            $studysubject = new StudySubjectFile();
            $studysubject->study_id         = $request->study_id;
            $studysubject->file             = $request->file;
            $studysubject->path             = $request->path;
            $studysubject->createdby        = Auth()->user()->id;
            $studysubject->lastupdatedby    = Auth()->user()->id;
            $studysubject->ownercompany     = Auth()->user()->id;
            return response()->json([
                "success" => false,
                "message" => "Study Subject file created successfully"
            ], Response::HTTP_CREATED);

        } catch (\Throwable $th) {
            throw $th;

        } catch (Exception $e){
            return response()->json([
                "success" => false,
                "message" => "An error occurred" . $e->getMessage()
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(StudySubjectFile $studySubjectFile)
    {
        try {
            //code...
        } catch (\Throwable $th) {
            //throw $th;
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update( $request, StudySubjectFile $studySubjectFile)
    {
        try {
            //code...
        } catch (\Throwable $th) {
            //throw $th;
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(StudySubjectFile $studySubjectFile)
    {
        try {
            //code...
        } catch (\Throwable $th) {
            //throw $th;
        }
    }
}
