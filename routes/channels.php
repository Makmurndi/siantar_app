<?php

use Illuminate\Support\Facades\Broadcast;

// Private channel milik masing-masing pengguna (Customer/Driver/Admin).
Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (string) $user->id === (string) $id;
});

// Channel khusus dashboard Admin.
Broadcast::channel('admins', function ($user) {
    return (string) $user->role === 'admin';
});
