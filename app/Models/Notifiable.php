<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use Illuminate\Notifications\Notifiable as NotifiableTrait;

class Notifiable
{
    use NotifiableTrait;

    protected $email;

    public function __construct($email)
    {
        $this->email = $email;
    }

    // Este método retorna el correo electrónico que se usará para la notificación
    public function routeNotificationForMail()
    {
        return $this->email;
    }
}