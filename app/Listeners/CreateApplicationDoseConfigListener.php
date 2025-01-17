<?php

namespace App\Listeners;

use App\Events\CreateApplicationDoseConfigEvent;
use App\Models\DoseConfig;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\DB;

class CreateApplicationDoseConfigListener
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
    public function handle(CreateApplicationDoseConfigEvent $event)
    {
        DoseConfig::create([
            'study_id'          => $event->data['study_id'],
            'study_config_id'   => $event->data['study_config_id'],
            'general_species_id'=> null,
            'general_strain_id' => null, 
            'age'               => 0,
            'ageunit'           => null,
            'eeguploadtype'   => null,
            'ownercompany'      => $event->data['ownercompany'],
            'createdby'         => $event->data['createdby'],
            'lastupdatedby'     => $event->data['lastupdatedby'],
        
        ]);

    }
}
