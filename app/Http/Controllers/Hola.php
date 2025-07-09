<?php

namespace App\Http\Controllers;

use App\Events\Hola as EventsHola;
use App\Events\HolaMundoEvent;
use Illuminate\Http\Request;

class Hola extends Controller
{
    public function sendTestEvent()
    {
        broadcast(new HolaMundoEvent('Hola mundo'))->toOthers();
        return response()->json(['message' => 'Evento enviado']);
    }
}
