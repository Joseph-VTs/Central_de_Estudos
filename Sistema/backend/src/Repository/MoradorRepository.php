<?php
declare(strict_types=1);

namespace Portaria\Repository;

use InvalidArgumentException;
use PDO;

final class MoradorRepository
{
    public function __construct(private readonly PDO $pdo) {}

    /**
     * Busca moradores ativos com endereço (rua, bloco, lote, casa) e veículos.
     * Sempre filtra por condominio_id para evitar vazamento entre condomínios.
     */
    public function buscar(
        int $condominioId,
        ?string $nome = null,
        ?string $rua = null,
        ?string $blocoLote = null,
        ?string $numeroCasa = null,
        ?string $placa = null
    ): array {
        if ($condominioId <= 0) {
            throw new InvalidArgumentException('condominio_id inválido.');
        }

        $sql = "
            SELECT
                p.id AS pessoa_id,
                p.nome_completo,
                p.tipo_documento,
                p.numero_documento,
                p.telefone,
                p.bloqueado,
                mtv.tipo_vinculo,
                r.nome AS rua,
                t.bloco,
                t.numero_lote,
                t.possui_casa,
                t.numero_casa,
                GROUP_CONCAT(DISTINCT CONCAT(v.placa, ' (', v.tipo_placa, ' - ', v.modelo, ')') SEPARATOR ' | ') AS veiculos
            FROM pessoas p
            INNER JOIN morador_terreno_vinculos mtv
                ON mtv.pessoa_id = p.id
               AND mtv.ativo = 1
               AND mtv.data_fim IS NULL
            INNER JOIN terrenos t
                ON t.id = mtv.terreno_id
               AND t.ativo = 1
            INNER JOIN ruas r
                ON r.id = t.rua_id
               AND r.ativo = 1
            LEFT JOIN pessoa_veiculo_vinculos pvv
                ON pvv.pessoa_id = p.id
               AND pvv.ativo = 1
               AND pvv.data_fim IS NULL
            LEFT JOIN veiculos v
                ON v.id = pvv.veiculo_id
               AND v.bloqueado = 0
            WHERE p.condominio_id = :condominio_id
        ";

        $params = [':condominio_id' => $condominioId];

        if ($nome !== null && trim($nome) !== '') {
            $sql .= " AND p.nome_completo LIKE :nome";
            $params[':nome'] = '%' . $this->escaparLike(trim($nome)) . '%';
        }

        if ($rua !== null && trim($rua) !== '') {
            $sql .= " AND r.nome LIKE :rua";
            $params[':rua'] = '%' . $this->escaparLike(trim($rua)) . '%';
        }

        if ($blocoLote !== null && trim($blocoLote) !== '') {
            $normalizado = strtoupper(trim($blocoLote));
            if (str_contains($normalizado, '-')) {
                [$bloco, $lote] = array_map('trim', explode('-', $normalizado, 2));
                $sql .= " AND UPPER(t.bloco) = :bloco AND t.numero_lote = :lote";
                $params[':bloco'] = $bloco;
                $params[':lote'] = $lote;
            } else {
                $sql .= " AND UPPER(t.bloco) = :bloco";
                $params[':bloco'] = $normalizado;
            }
        }

        if ($numeroCasa !== null && trim($numeroCasa) !== '') {
            $sql .= " AND t.numero_casa = :numero_casa";
            $params[':numero_casa'] = trim($numeroCasa);
        }

        if ($placa !== null && trim($placa) !== '') {
            $placaLimpa = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $placa) ?? '');
            $sql .= " AND v.placa = :placa";
            $params[':placa'] = $placaLimpa;
        }

        $sql .= "
            GROUP BY
                p.id, p.nome_completo, p.tipo_documento, p.numero_documento,
                p.telefone, p.bloqueado, mtv.tipo_vinculo, r.nome,
                t.bloco, t.numero_lote, t.possui_casa, t.numero_casa
            ORDER BY p.nome_completo ASC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    private function escaparLike(string $valor): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $valor);
    }
}