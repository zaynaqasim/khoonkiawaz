<?php
// Copy this file to includes/config.php and fill in your own values.
// config.php is listed in .gitignore, so passwords never reach the repository.

return [
    'app_name' => 'KhoonKiAwaz',
    'app_url'  => 'http://localhost:8000',   // used to build links inside emails (no trailing slash)
    'env'      => 'local',                   // 'local' shows error details; use 'production' when deployed
    'timezone' => 'Asia/Karachi',

    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'khoonkiawaz',
        'user' => 'root',
        'pass' => '',
    ],

    // Only these email domains (and their subdomains) can register (FR-1).
    'allowed_email_domains' => ['nust.edu.pk', 'seecs.edu.pk'],

    // 'log'  = write emails to storage/mail.log (good for local testing and demos)
    // 'smtp' = send real email, e.g. Brevo (smtp-relay.brevo.com:587) or Gmail (smtp.gmail.com:587 with an app password)
    'mail' => [
        'driver'    => 'log',
        'from'      => 'no-reply@khoonkiawaz.pk',
        'from_name' => 'KhoonKiAwaz',
        'host'      => 'smtp-relay.brevo.com',
        'port'      => 587,
        'user'      => '',
        'pass'      => '',
    ],
];
