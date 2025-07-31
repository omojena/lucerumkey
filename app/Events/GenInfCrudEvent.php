<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class GenInfCrudEvent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $operation;
    public $model;
    public $data;

    public function __construct($operation, $modelInstance)
    {
        $this->operation = strtoupper($operation); // CREATE, UPDATE, DELETE
        $this->model = class_basename($modelInstance); // Specie or Strain
        if($operation == 'DELETE'){
            $this->data = ["id" => $modelInstance->id];
        }else{
            $this->data = $modelInstance;
        }
    }

    public function broadcastOn()
    {
        return new Channel('genInf_channel');
    }

    public function broadcastWith(): array
    {
        return [
            'Operacion' => $this->operation,
            'Modelo'    => $this->model,
            'Data'      => $this->data,
        ];
    }
} 