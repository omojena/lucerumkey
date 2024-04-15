<?php

namespace App\Http\Controllers;

use App\Models\TargetActivity;
use App\Http\Requests\StoreTargetActivityRequest;
use App\Http\Requests\UpdateTargetActivityRequest;
use Illuminate\Http\Request;

class TargetActivityController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $targetActivity = TargetActivity::all();
        return $targetActivity;
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $targetActivity = new TargetActivity();
        $targetActivity->target_activity = $request->target_activity;
        $targetActivity->save();
        return response()->json([
            "menssage" => "ok"
        ],201);
    }

    /**
     * Display the specified resource.
     */
    public function show(TargetActivity $targetActivity)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateTargetActivityRequest $request, TargetActivity $targetActivity)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(TargetActivity $targetActivity)
    {
        //
    }
}
