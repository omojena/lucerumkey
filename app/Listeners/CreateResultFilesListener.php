<?php

namespace App\Listeners;

use App\Events\CreateResultFilesEvent;
use App\Models\ResultFiles;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class CreateResultFilesListener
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
    public function handle(CreateResultFilesEvent $event): void
    {
        ResultFiles::create([
            'study_id'          => $event->data['studyid'],
            'analysis_id'       => $event->data['analysisid'],
            'studyversion'      => 0,
            'filepath'          => 'null',
            'createdby'         => $event->data['createdby'],
            'lastupdatedby'     => $event->data['lastupdatedby'],
            'ownercompany'      => $event->data['ownercompany']
        ]);
    }
}
