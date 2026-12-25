<?php

// No Composer needed.
foreach (['EmailVerifier', 'AlertParser', 'ImapMailbox', 'Gateway', 'Worker', 'Settings'] as $class) {
    if (is_file($file = __DIR__ . "/{$class}.php")) {
        require_once $file;
    }
}
