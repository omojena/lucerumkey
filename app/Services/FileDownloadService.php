<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FileDownloadService
{
    /**
     * Descargar un archivo desde el disco configurado.
     *
     * @param string $disk  Disco configurado en config/filesystems.php (ej: 'public', 's3')
     * @param string $path  Ruta relativa al archivo (ej: 'Reports/file.pdf')
     * @param string|null $downloadName Nombre opcional para descargar (si es distinto al original)
     * @return \Symfony\Component\HttpFoundation\StreamedResponse|\Illuminate\Http\JsonResponse
     */
    public function downloadFile(string $filepath, ?string $downloadName = null)
    {
         try {
            if (!Storage::disk('s3')->exists($filepath)) {
                return response()->json([
                    'success' => false,
                    'message' => 'The file does not exist in S3.'
                ], 404);
            }

            $downloadName = $downloadName ?? basename($filepath);

            return Storage::disk('s3')->download($filepath, $downloadName);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error downloading file from S3.',
                'error'   => $e->getMessage()
            ], 500);
        }
    }
}
