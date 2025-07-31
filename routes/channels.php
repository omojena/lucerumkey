<?php

use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Here you may register all of the event broadcasting channels that your
| application supports. The given channel authorization callbacks are
| used to check if an authenticated user can listen to the channel.
|
*/

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('studychannel', function ($user) {
    return $user !== null;
});

Broadcast::channel('company', function ($company) {
    return true;
});
Broadcast::channel('compound_class', function ($compound_class) {
    return true;
});
Broadcast::channel('compound_sub_class', function ($compound_sub_class) {
    return true;
});
Broadcast::channel('compound', function ($compound) {
    return true;
});

Broadcast::channel('genInf_channel', function () {
    return true;
});