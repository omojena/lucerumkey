<?php

namespace App\Listeners;

use App\Events\CreateAnalysisEvent;
use App\Models\Analysis;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class CreateAnalysisListener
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
    public function handle(CreateAnalysisEvent $event): void
    {
        Analysis::create([
            'request_id'     => $event->data['request_id'],
            'state'          => 'Draft',
            'createdby'      => $event->data['createdby'],
            'ownercompany'   => $event->data['ownercompany'],
            'lastupdatedby'  => $event->data['lastupdatedby'],             
        ]);
    }
}
