<?php

return [
    'login_enabled' => (bool) env('OTP_LOGIN_ENABLED', true),
    'login_roles' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('OTP_LOGIN_ROLES', 'operator,admin')),
    ))),
];
