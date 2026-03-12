<?php
echo 'PHP: ' . PHP_VERSION . '<br>';
echo 'INI: ' . php_ini_loaded_file() . '<br>';
echo 'imap ext: ' . (extension_loaded('imap') ? 'ON' : 'OFF') . '<br>';
echo 'imap_open: ' . (function_exists('imap_open') ? 'YES' : 'NO') . '<br>';
