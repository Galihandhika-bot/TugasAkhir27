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

Broadcast::channel('channel.admin.bookings', function ($user) {
    return $user->role === 'admin' && $user->status === 'active';
});

Broadcast::channel('channel.admin.transactions', function ($user) {
    return $user->role === 'admin' && $user->status === 'active';
});

Broadcast::channel('channel.admin.tickets', function ($user) {
    // Super admin juga memantau halaman Check-in per cabang, jadi event
    // check-in/check-out harus sampai ke perangkat mereka juga.
    return in_array($user->role, ['admin', 'super_admin'], true) && $user->status === 'active';
});
