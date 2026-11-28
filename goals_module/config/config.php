<?php
// Step 3: database settings. XAMPP defaults: user "root", empty password.
// Environment variables override these (used for testing); change them here for your PC.
return [
    'db_host' => getenv('HF_DB_HOST') ?: '127.0.0.1',
    'db_name' => getenv('HF_DB_NAME') ?: 'healthfitness',
    'db_user' => getenv('HF_DB_USER') ?: 'root',
    'db_pass' => getenv('HF_DB_PASS') !== false ? getenv('HF_DB_PASS') : '',
];
