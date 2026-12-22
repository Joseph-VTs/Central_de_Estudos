<?php
declare(strict_types=1);

namespace Portaria\Service;

use InvalidArgumentException;
use PDO;
use RuntimeException;
use Throwable;

final class EncomendaRetiradaService
{
    public function __construct(private readonly PDO $pdo) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listar(int $condominioId, ?string $status = null): array
    {
        if ($condominioId <= 0) {
            throw new InvalidArgumentException('Condomínio inválido.');
        }

        $sql = 'SELECT
                    e.id,
                    e.terreno_id,
                    e.apelido_utilizado,
                    e.transportadora,
                    e.caminho_foto,
                    e.foto_expira_em,
                    e.status,
                    e.recebido_em,
                    e.retirado_em,
                    e.retirado_por_nome,
                    t.bloco,
                    t.numero_lote,
                    t.numero_casa,
                    r.nome AS rua,
                    u_rec.nome_usuario AS recebido_por_nome,
                    u_ent.nome_usuario AS entregue_por_nome
                FROM encomendas e
                INNER JOIN terrenos t ON t.id = e.terreno_id
                LEFT JOIN ruas r ON r.id = t.rua_id
                LEFT JOIN usuarios u_rec ON u_rec.id = e.recebido_por_id
                LEFT JOIN usuarios u_ent ON u_ent.id = e.entregue_por_id
                WHERE e.condominio_id = :condominio_id';

        $params = [':condominio_id' => $condominioId];

        if ($status !== null && trim($status) !== '' && strtoupper(trim($status)) !== 'TODOS') {
            $statusUpper = strtoupper(trim($status));
            if (!in_array($statusUpper, ['AGUARDANDO_RETIRADA', 'ENTREGUE'], true)) {
                throw new InvalidArgumentException('Filtro de status de encomenda inválido.');
            }
            $sql .= ' AND e.status = :status';
            $params[':status'] = $statusUpper;
        }

        $sql .= ' ORDER BY FIELD(e.status, \'AGUARDANDO_RETIRADA\', \'ENTREGUE\'), e.recebido_em DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function registrarRetirada(
        int $condominioId,
        int $porteiroId,
        int $encomendaId,
        string $retiradoPorNome,
        ?string $ipOrigem = null
    ): void {
        if ($condominioId <= 0 || $porteiroId <= 0 || $encomendaId <= 0) {
            throw new InvalidArgumentException('Parâmetros inválidos para registrar retirada.');
        }

        $nomeLimpo = trim($retiradoPorNome);
        if ($nomeLimpo === '') {
            throw new InvalidArgumentException('Informe quem retirou a encomenda.');
        }

        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare(
                "UPDATE encomendas
                 SET status = 'ENTREGUE',
                     retirado_em = NOW(),
                     retirado_por_nome = :retirado_por_nome,
                     entregue_por_id = :entregue_por_id
                 WHERE id = :id
                   AND condominio_id = :condominio_id
                   AND status = 'AGUARDANDO_RETIRADA'"
            );
            $stmt->execute([
                ':retirado_por_nome' => $nomeLimpo,
                ':entregue_por_id'   => $porteiroId,
                ':id'                => $encomendaId,
                ':condominio_id'     => $condominioId,
            ]);

            if ($stmt->rowCount() === 0) {
                throw new InvalidArgumentException('Encomenda não encontrada ou já entregue.');
            }

            $detalhes = json_encode([
                'encomenda_id'      => $encomendaId,
                'retirado_por_nome' => $nomeLimpo,
            ], JSON_UNESCAPED_UNICODE);

            $this->pdo->prepare(
                'INSERT INTO logs_auditoria
                    (condominio_id, usuario_id, acao, tabela_afetada, registro_id, detalhes_json, ip_origem)
                 VALUES
                    (:condominio_id, :usuario_id, \'RETIRAR_ENCOMENDA\', \'encomendas\', :registro_id, :detalhes, :ip)'
            )->execute([
                ':condominio_id' => $condominioId,
                ':usuario_id'    => $porteiroId,
                ':registro_id'   => $encomendaId,
                ':detalhes'      => $detalhes,
                ':ip'            => $ipOrigem,
            ]);

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ($e instanceof InvalidArgumentException) {
                throw $e;
            }
            error_log('Erro em EncomendaRetiradaService::registrarRetirada: ' . $e->getMessage());
            throw new RuntimeException('Não foi possível registrar a retirada.');
        }
    }
}