<?php

use Illuminate\Support\Facades\Broadcast;

// Any authenticated user can listen to entity channels (LAN-only app).
Broadcast::channel('entity.{endpoint}', fn ($user) => $user !== null);
