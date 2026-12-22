<?php
declare(strict_types=1);

namespace Portaria\Service;

use DateTimeImmutable;
use InvalidArgumentException;
use PDO;
use Portaria\Validation\PessoaValidator;
use Portaria\Validation\PlacaValidator;
use RuntimeException;
use Throwable;

final class AutorizacaoFrequenteService
{
    private const DURACOES_VALIDAS = [30, 60, 90, 120, 200];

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
                    af.id,
                    af.terreno_id,
                    af.pessoa_id,
                    af.veiculo_id,
                    af.tipo_servico,
                    af.duracao_dias,
                    af.data_inicio,
                    af.data_fim,
                    af.status,
                    af.observacao,
                    af.criado_em,
                    p.nome_completo,
                    p.tipo_documento,
                    p.numero_documento,
                    v.placa,
                    t.bloco,
                    t.numero_lote,
                    t.numero_casa,
                    r.nome AS rua,
                    c.id AS contrato_id,
                    c.status AS contrato_status
                FROM autorizacoes_frequentes af
                INNER JOIN pessoas p ON p.id = af.pessoa_id
                INNER JOIN terrenos t ON t.id = af.terreno_id
                LEFT JOIN ruas r ON r.id = t.rua_id
                LEFT JOIN veiculos v ON v.id = af.veiculo_id
                LEFT JOIN contratos c ON c.autorizacao_freq_id = af.id
                WHERE af.condominio_id = :condominio_id';

        $params = [':condominio_id' => $condominioId];

        if ($status !== null && trim($status) !== '' && strtoupper(trim($status)) !== 'TODOS') {
            $statusUpper = strtoupper(trim($status));
            if (!in_array($statusUpper, ['PENDENTE', 'APROVADA', 'REPROVADA', 'VENCIDA', 'CANCELADA'], true)) {
                throw new InvalidArgumentException('Filtro de status inválido.');
            }
            $sql .= ' AND af.status = :status';
            $params[':status'] = $statusUpper;
        }

