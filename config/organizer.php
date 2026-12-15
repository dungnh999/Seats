<?php

// Invalid enabled values fail closed rather than silently disabling the gate.
return [
    'enabled' => filter_var(env('ORGANIZER_PROTECTION_ENABLED', false), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) !== false,
    'credentials_file' => env('ORGANIZER_CREDENTIALS_FILE', '/run/seats-organizer.json'),
];
