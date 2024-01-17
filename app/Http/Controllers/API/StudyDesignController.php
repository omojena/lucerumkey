<?php

namespace App\Http\Controllers\API;
use  App\Http\Controllers\Controller;

use App\Models\StudyDesign;
use App\Http\Requests\StoreStudyDesignRequest;
use App\Http\Requests\UpdateStudyDesignRequest;

class StudyDesignController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreStudyDesignRequest $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(StudyDesign $studyDesign)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateStudyDesignRequest $request, StudyDesign $studyDesign)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(StudyDesign $studyDesign)
    {
        //
    }
}
