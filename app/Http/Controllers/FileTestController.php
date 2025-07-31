<?php

namespace App\Http\Controllers;

use App\Models\FileTest;
use App\Models\EEG;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Traits\PaginationTrait;

class FileTestController extends Controller
{
    use PaginationTrait;
    /**
     * UpLoad files eegID
     */

    public function upLoad_file_eegId(Request $request)
    {
        $fileName = $request->file('file')->getClientOriginalName();
        $existingFile = FileTest::where('eeg_id', $request->eegid)->first();
        $eeg = EEG::findOrFail($request->eegid);
    
        if ($existingFile) {
            // Si existe un archivo, lo eliminamos
            Storage::delete('public/' . $existingFile->path);
            $existingFile->delete();
        }        
        $newFile = new FileTest();
        $newFile->eeg_id = $request->eegid;
        $newFile->file = $fileName;
        $newFile->path = $request->file('file')->storeAs('FilesEEG', $fileName, 'public');    
        $eeg->filepath = $newFile->path;
    
        // Guardamos tanto el nuevo archivo como el EEG
        $newFile->save();
        $eeg->save();
    
        return response()->json([
            "success" => true,
            'path' => $newFile->file, 
            "message" => "file upload successfully"]);
    }

    /**
     * Download eegId
     */
    public function download_file_eegId($eegid)
    {
        $tps = FileTest::where('eeg_id', $eegid)->first();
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
