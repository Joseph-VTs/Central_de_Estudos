<?php
declare(strict_types=1);

namespace Portaria\Service;

use InvalidArgumentException;
use PDO;
use RuntimeException;
use Throwable;

final class ContratoValidacaoService
{
    public function __construct(private readonly PDO $pdo) {}

    /**
     * Valida ou rejeita um contrato anexado, atualiza vigência quando aplicável e audita.
     */
    public function decidirContrato(
        int $condominioId,
        int $usuarioId,
        int $contratoId,
        string $decisao,
        ?string $dataInicio = null,
        ?int $duracaoDias = null,
        ?string $motivo = null,
        ?string $ipOrigem = null
    ): array {
        if ($condominioId <= 0 || $usuarioId <= 0 || $contratoId <= 0) {
            throw new InvalidArgumentException('Parâmetros de identificação inválidos.');
        }

        $decisao = strtoupper(trim($decisao));
        if (!in_array($decisao, ['VALIDADO', 'REJEITADO'], true)) {
            throw new InvalidArgumentException('Decisão inválida. Use VALIDADO ou REJEITADO.');
        }

        $dataFim = null;
        if ($decisao === 'VALIDADO') {
            $dataInicio = $dataInicio !== null && trim($dataInicio) !== '' ? trim($dataInicio) : date('Y-m-d');
            if ($duracaoDias !== null) {
                if (!in_array($duracaoDias, [30, 60, 90, 120, 200], true)) {
                    throw new InvalidArgumentException('Duração inválida. Use 30, 60, 90, 120 ou 200 dias.');
                }
                $dataFim = date('Y-m-d', strtotime("{$dataInicio} +{$duracaoDias} days"));
            }
        }

        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare(
                'SELECT id, tipo, status, reserva_salao_id, autorizacao_freq_id
                 FROM contratos
                 WHERE id = :id AND condominio_id = :condominio_id
                 FOR UPDATE'
            );
            $stmt->execute([
                ':id'            => $contratoId,
                ':condominio_id' => $condominioId,
            ]);
            $contrato = $stmt->fetch();

            if (!$contrato) {
                throw new InvalidArgumentException('Contrato não encontrado para este condomínio.');
            }

            $stmtUpd = $this->pdo->prepare(
                'UPDATE contratos
                 SET status = :status,
                     data_inicio = COALESCE(:data_inicio, data_inicio),
                     data_fim = COALESCE(:data_fim, data_fim),
                     validado_por_id = :validado_por_id,
                     validado_em = NOW()
                 WHERE id = :id AND condominio_id = :condominio_id'
            );
            $stmtUpd->execute([
                ':status'          => $decisao,
                ':data_inicio'     => $decisao === 'VALIDADO' ? $dataInicio : null,
                ':data_fim'        => $decisao === 'VALIDADO' ? $dataFim : null,
                ':validado_por_id' => $usuarioId,
                ':id'              => $contratoId,
                ':condominio_id'   => $condominioId,
            ]);

            $detalhes = json_encode([
                'contrato_id'  => $contratoId,
                'status_novo'  => $decisao,
                'data_inicio'  => $dataInicio,
                'data_fim'     => $dataFim,
                'motivo'       => $motivo,
            ], JSON_UNESCAPED_UNICODE);

            $this->pdo->prepare(
                'INSERT INTO logs_auditoria
                    (condominio_id, usuario_id, acao, tabela_afetada, registro_id, detalhes_json, ip_origem)
                 VALUES
                    (:condominio_id, :usuario_id, :acao, :tabela, :registro_id, :detalhes, :ip)'
            )->execute([
                ':condominio_id' => $condominioId,
                ':usuario_id'    => $usuarioId,
                ':acao'          => $decisao === 'VALIDADO' ? 'VALIDAR_CONTRATO' : 'REJEITAR_CONTRATO',
                ':tabela'        => 'contratos',
                ':registro_id'   => $contratoId,
                ':detalhes'      => $detalhes,
                ':ip'            => $ipOrigem,
            ]);

            $this->pdo->commit();

            return [
                'contrato_id' => $contratoId,
                'status'      => $decisao,
                'data_inicio' => $dataInicio,
                'data_fim'    => $dataFim,
            ];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ($e instanceof InvalidArgumentException) {
                throw $e;
            }
            error_log('Erro em ContratoValidacaoService::decidirContrato: ' . $e->getMessage());
            throw new RuntimeException('Não foi possível processar a decisão do contrato.');
        }
    }
}