<?php

namespace App\Http\Controllers;

use App\Models\FileTest;
use App\Models\EEG;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class FileTestController extends Controller
{
    /**
     * UpLoad files Dicoms
     */
    public function upLoad_file_eegId(Request $request)
    {
        
        $existingFile = FileTest::where('eeg_id', $request->eegid)->first();

        $eeg = EEG::findOrFail($request->eegid);

        if ($existingFile) {
            // El registro existe
            // Borra el archivo existente
            Storage::delete('public/' . $existingFile->path);
            
            // Actualiza los datos del registro existente
            $existingFile->file = $request->file('file')->getClientOriginalName();
            $existingFile->path = $request->file('file')->storeAs('Files', $existingFile->file, 'public');
            $eeg->filepath = $existingFile->path;
            $existingFile->save();
            $eeg->save();
            
            return response()->json(["msg" => "El archivo existente ha sido actualizado"]);
        } else {
            // El registro no existe, crea uno nuevo
            $newFile = new FileTest();
            $newFile->eeg_id = $request->eegid;
            $newFile->file   = $request->file('file')->getClientOriginalName();
            $newFile->path   = $request->file('file')->storeAs('Files', $newFile->file, 'public');
                        
            $eeg->filepath = $newFile->path;
            $eeg->save();
            $newFile->save();
            
            return response()->json(['path' => $newFile->file, "msg" => "Archivo subido correctamente"]);
        }    
    }

    /**
     * Download Dicoms
     */
    public function download(Request $request)
    {
        $tps = FileTest::Where('study_id',$request->id)->first();
        //$tps = FileTest::Where('study_id',$request->id)->get();
        
        if($tps)
        {
            $pathToFile = Storage::path('public/Files/' . $tps->file);
            $fileSize = Storage::disk('public')->size('Files/' . $tps->file);
            $headers = [
                'Content-Type' => 'application/json',
                'file_name' => 'attachment; filename="' . $tps->file . '"',
                'file_size' => $fileSize * 8,                
            ];
            
            return response()->download($pathToFile, $tps->file,$headers);
        }

    }
        
}
