<?php

if (extension_loaded('intl')) {
    return;
}

spl_autoload_register(static function (string $class): void {
    if ($class === Illuminate\Support\Number::class) {
        require __DIR__.'/NumberWithoutIntl.php';
    }
}, prepend: true);
