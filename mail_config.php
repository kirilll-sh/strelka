<?php

return [
    // Gmail IMAP
    'imap_host' => 'imap.gmail.com',
    'imap_port' => 993,
    'imap_flags' => '/imap/ssl',
    'imap_mailbox' => 'INBOX',

    // Укажите ваш Gmail и App Password (16 символов)
    'imap_user' => '',
    'imap_password' => '',

    // Фильтры для поиска чеков (опционально)
    // Обычно достаточно оставить оба пустыми, так как payload проверяется в теле письма.
    'receipt_from' => '',
    'receipt_subject' => ''
];
