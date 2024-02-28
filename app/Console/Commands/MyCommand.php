<?php

namespace App\Console\Commands;

use App\Http\Controllers\LockedConstroller;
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
        $studyController = new LockedConstroller();
        $studyController->unlockedStudy();
        //$this->call('GET', '/unlocked_study');    
    }
}
