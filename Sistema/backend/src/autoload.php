<?php
declare(strict_types=1);

spl_autoload_register(static function (string $classe): void {
    $prefixo = 'Portaria\\';
    $tamanhoPrefixo = strlen($prefixo);

    if (strncmp($prefixo, $classe, $tamanhoPrefixo) !== 0) {
        return;
    }

    $classeRelativa = substr($classe, $tamanhoPrefixo);
    $partes = explode('\\', $classeRelativa);

    // Mantém compatibilidade com a pasta src/config/ em minúsculas
    if (isset($partes[0]) && strtolower($partes[0]) === 'config') {
        $partes[0] = 'config';
    }

    $arquivo = __DIR__ . DIRECTORY_SEPARATOR . implode(DIRECTORY_SEPARATOR, $partes) . '.php';

    if (is_file($arquivo)) {
        require_once $arquivo;
    }
});