<?php
declare(strict_types=1);

namespace Portaria\Config;

use RuntimeException;

final class EnvLoader
{
    public static function carregar(string $caminhoArquivo): void
    {
        if (!is_file($caminhoArquivo)) {
            throw new RuntimeException("Arquivo .env não encontrado em: {$caminhoArquivo}");
        }

        $linhas = file($caminhoArquivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($linhas === false) {
            throw new RuntimeException('Falha ao ler o arquivo .env.');
        }

        foreach ($linhas as $linha) {
            $linha = trim($linha);
            if ($linha === '' || str_starts_with($linha, '#')) {
                continue;
            }

            if (!str_contains($linha, '=')) {
                continue;
            }

            [$chave, $valor] = explode('=', $linha, 2);
            $chave = trim($chave);
            $valor = trim($valor);

            if (
                (str_starts_with($valor, '"') && str_ends_with($valor, '"')) ||
                (str_starts_with($valor, "'") && str_ends_with($valor, "'"))
            ) {
                $valor = substr($valor, 1, -1);
            }

            if (getenv($chave) === false) {
                putenv("{$chave}={$valor}");
                $_ENV[$chave] = $valor;
                $_SERVER[$chave] = $valor;
            }
        }
    }
}