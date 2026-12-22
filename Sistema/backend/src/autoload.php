<?php
declare(strict_types=1);

spl_autoload_register(static function (string $classe): void {
    $prefixo = 'Sistema\\';
    $tamanhoPrefixo = strlen($prefixo);

    if (strncmp($prefixo, $classe, $tamanhoPrefixo) !== 0) {
        return;
    }

    $classeRelativa = substr($classe, $tamanhoPrefixo);
    $caminhoBase = __DIR__ . DIRECTORY_SEPARATOR;
    $arquivo = $caminhoBase . str_replace('\\', DIRECTORY_SEPARATOR, $classeRelativa) . '.php';

    if (is_file($arquivo)) {
        require_once $arquivo;
    }
});