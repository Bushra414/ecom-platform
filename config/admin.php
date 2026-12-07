<?php

return [
    'mfa_enabled' => (bool) env('ADMIN_MFA_ENABLED', false),
    'mfa_issuer' => env('APP_NAME', 'Shaabyati'),
];
