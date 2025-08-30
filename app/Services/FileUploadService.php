<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class   FileUploadService
{
    /**
     * Sube un archivo a S3 con la validación de existencia previa.
     *
     * @param Request $request
     * @param string $folder Carpeta principal
     * @param string|int $id ID para subcarpeta
     * @return array
     */
    public function uploadFile(Request $request, string $folder, $id, $id_table): array
    {
        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $extension = $file->getClientOriginalExtension();
            $originalName = pathinfo($request->file('file')->getClientOriginalName(), PATHINFO_FILENAME). '.' . $extension;
            $fileName = $originalName .'_'. $id_table .'.' . $extension;
            $path = $folder . '/' . $id . '/' . $fileName;

            // Validar si ya existe en S3
            if (Storage::disk('s3')->exists($path)) {
                return [
                    'success' => false,
                    'message' => 'The file already exists in S3.',
                    'status'  => 409
                ];
            }
            // Subir el archivo
            $uploaded = Storage::disk('s3')->put($path, file_get_contents($file));
            if (!$uploaded) {
                return [
                    'success' => false,
                    'message' => 'The file could not be saved correctly to S3.',
                    'status'  => 500
                ];
            }
            return [
                'success'  => true,
                'message'  => 'File uploaded successfully.',
                'status'   => 200,
                'path'     => $path,
                'filename' => $originalName,
                'extension'=> $extension,
                'size'     => $file->getSize(),
                'url'      => Storage::disk('s3')->url($path)
            ];
        }
        return [
            'success' => false,
            'message' => 'No file provided.',
            'status'  => 400
        ];
    }   
    
    public function uploadFilelocal(Request $request, string $folder, $id, $id_table): array
    {
        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $extension = $file->getClientOriginalExtension();
            $originalName = pathinfo($request->file('file')->getClientOriginalName(), PATHINFO_FILENAME). '.' . $extension;
            $fileName = $originalName .'_'. $id_table .'.' . $extension;
            $path = $folder . '/' . $id . '/' . $fileName;

            // Validar si ya existe en S3
            if (Storage::disk('local')->exists($path)) {
                return [
                    'success' => false,
                    'message' => 'The file already exists in S3.',
                    'status'  => 409
                ];
            }
            // Subir el archivo
            $uploaded = Storage::disk('local')->put($path, file_get_contents($file));
            if (!$uploaded) {
                return [
                    'success' => false,
                    'message' => 'The file could not be saved correctly to S3.',
                    'status'  => 500
                ];
            }
            return [
                'success'  => true,
                'message'  => 'File uploaded successfully.',
                'status'   => 200,
                'path'     => $path,
                'filename' => $originalName,
                'extension'=> $extension,
                'size'     => $file->getSize(),
                'url'      => Storage::disk('s3')->url($path)
            ];
        }
        return [
            'success' => false,
            'message' => 'No file provided.',
            'status'  => 400
        ];
    }  

}