        $sql .= ' ORDER BY FIELD(af.status, \'PENDENTE\', \'APROVADA\', \'REPROVADA\', \'VENCIDA\', \'CANCELADA\'), af.id DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * @return array{autorizacao_id: int, status: string, data_inicio: string, data_fim: string}
     */
    public function solicitar(
        int $condominioId,
        int $usuarioId,
        int $terrenoId,
        string $nomeCompleto,
        string $tipoDocumento,
        string $numeroDocumento,
        string $tipoServico,
        int $duracaoDias,
        ?string $dataInicio = null,
        ?string $placa = null,
        ?string $observacao = null,
        ?string $ipOrigem = null
    ): array {
        if ($condominioId <= 0 || $usuarioId <= 0 || $terrenoId <= 0) {
            throw new InvalidArgumentException('Parâmetros de identificação inválidos.');
        }

        if (!in_array($duracaoDias, self::DURACOES_VALIDAS, true)) {
            throw new InvalidArgumentException('Duração inválida. Use 30, 60, 90, 120 ou 200 dias.');
        }

        $servicoLimpo = trim($tipoServico);
        if ($servicoLimpo === '') {
            throw new InvalidArgumentException('Informe o tipo de serviço.');
        }

        $nomeValidado = PessoaValidator::validarNome($nomeCompleto);
        $tipoDoc      = strtoupper(trim($tipoDocumento));
        $docLimpo     = PessoaValidator::normalizarDocumento($tipoDoc, $numeroDocumento);

        $dataInicioStr = ($dataInicio !== null && trim($dataInicio) !== '') ? trim($dataInicio) : date('Y-m-d');
        $inicioObj = DateTimeImmutable::createFromFormat('Y-m-d', $dataInicioStr);
        if (!$inicioObj || $inicioObj->format('Y-m-d') !== $dataInicioStr) {
            throw new InvalidArgumentException('Data de início inválida (use AAAA-MM-DD).');
        }
        $dataFimStr = $inicioObj->modify("+{$duracaoDias} days")->format('Y-m-d');

        $placaInfo = null;
        if ($placa !== null && trim($placa) !== '') {
            $placaInfo = PlacaValidator::normalizar($placa);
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

            // Busca ou cria pessoa
            $stmtPessoa = $this->pdo->prepare(
                'SELECT id, bloqueado, motivo_bloqueio
                 FROM pessoas
                 WHERE condominio_id = :condominio_id
                   AND tipo_documento = :tipo_doc
                   AND numero_documento = :num_doc
                 LIMIT 1'
            );
            $stmtPessoa->execute([
                ':condominio_id' => $condominioId,
                ':tipo_doc'      => $tipoDoc,
                ':num_doc'       => $docLimpo,
            ]);
            $pessoa = $stmtPessoa->fetch();

            if ($pessoa) {
                if ((int) $pessoa['bloqueado'] === 1) {
                    $motivo = (string) ($pessoa['motivo_bloqueio'] ?? 'Sem motivo informado');
                    throw new InvalidArgumentException("Pessoa bloqueada ({$motivo}).");
                }
                $pessoaId = (int) $pessoa['id'];
            } else {
                $stmtInsPessoa = $this->pdo->prepare(
                    'INSERT INTO pessoas (condominio_id, nome_completo, tipo_documento, numero_documento)
                     VALUES (:condominio_id, :nome, :tipo_doc, :num_doc)'
                );
                $stmtInsPessoa->execute([
                    ':condominio_id' => $condominioId,
                    ':nome'          => $nomeValidado,
                    ':tipo_doc'      => $tipoDoc,
                    ':num_doc'       => $docLimpo,
                ]);
                $pessoaId = (int) $this->pdo->lastInsertId();
            }

            $veiculoId = null;
            if ($placaInfo !== null) {
                $stmtVeic = $this->pdo->prepare(
                    'SELECT id, bloqueado, motivo_bloqueio
                     FROM veiculos
                     WHERE condominio_id = :condominio_id AND placa = :placa
                     LIMIT 1'
                );
                $stmtVeic->execute([
                    ':condominio_id' => $condominioId,
                    ':placa'         => $placaInfo['placa'],
                ]);
                $veiculo = $stmtVeic->fetch();

                if ($veiculo) {
                    if ((int) $veiculo['bloqueado'] === 1) {
                        $motivo = (string) ($veiculo['motivo_bloqueio'] ?? 'Sem motivo informado');
                        throw new InvalidArgumentException("Veículo bloqueado ({$motivo}).");
                    }
                    $veiculoId = (int) $veiculo['id'];
                } else {
                    $stmtInsVeic = $this->pdo->prepare(
                        'INSERT INTO veiculos (condominio_id, placa, tipo_placa, modelo, cor, origem_dados)
                         VALUES (:condominio_id, :placa, :tipo_placa, \'Não informado\', \'Não informada\', \'MANUAL\')'
                    );
                    $stmtInsVeic->execute([
                        ':condominio_id' => $condominioId,
                        ':placa'         => $placaInfo['placa'],
                        ':tipo_placa'    => $placaInfo['tipo_placa'],
                    ]);
                    $veiculoId = (int) $this->pdo->lastInsertId();
                }
            }

            $stmtIns = $this->pdo->prepare(
                'INSERT INTO autorizacoes_frequentes
                    (condominio_id, terreno_id, pessoa_id, veiculo_id, solicitante_usuario_id,
                     tipo_servico, duracao_dias, data_inicio, data_fim, status, observacao)
                 VALUES
                    (:condominio_id, :terreno_id, :pessoa_id, :veiculo_id, :solicitante_id,
                     :tipo_servico, :duracao_dias, :data_inicio, :data_fim, \'PENDENTE\', :observacao)'
            );
            $stmtIns->execute([
                ':condominio_id'  => $condominioId,
                ':terreno_id'     => $terrenoId,
                ':pessoa_id'      => $pessoaId,
                ':veiculo_id'     => $veiculoId,
                ':solicitante_id' => $usuarioId,
                ':tipo_servico'   => $servicoLimpo,
                ':duracao_dias'   => $duracaoDias,
                ':data_inicio'    => $dataInicioStr,
                ':data_fim'       => $dataFimStr,
                ':observacao'     => $observacao !== null && trim($observacao) !== '' ? trim($observacao) : null,
            ]);
            $autorizacaoId = (int) $this->pdo->lastInsertId();

            $detalhes = json_encode([
                'autorizacao_id' => $autorizacaoId,
                'pessoa_id'      => $pessoaId,
                'duracao_dias'   => $duracaoDias,
                'data_inicio'    => $dataInicioStr,
                'data_fim'       => $dataFimStr,
            ], JSON_UNESCAPED_UNICODE);

            $this->pdo->prepare(
                'INSERT INTO logs_auditoria
                    (condominio_id, usuario_id, acao, tabela_afetada, registro_id, detalhes_json, ip_origem)
                 VALUES
                    (:condominio_id, :usuario_id, \'SOLICITAR_AUTORIZACAO_FREQ\', \'autorizacoes_frequentes\', :registro_id, :detalhes, :ip)'
            )->execute([
                ':condominio_id' => $condominioId,
                ':usuario_id'    => $usuarioId,
                ':registro_id'   => $autorizacaoId,
                ':detalhes'      => $detalhes,
                ':ip'            => $ipOrigem,
            ]);

            $this->pdo->commit();

            return [
                'autorizacao_id' => $autorizacaoId,
                'status'         => 'PENDENTE',
                'data_inicio'    => $dataInicioStr,
                'data_fim'       => $dataFimStr,
            ];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ($e instanceof InvalidArgumentException) {
                throw $e;
            }
            error_log('Erro em AutorizacaoFrequenteService::solicitar: ' . $e->getMessage());
            throw new RuntimeException('Não foi possível solicitar a autorização frequente.');
        }
    }

    /**
     * @return array{autorizacao_id: int, status: string, contrato_id: ?int}
     */
    public function decidir(
        int $condominioId,
        int $usuarioId,
        int $autorizacaoId,
        string $decisao,
        ?string $motivo = null,
        ?string $ipOrigem = null
    ): array {
        if ($condominioId <= 0 || $usuarioId <= 0 || $autorizacaoId <= 0) {
            throw new InvalidArgumentException('Parâmetros de identificação inválidos.');
        }

        $decisao = strtoupper(trim($decisao));
        if (!in_array($decisao, ['APROVADA', 'REPROVADA'], true)) {
            throw new InvalidArgumentException('Decisão inválida. Use APROVADA ou REPROVADA.');
        }

        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare(
                'SELECT id, solicitante_usuario_id, data_inicio, data_fim, status
                 FROM autorizacoes_frequentes
                 WHERE id = :id AND condominio_id = :condominio_id
                 FOR UPDATE'
            );
            $stmt->execute([
                ':id'            => $autorizacaoId,
                ':condominio_id' => $condominioId,
            ]);
            $autorizacao = $stmt->fetch();

            if (!$autorizacao) {
                throw new InvalidArgumentException('Autorização não encontrada para este condomínio.');
            }

            if ($autorizacao['status'] !== 'PENDENTE') {
                throw new InvalidArgumentException('Apenas autorizações PENDENTES podem ser decididas.');
            }

            $this->pdo->prepare(
                'UPDATE autorizacoes_frequentes
                 SET status = :status,
                     aprovado_por_id = :aprovado_por_id,
                     aprovado_em = NOW()
                 WHERE id = :id AND condominio_id = :condominio_id'
            )->execute([
                ':status'          => $decisao,
                ':aprovado_por_id' => $usuarioId,
                ':id'              => $autorizacaoId,
                ':condominio_id'   => $condominioId,
            ]);

            $contratoId = null;
            if ($decisao === 'APROVADA') {
                $stmtContrato = $this->pdo->prepare(
                    'INSERT INTO contratos
                        (condominio_id, tipo, autorizacao_freq_id, status, data_inicio, data_fim)
                     VALUES
                        (:condominio_id, \'SERVICO_FREQUENTE\', :autorizacao_id, \'PENDENTE_ASSINATURA\', :data_inicio, :data_fim)'
                );
                $stmtContrato->execute([
                    ':condominio_id'  => $condominioId,
                    ':autorizacao_id' => $autorizacaoId,
                    ':data_inicio'    => $autorizacao['data_inicio'],
                    ':data_fim'       => $autorizacao['data_fim'],
                ]);
                $contratoId = (int) $this->pdo->lastInsertId();
            }

            $solicitanteId = (int) ($autorizacao['solicitante_usuario_id'] ?? 0);
            if ($solicitanteId > 0) {
                $titulo = $decisao === 'APROVADA'
                    ? 'Autorização frequente aprovada'
                    : 'Autorização frequente reprovada';
                $msg = $decisao === 'APROVADA'
                    ? "Autorização #{$autorizacaoId} aprovada. Envie o contrato assinado."
                    : "Autorização #{$autorizacaoId} reprovada." . ($motivo ? " Motivo: {$motivo}" : '');

                $this->pdo->prepare(
                    'INSERT INTO notificacoes
                        (condominio_id, usuario_destino_id, titulo, mensagem, tipo, referencia_id, lida)
                     VALUES
                        (:condominio_id, :usuario_id, :titulo, :mensagem, \'AUTORIZACAO_FREQ\', :ref_id, 0)'
                )->execute([
                    ':condominio_id' => $condominioId,
                    ':usuario_id'    => $solicitanteId,
                    ':titulo'        => $titulo,
                    ':mensagem'      => $msg,
                    ':ref_id'        => $autorizacaoId,
                ]);
            }

            $detalhes = json_encode([
                'autorizacao_id' => $autorizacaoId,
                'decisao'        => $decisao,
                'contrato_id'    => $contratoId,
                'motivo'         => $motivo,
            ], JSON_UNESCAPED_UNICODE);

            $this->pdo->prepare(
                'INSERT INTO logs_auditoria
                    (condominio_id, usuario_id, acao, tabela_afetada, registro_id, detalhes_json, ip_origem)
                 VALUES
                    (:condominio_id, :usuario_id, :acao, \'autorizacoes_frequentes\', :registro_id, :detalhes, :ip)'
            )->execute([
                ':condominio_id' => $condominioId,
                ':usuario_id'    => $usuarioId,
                ':acao'          => $decisao === 'APROVADA' ? 'APROVAR_AUTORIZACAO_FREQ' : 'REPROVAR_AUTORIZACAO_FREQ',
                ':registro_id'   => $autorizacaoId,
                ':detalhes'      => $detalhes,
                ':ip'            => $ipOrigem,
            ]);

            $this->pdo->commit();

            return [
                'autorizacao_id' => $autorizacaoId,
                'status'         => $decisao,
                'contrato_id'    => $contratoId,
            ];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ($e instanceof InvalidArgumentException) {
                throw $e;
            }
            error_log('Erro em AutorizacaoFrequenteService::decidir: ' . $e->getMessage());
            throw new RuntimeException('Não foi possível processar a decisão da autorização.');
        }
    }
}