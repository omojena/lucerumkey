<?php

namespace App\Console\Commands;

use App\Http\Controllers\LockedConstroller;
use App\Models\Study;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Artisan;
use Tymon\JWTAuth\Facades\JWTAuth;

use Illuminate\Support\Facades\Input;

class MyCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'MyCommand';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Este comando ejecutara una peticion get dentro de 10minutos habilitando todos los studios bloqueados ';

    /**
     * Execute the console command.
     */
    public function handle()
    {
       $studies = Study::all(); // Obtener todos los estudios
        $time = Carbon::now(); // Obtener el tiempo actual

        foreach ($studies as $study) {
            $lockedMoment = Carbon::parse($study->lockedmoment);
            $min = $time->diffInMinutes($lockedMoment);

            // Desbloquear si está bloqueado y han pasado más de 10 minutos
            if ($study->locked && $min > 10) {
                $study->locked = false; // Desbloquear
                $study->lockedmoment = null;
                $study->save(); // Guardar el cambio
                $this->info("Unlocked study ID: {$study->id}"); // Mensaje de éxito
            }
        }
        $this->info('Finished unlocking studies.');       
    }
}
