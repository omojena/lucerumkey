<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class RenameFileService
{
    /**
     * Renombra un archivo en S3 copiándolo a un nuevo nombre y borrando el anterior.
     *
     * @param  string  $oldPath   Ruta actual en S3 (ej: PetitionFiles/1/file_old.txt)
     * @param  string  $newPath   Nueva ruta/nombre en S3 (ej: PetitionFiles/1/file_new.txt)
     * @return bool
     */
    public function renameFile(string $oldPath, string $newPath): bool
    {
        try {
            // Verificar que el archivo exista
            if (!Storage::disk('s3')->exists($oldPath)) {
                return false;
            }

            // Copiar al nuevo nombre
            Storage::disk('s3')->copy($oldPath, $newPath);

            // Eliminar el viejo
            Storage::disk('s3')->delete($oldPath);

            return true;
        } catch (\Exception $e) {
            Log::error("Error renombrando archivo en S3: " . $e->getMessage());
            return false;
        }
    }
}