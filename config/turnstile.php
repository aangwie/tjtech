<?php

return [
    // Jangan sediakan default test key di produksi; isi lewat database/.env.
    'site_key' => env('TURNSTILE_SITE_KEY', ''),
    'secret_key' => env('TURNSTILE_SECRET_KEY', ''),
];
