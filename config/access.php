<?php

return [
    'master_emails' => array_values(array_filter(array_map(
        static fn (string $email): string => strtolower(trim($email)),
        explode(',', (string) env('MASTER_EMAILS', ''))
    ))),
];
