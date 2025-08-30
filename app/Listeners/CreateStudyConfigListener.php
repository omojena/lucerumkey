<?php

namespace App\Listeners;

use App\Events\CreateStudyConfigEvent;
use App\Models\StudyConfig;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\DB;

class CreateStudyConfigListener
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
    
    public function handle(CreateStudyConfigEvent $event)
    {
        // Crea un nuevo registro en la tabla StudyConfig
        StudyConfig::create([
            'study_id'              => $event->data['study_id'],
            'investigationtype_id'  => null,
            'extraconfig'           => null,
            'ownercompany'          => $event->data['ownercompany'],
            'createdby'             => $event->data['createdby'],
            'lastupdatedby'         => $event->data['lastupdatedby'],
        ]);
    }
    
}
