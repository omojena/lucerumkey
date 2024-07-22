<?php

namespace App\Http\Controllers;

use App\Models\Log;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests; 


    public function logs($id, $op, $message, $route){
        Log::create([
                'route' => $route,
                'operation' => $op,
                'entity_id' => $id,
                'message' => $message,
        ]);
    }
}

/*
  $routeName = explode('/', request()->url());
  $routeName = implode('/', array_slice($routeName, 0, -1));
  $routeName = basename($routeName);        
 */