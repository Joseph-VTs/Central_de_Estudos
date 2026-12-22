<?php
declare(strict_types=1);

namespace Portaria\Validation;

use InvalidArgumentException;

final class PessoaValidator
{
    public static function validarNome(string $nome): string
    {
        $limpo = trim(preg_replace('/\s+/u', ' ', $nome) ?? '');
        if ($limpo === '' || mb_strlen($limpo) < 3 || mb_strlen($limpo) > 150) {
            throw new InvalidArgumentException('Nome completo deve ter entre 3 e 150 caracteres.');
        }

        // Aceita letras (incluindo acentos), espaço, hífen e apóstrofo; bloqueia números e símbolos
        if (!preg_match('/^[\p{L}\s\'\-]+$/u', $limpo)) {
            throw new InvalidArgumentException('Nome completo não pode conter números ou símbolos.');
        }

        return $limpo;
    }

    public static function normalizarDocumento(string $tipo, string $numero): string
    {
        $tipoUpper = strtoupper(trim($tipo));
        $digitos = preg_replace('/[^0-9A-Za-z]/', '', strtoupper(trim($numero))) ?? '';

        return match ($tipoUpper) {
            'CPF'  => self::validarCpf(preg_replace('/\D/', '', $digitos) ?? ''),
            'CNH'  => self::validarCnh(preg_replace('/\D/', '', $digitos) ?? ''),
            'RG'   => self::validarRg($digitos),
            default => throw new InvalidArgumentException('Tipo de documento inválido.'),
        };
    }

    private static function validarCpf(string $cpf): string
    {
        if (strlen($cpf) !== 11 || preg_match('/^(\d)\1{10}$/', $cpf)) {
            throw new InvalidArgumentException('CPF inválido.');
        }

        for ($t = 9; $t < 11; $t++) {
            $soma = 0;
            for ($i = 0; $i < $t; $i++) {
                $soma += (int) $cpf[$i] * (($t + 1) - $i);
            }
            $digito = ((10 * $soma) % 11) % 10;
            if ((int) $cpf[$t] !== $digito) {
                throw new InvalidArgumentException('CPF inválido.');
            }
        }

        return $cpf;
    }

    private static function validarCnh(string $cnh): string
    {
        if (strlen($cnh) !== 11 || preg_match('/^(\d)\1{10}$/', $cnh)) {
            throw new InvalidArgumentException('CNH inválida.');
        }

        $soma = 0;
        for ($i = 0, $peso = 9; $i < 9; $i++, $peso--) {
            $soma += (int) $cnh[$i] * $peso;
        }

        $dsc = 0;
        $dv1 = $soma % 11;
        if ($dv1 >= 10) {
            $dv1 = 0;
            $dsc = 2;
        }

        $soma2 = 0;
        for ($i = 0, $peso = 1; $i < 9; $i++, $peso++) {
            $soma2 += (int) $cnh[$i] * $peso;
        }

        $dv2 = ($soma2 - $dsc) % 11;
        if ($dv2 < 0) {
            $dv2 += 11;
        }
        if ($dv2 >= 10) {
            $dv2 = 0;
        }

        if ((int) $cnh[9] !== $dv1 || (int) $cnh[10] !== $dv2) {
            throw new InvalidArgumentException('CNH inválida.');
        }

        return $cnh;
    }

    private static function validarRg(string $rg): string
    {
        // RG varia por UF; valida formato mínimo/máximo e evita entradas vazias ou repetidas
        if (strlen($rg) < 5 || strlen($rg) > 20 || preg_match('/^(.)\1+$/', $rg)) {
            throw new InvalidArgumentException('RG inválido.');
        }

        return $rg;
    }
}