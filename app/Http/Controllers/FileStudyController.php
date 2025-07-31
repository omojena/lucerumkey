<?php

namespace App\Http\Controllers;

use App\Models\FileStudy;
use App\Models\Study;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Traits\PaginationTrait;

class FileStudyController extends Controller
{
    use PaginationTrait;
    /**
     * Upload a file to study
     */
    public function upLoad_file_studyId(Request $request)
    {
        $existingFile = FileStudy::where('study_id', $request->study)->where('file', $request->file('file')->getClientOriginalName())->first();
        $study = Study::find($request->study);

        if ($existingFile) {
            // El registro existe
            // Borra el archivo existente
            Storage::delete('public/' . $existingFile->path);
            
            // Actualiza los datos del registro existente
            $existingFile->file = $request->file('file')->getClientOriginalName();
            $newFilePath = $request->file('file')->storeAs('FilesStudy', $existingFile->file, 'public');
            $existingFile->path = $newFilePath;
            $existingFile->filesize     = Storage::disk('public')->size($existingFile->filepath);
            $fullFilePath = storage_path('app/public/' . $newFilePath);
            $existingFile->save();
            // Se le pasa aqui la url completa donde se guarda el fichero subido */
            $study->batchfileaddress = $fullFilePath;
            $study->save();
            
            
            return response()->json(["msg" => "El archivo existente ha sido actualizado"]);
        } else {
            // El registro no existe, crea uno nuevo */
            $newFile = new FileStudy();
            $newFile->study_id  = $request->study;
            $newFile->file      = $request->file('file')->getClientOriginalName();
            $newFilePath        = $request->file('file')->storeAs('FilesStudy', $newFile->file, 'public');
            $newFile->path      = $newFilePath;
            $newFile->filesize  = Storage::disk('public')->size($newFile->filepath);
            $fullFilePath = storage_path('app/public/' . $newFilePath);
            $newFile->save();
            // Se le pasa aqui la url completa donde se guarda el fichero subido */
            $study->batchfileaddress = $fullFilePath;
            $study->save();
            
            return response()->json(['path' => $newFile->file, "msg" => "Archivo subido correctamente"]);
        }    
    }

    /**
     * Download Dicoms
     */
    public function download_file_study(Request $request)
    {
        $tps = FileStudy::where('study_id', $request->study)->where('file',$request->file)->first();
                        
        if($tps)
        {
            $pathToFile = Storage::path('public/FilesStudy/' . $tps->file);
            $fileSize = Storage::disk('public')->size('FilesStudy/' . $tps->file);
            $headers = [
                'Content-Type' => 'application/json',
                'file_name' => 'attachment; filename="' . $tps->file . '"',
                'file_size' => $fileSize * 8,                
            ];
            
            return response()->download($pathToFile, $tps->file,$headers);
        }
    }
}

