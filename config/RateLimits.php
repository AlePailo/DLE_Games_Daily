<?php declare(strict_types = 1);

return [
    'login_email_ip'            => ['limit' => 5,  'window' => 900],
    'login_ip'                  => ['limit' => 20, 'window' => 900],
    'login_email'               => ['limit' => 30, 'window' => 3600],
    'forgot_ip'                 => ['limit' => 5, 'window' => 900],
    'forgot_email'              => ['limit' => 3, 'window' => 3600],
    'reset_ip'                  => ['limit' => 10, 'window' => 900],
    'change_password_user'      => ['limit' => 5, 'window' => 900],
    'register_ip'               => ['limit' => 5, 'window' => 3600],
    'username_check_ip'         => ['limit' => 60, 'window' => 60],
    'resend_verification_ip'    => ['limit' => 5, 'window' => 900],
    'friend_search'             => ['limit' => 30, 'window' => 60],
    'friend_request'            => ['limit' => 20, 'window' => 3600]
];