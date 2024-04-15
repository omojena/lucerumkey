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
        
        $existingFile = FileTest::where('eeg_id', $request->eegid)->where('file', $request->file('file')->getClientOriginalName())->first();

        $eeg = EEG::findOrFail($request->eegid);

        if ($existingFile) {
            // El registro existe
            // Borra el archivo existente
            Storage::delete('public/' . $existingFile->path);
            
            // Actualiza los datos del registro existente
            $existingFile->file = $request->file('file')->getClientOriginalName();
            $existingFile->path = $request->file('file')->storeAs('FilesEEG', $existingFile->file, 'public');
            $eeg->filepath = $existingFile->path;
            $existingFile->save();
            $eeg->save();
            
            return response()->json(["msg" => "El archivo existente ha sido actualizado"]);
        } else {
            // El registro no existe, crea uno nuevo
            $newFile = new FileTest();
            $newFile->eeg_id = $request->eegid;
            $newFile->file   = $request->file('file')->getClientOriginalName();
            $newFile->path   = $request->file('file')->storeAs('FilesEEG', $newFile->file, 'public');
                        
            $eeg->filepath = $newFile->path;
            $eeg->save();
            $newFile->save();
            
            return response()->json(['path' => $newFile->file, "msg" => "Archivo subido correctamente"]);
        }    
    }

    /**
     * Download Dicoms
     */
    public function download_file_eegId(Request $request)
    {
        $tps = FileTest::where('eeg_id', $request->eegid)->where('file',$request->file)->first();
                
        if($tps)
        {
            $pathToFile = Storage::path('public/FilesEEG/' . $tps->file);
            $fileSize = Storage::disk('public')->size('FilesEEG/' . $tps->file);
            $headers = [
                'Content-Type' => 'application/json',
                'file_name' => 'attachment; filename="' . $tps->file . '"',
                'file_size' => $fileSize * 8,                
            ];
            
            return response()->download($pathToFile, $tps->file,$headers);
        }
    }   
        
}
