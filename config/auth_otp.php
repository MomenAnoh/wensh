<?php

return [
    'fixed_code' => env('OTP_FIXED_CODE', '123456'),
    'admin_fixed_code' => env('ADMIN_OTP_FIXED_CODE', '1234'),
    'expires_in' => 300,
    'max_attempts' => 5,
    'cooldown_seconds' => 60,
];
