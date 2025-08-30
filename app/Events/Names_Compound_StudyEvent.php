<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class Names_Compound_StudyEvent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $operation;
    public $model;
    public $data;

    public function __construct($operation, $modelInstance, $data)
    {
        $this->operation = strtoupper($operation); // CREATE, UPDATE, DELETE
        $this->model = class_basename(get_class($modelInstance)); // Ej: "Studies" 
        $this->data =  $data;
    }

    public function broadcastOn()
    {
        return [
            new Channel('studychannel'),
        ];
    }
    public function broadcastWith(): array
    {
        return [
            'operation' => $this->operation,
            'model'     => $this->model,
            'data'      => $this->data,
        ];
    }
}
