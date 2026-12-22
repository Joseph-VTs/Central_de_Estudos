<?php
declare(strict_types=1);

namespace Portaria\Validation;

use InvalidArgumentException;

final class PlacaValidator
{
    /**
     * Normaliza a placa (remove traços/espaços) e devolve tipo e placa limpa.
     *
     * @return array{placa: string, tipo_placa: 'MERCOSUL'|'ANTIGA'}
     */
    public static function normalizar(string $placa): array
    {
        $limpa = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $placa) ?? '');

        if (preg_match('/^[A-Z]{3}[0-9][A-Z][0-9]{2}$/', $limpa)) {
            return ['placa' => $limpa, 'tipo_placa' => 'MERCOSUL'];
        }

        if (preg_match('/^[A-Z]{3}[0-9]{4}$/', $limpa)) {
            return ['placa' => $limpa, 'tipo_placa' => 'ANTIGA'];
        }

        throw new InvalidArgumentException('Placa inválida. Use o padrão Mercosul (ABC1D23) ou Antigo (ABC1234).');
    }
}