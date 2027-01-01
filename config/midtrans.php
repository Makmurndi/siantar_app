<?php

return [
    'server_key' => env('MIDTRANS_SERVER_KEY'),
    'production' => (bool) env('MIDTRANS_PRODUCTION', false),
];