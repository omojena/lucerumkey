<?php

namespace App\Listeners;

use App\Events\SpecieDelete;
use Carbon\Carbon;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class DeleteCascadeRelatedSpecies
{
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(SpecieDelete $event) {
        // Actualizar los subjects relacionados
        $subject = $event->specie->subject;

        // Verificar si hay un Subject relacionado antes de intentar actualizar
        if ($subject) {
            $subject->is_deleted = true;
            $subject->deleted_at = Carbon::now();
            $subject->save();
        }
    }
    
}
