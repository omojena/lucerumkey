<?php

use App\Models\Compound;
use App\Models\Dosage;
use App\Models\Study;
use Illuminate\Support\Facades\Auth;

$study_ids = Study::where('is_deleted', false)
    ->where('ownercompany', Auth::user()->company_id)
    ->pluck('id');

    $list_name = [];
    $unique_elements = [];

    foreach ($study_ids as $study_id) {
        $list_compounds_ids = Dosage::where('is_deleted', false)
            ->where('ownercompany', Auth::user()->company_id)
            ->where('study_id', $study_id)
            ->pluck('compound_id');

        foreach ($list_compounds_ids as $compound_id) {
            $compound = Compound::where('is_deleted', false)
                ->where('ownercompany', Auth::user()->company_id)
                ->where('id', $compound_id)
                ->first();

            $element = [
                'study_id' => $study_id,
                //'compound_id' => $compound_id,
                'compound_name' => $compound->name
            ];

            $key = $study_id . '-' . $compound->name;

            if (!isset($unique_elements[$key])) {
                $unique_elements[$key] = true;
                $list_name[] = $element;
            }
        }
    }