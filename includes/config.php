<?php
/**
 * App config: Twilio and optional dev OTP bypass.
 * Copy to config.local.php and set values (add config.local.php to .gitignore).
 */
$config = [
    'twilio_sid' => 'ACxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx',
    'twilio_token' => 'your_auth_token',
    'twilio_from' => '+233257900054',
    'dev_otp_bypass' => true,
    'dev_otp_code' => '123456',
];

if (is_file(__DIR__ . '/config.local.php')) {
    $config = array_merge($config, require __DIR__ . '/config.local.php');
}
$GLOBALS['config'] = $config;

