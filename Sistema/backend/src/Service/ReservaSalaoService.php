<?php
declare(strict_types=1);

namespace Portaria\Service;

use DateTimeImmutable;
use InvalidArgumentException;
use PDO;
use RuntimeException;
use Throwable;

final class ReservaSalaoService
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
                    rs.id,
                    rs.terreno_id,
                    rs.solicitante_usuario_id,
                    rs.data_reserva,
                    rs.hora_inicio,
                    rs.hora_fim,
                    rs.status,
                    rs.observacao,
                    rs.decidido_por_id,
                    rs.decidido_em,
                    rs.criado_em,
                    t.bloco,
                    t.numero_lote,
                    t.numero_casa,
                    r.nome AS rua,
                    u_sol.nome_usuario AS solicitante_nome,
                    u_dec.nome_usuario AS decidido_por_nome,
                    c.id AS contrato_id,
                    c.status AS contrato_status
                FROM reservas_salao rs
                INNER JOIN terrenos t ON t.id = rs.terreno_id
                LEFT JOIN ruas r ON r.id = t.rua_id
                LEFT JOIN usuarios u_sol ON u_sol.id = rs.solicitante_usuario_id
                LEFT JOIN usuarios u_dec ON u_dec.id = rs.decidido_por_id
                LEFT JOIN contratos c ON c.reserva_salao_id = rs.id
                WHERE rs.condominio_id = :condominio_id';

        $params = [':condominio_id' => $condominioId];

        if ($status !== null && trim($status) !== '' && strtoupper(trim($status)) !== 'TODOS') {
            $statusUpper = strtoupper(trim($status));
            if (!in_array($statusUpper, ['PENDENTE', 'APROVADA', 'REPROVADA', 'CANCELADA'], true)) {
                throw new InvalidArgumentException('Filtro de status de reserva inválido.');
            }
            $sql .= ' AND rs.status = :status';
            $params[':status'] = $statusUpper;
        }

        $sql .= ' ORDER BY FIELD(rs.status, \'PENDENTE\', \'APROVADA\', \'REPROVADA\', \'CANCELADA\'), rs.data_reserva DESC, rs.id DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * @return array{reserva_id: int, status: string}
     */
    public function solicitar(
        int $condominioId,
        int $usuarioId,
        int $terrenoId,
        string $dataReserva,
        string $horaInicio,
        string $horaFim,
        ?string $observacao = null,
        ?string $ipOrigem = null
    ): array {
        if ($condominioId <= 0 || $usuarioId <= 0 || $terrenoId <= 0) {
            throw new InvalidArgumentException('Parâmetros de identificação inválidos.');
        }

        $dataObj = DateTimeImmutable::createFromFormat('Y-m-d', trim($dataReserva));
        if (!$dataObj || $dataObj->format('Y-m-d') !== trim($dataReserva)) {
            throw new InvalidArgumentException('Data da reserva inválida (use AAAA-MM-DD).');
        }

        $inicioObj = DateTimeImmutable::createFromFormat('H:i', substr(trim($horaInicio), 0, 5));
        $fimObj    = DateTimeImmutable::createFromFormat('H:i', substr(trim($horaFim), 0, 5));
        if (!$inicioObj || !$fimObj || $fimObj <= $inicioObj) {
            throw new InvalidArgumentException('Intervalo de horário inválido.');
        }

        $this->pdo->beginTransaction();

        try {
            $stmtTerreno = $this->pdo->prepare(
                'SELECT id FROM terrenos WHERE id = :id AND condominio_id = :condominio_id AND ativo = 1'
            );
            $stmtTerreno->execute([
                ':id'            => $terrenoId,
                ':condominio_id' => $condominioId,
            ]);
            if (!$stmtTerreno->fetch()) {
                throw new InvalidArgumentException('Terreno inválido para este condomínio.');
            }

            // Impede conflito de horário com reservas PENDENTES ou APROVADAS no mesmo dia
            $stmtConflito = $this->pdo->prepare(
                "SELECT id
                 FROM reservas_salao
                 WHERE condominio_id = :condominio_id
                   AND data_reserva = :data_reserva
                   AND status IN ('PENDENTE', 'APROVADA')
                   AND NOT (hora_fim <= :hora_inicio OR hora_inicio >= :hora_fim)
                 LIMIT 1
                 FOR UPDATE"
            );
            $stmtConflito->execute([
                ':condominio_id' => $condominioId,
                ':data_reserva'  => $dataObj->format('Y-m-d'),
                ':hora_inicio'   => $inicioObj->format('H:i:s'),
                ':hora_fim'      => $fimObj->format('H:i:s'),
            ]);
            if ($stmtConflito->fetch()) {
                throw new InvalidArgumentException('Já existe reserva pendente ou aprovada nesse horário.');
            }

            $obsLimpa = $observacao !== null && trim($observacao) !== '' ? trim($observacao) : null;

            $stmtIns = $this->pdo->prepare(
                'INSERT INTO reservas_salao
                    (condominio_id, terreno_id, solicitante_usuario_id, data_reserva, hora_inicio, hora_fim, status, observacao)
                 VALUES
                    (:condominio_id, :terreno_id, :solicitante_id, :data_reserva, :hora_inicio, :hora_fim, \'PENDENTE\', :observacao)'
            );
            $stmtIns->execute([
                ':condominio_id'  => $condominioId,
                ':terreno_id'     => $terrenoId,
                ':solicitante_id' => $usuarioId,
                ':data_reserva'   => $dataObj->format('Y-m-d'),
                ':hora_inicio'    => $inicioObj->format('H:i:s'),
                ':hora_fim'       => $fimObj->format('H:i:s'),
                ':observacao'     => $obsLimpa,
            ]);
            $reservaId = (int) $this->pdo->lastInsertId();

            $detalhes = json_encode([
                'reserva_id'   => $reservaId,
                'terreno_id'   => $terrenoId,
                'data_reserva' => $dataObj->format('Y-m-d'),
                'hora_inicio'  => $inicioObj->format('H:i:s'),
                'hora_fim'     => $fimObj->format('H:i:s'),
            ], JSON_UNESCAPED_UNICODE);

            $this->pdo->prepare(
                'INSERT INTO logs_auditoria
                    (condominio_id, usuario_id, acao, tabela_afetada, registro_id, detalhes_json, ip_origem)
                 VALUES
                    (:condominio_id, :usuario_id, \'SOLICITAR_RESERVA_SALAO\', \'reservas_salao\', :registro_id, :detalhes, :ip)'
            )->execute([
                ':condominio_id' => $condominioId,
                ':usuario_id'    => $usuarioId,
                ':registro_id'   => $reservaId,
                ':detalhes'      => $detalhes,
                ':ip'            => $ipOrigem,
            ]);

            $this->pdo->commit();

            return [
                'reserva_id' => $reservaId,
                'status'     => 'PENDENTE',
            ];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ($e instanceof InvalidArgumentException) {
                throw $e;
            }
            error_log('Erro em ReservaSalaoService::solicitar: ' . $e->getMessage());
            throw new RuntimeException('Não foi possível solicitar a reserva.');
        }
    }

    /**
     * @return array{reserva_id: int, status: string, contrato_id: ?int}
     */
    public function decidir(
        int $condominioId,
        int $usuarioId,
        int $reservaId,
        string $decisao,
        ?string $motivo = null,
        ?string $ipOrigem = null
    ): array {
        if ($condominioId <= 0 || $usuarioId <= 0 || $reservaId <= 0) {
            throw new InvalidArgumentException('Parâmetros de identificação inválidos.');
        }

        $decisao = strtoupper(trim($decisao));
        if (!in_array($decisao, ['APROVADA', 'REPROVADA'], true)) {
            throw new InvalidArgumentException('Decisão inválida. Use APROVADA ou REPROVADA.');
        }

        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare(
                'SELECT id, terreno_id, solicitante_usuario_id, data_reserva, status
                 FROM reservas_salao
                 WHERE id = :id AND condominio_id = :condominio_id
                 FOR UPDATE'
            );
            $stmt->execute([
                ':id'            => $reservaId,
                ':condominio_id' => $condominioId,
            ]);
            $reserva = $stmt->fetch();

            if (!$reserva) {
                throw new InvalidArgumentException('Reserva não encontrada para este condomínio.');
            }

            if ($reserva['status'] !== 'PENDENTE') {
                throw new InvalidArgumentException('Apenas reservas PENDENTES podem ser decididas.');
            }

            $this->pdo->prepare(
                'UPDATE reservas_salao
                 SET status = :status,
                     decidido_por_id = :decidido_por_id,
                     decidido_em = NOW()
                 WHERE id = :id AND condominio_id = :condominio_id'
            )->execute([
                ':status'          => $decisao,
                ':decidido_por_id' => $usuarioId,
                ':id'              => $reservaId,
                ':condominio_id'   => $condominioId,
            ]);

            $contratoId = null;
            if ($decisao === 'APROVADA') {
                $stmtContrato = $this->pdo->prepare(
                    'INSERT INTO contratos
                        (condominio_id, tipo, reserva_salao_id, status, data_inicio, data_fim)
                     VALUES
                        (:condominio_id, \'SALAO_FESTAS\', :reserva_id, \'PENDENTE_ASSINATURA\', :data_inicio, :data_fim)'
                );
                $stmtContrato->execute([
                    ':condominio_id' => $condominioId,
                    ':reserva_id'    => $reservaId,
                    ':data_inicio'   => $reserva['data_reserva'],
                    ':data_fim'      => $reserva['data_reserva'],
                ]);
                $contratoId = (int) $this->pdo->lastInsertId();
            }

            $solicitanteId = (int) ($reserva['solicitante_usuario_id'] ?? 0);
            if ($solicitanteId > 0) {
                $titulo = $decisao === 'APROVADA'
                    ? 'Reserva do salão aprovada'
                    : 'Reserva do salão reprovada';
                $msg = $decisao === 'APROVADA'
                    ? "Sua reserva #{$reservaId} ({$reserva['data_reserva']}) foi aprovada. Envie o contrato assinado."
                    : "Sua reserva #{$reservaId} ({$reserva['data_reserva']}) foi reprovada." . ($motivo ? " Motivo: {$motivo}" : '');

                $this->pdo->prepare(
                    'INSERT INTO notificacoes
                        (condominio_id, usuario_destino_id, titulo, mensagem, tipo, referencia_id, lida)
                     VALUES
                        (:condominio_id, :usuario_id, :titulo, :mensagem, \'RESERVA_SALAO\', :ref_id, 0)'
                )->execute([
                    ':condominio_id' => $condominioId,
                    ':usuario_id'    => $solicitanteId,
                    ':titulo'        => $titulo,
                    ':mensagem'      => $msg,
                    ':ref_id'        => $reservaId,
                ]);
            }

            $detalhes = json_encode([
                'reserva_id'  => $reservaId,
                'decisao'     => $decisao,
                'contrato_id' => $contratoId,
                'motivo'      => $motivo,
            ], JSON_UNESCAPED_UNICODE);

            $this->pdo->prepare(
                'INSERT INTO logs_auditoria
                    (condominio_id, usuario_id, acao, tabela_afetada, registro_id, detalhes_json, ip_origem)
                 VALUES
                    (:condominio_id, :usuario_id, :acao, \'reservas_salao\', :registro_id, :detalhes, :ip)'
            )->execute([
                ':condominio_id' => $condominioId,
                ':usuario_id'    => $usuarioId,
                ':acao'          => $decisao === 'APROVADA' ? 'APROVAR_RESERVA_SALAO' : 'REPROVAR_RESERVA_SALAO',
                ':registro_id'   => $reservaId,
                ':detalhes'      => $detalhes,
                ':ip'            => $ipOrigem,
            ]);

            $this->pdo->commit();

            return [
                'reserva_id'  => $reservaId,
                'status'      => $decisao,
                'contrato_id' => $contratoId,
            ];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ($e instanceof InvalidArgumentException) {
                throw $e;
            }
            error_log('Erro em ReservaSalaoService::decidir: ' . $e->getMessage());
            throw new RuntimeException('Não foi possível processar a decisão da reserva.');
        }
    }
}