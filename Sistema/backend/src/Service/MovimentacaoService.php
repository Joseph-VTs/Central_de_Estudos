<?php
declare(strict_types=1);

namespace Portaria\Service;

use InvalidArgumentException;
use PDO;
use Portaria\Validation\PessoaValidator;
use Portaria\Validation\PlacaValidator;
use RuntimeException;
use Throwable;

final class MovimentacaoService
{
    private const CATEGORIAS = ['MORADOR', 'VISITANTE', 'SERVICO', 'ENTREGA'];
    private const ORIGENS     = ['PORTARIA', 'APP', 'LPR'];

    public function __construct(private readonly PDO $pdo) {}

    /**
     * Registra entrada na portaria com checagem de bloqueio, placa e prévia.
     *
     * @return array{movimentacao_id: int, pessoa_id: int, veiculo_id: ?int}
     */
    public function registrarEntrada(
        int $condominioId,
        int $porteiroId,
        string $nomeCompleto,
        string $tipoDocumento,
        string $numeroDocumento,
        string $categoria,
        ?int $terrenoDestinoId = null,
        ?string $placa = null,
        ?string $modeloVeiculo = null,
        ?string $corVeiculo = null,
        ?int $anoVeiculo = null,
        ?int $liberacaoPreviaId = null,
        ?string $observacao = null,
        string $origemRegistro = 'PORTARIA',
        ?string $cameraLprId = null,
        ?float $confiancaOcr = null,
        ?string $ipOrigem = null
    ): array {
        if ($condominioId <= 0 || $porteiroId <= 0) {
            throw new InvalidArgumentException('Identificação de condomínio ou porteiro inválida.');
        }

        $categoria = strtoupper(trim($categoria));
        if (!in_array($categoria, self::CATEGORIAS, true)) {
            throw new InvalidArgumentException('Categoria de movimentação inválida.');
        }

        $origemRegistro = strtoupper(trim($origemRegistro));
        if (!in_array($origemRegistro, self::ORIGENS, true)) {
            throw new InvalidArgumentException('Origem de registro inválida.');
        }

        $nomeValidado = PessoaValidator::validarNome($nomeCompleto);
        $tipoDoc      = strtoupper(trim($tipoDocumento));
        $docLimpo     = PessoaValidator::normalizarDocumento($tipoDoc, $numeroDocumento);

        $placaInfo = null;
        if ($placa !== null && trim($placa) !== '') {
            $placaInfo = PlacaValidator::normalizar($placa);
        }

        $this->pdo->beginTransaction();

        try {
            if ($terrenoDestinoId !== null && $terrenoDestinoId > 0) {
                $stmtTerreno = $this->pdo->prepare(
                    'SELECT id FROM terrenos WHERE id = :id AND condominio_id = :condominio_id AND ativo = 1'
                );
                $stmtTerreno->execute([
                    ':id'            => $terrenoDestinoId,
                    ':condominio_id' => $condominioId,
                ]);
                if (!$stmtTerreno->fetch()) {
                    throw new InvalidArgumentException('Terreno de destino inválido para este condomínio.');
                }
            } else {
                $terrenoDestinoId = null;
            }

            // Busca ou cria pessoa no condomínio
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
                    throw new InvalidArgumentException("Acesso bloqueado para esta pessoa ({$motivo}).");
                }
                $pessoaId = (int) $pessoa['id'];
            } else {
                $stmtInsPessoa = $this->pdo->prepare(
                    'INSERT INTO pessoas
                        (condominio_id, nome_completo, tipo_documento, numero_documento)
                     VALUES
                        (:condominio_id, :nome, :tipo_doc, :num_doc)'
                );
                $stmtInsPessoa->execute([
                    ':condominio_id' => $condominioId,
                    ':nome'          => $nomeValidado,
                    ':tipo_doc'      => $tipoDoc,
                    ':num_doc'       => $docLimpo,
                ]);
                $pessoaId = (int) $this->pdo->lastInsertId();
            }

            // Veículo (opcional): busca no cache/catálogo ou cadastra como MANUAL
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
                    $modeloFinal = ($modeloVeiculo !== null && trim($modeloVeiculo) !== '') ? trim($modeloVeiculo) : 'Não informado';
                    $corFinal    = ($corVeiculo !== null && trim($corVeiculo) !== '') ? trim($corVeiculo) : 'Não informada';

                    $stmtInsVeic = $this->pdo->prepare(
                        'INSERT INTO veiculos
                            (condominio_id, placa, tipo_placa, modelo, cor, ano, origem_dados)
                         VALUES
                            (:condominio_id, :placa, :tipo_placa, :modelo, :cor, :ano, :origem)'
                    );
                    $stmtInsVeic->execute([
                        ':condominio_id' => $condominioId,
                        ':placa'         => $placaInfo['placa'],
                        ':tipo_placa'    => $placaInfo['tipo_placa'],
                        ':modelo'        => $modeloFinal,
                        ':cor'           => $corFinal,
                        ':ano'           => $anoVeiculo,
                        ':origem'        => $origemRegistro === 'LPR' ? 'API' : 'MANUAL',
                    ]);
                    $veiculoId = (int) $this->pdo->lastInsertId();
                }
            }

            // Valida e consome liberação prévia, se informada
            if ($liberacaoPreviaId !== null && $liberacaoPreviaId > 0) {
                $stmtPrevia = $this->pdo->prepare(
                    'SELECT id, status, validade_ate
                     FROM liberacoes_previas
                     WHERE id = :id AND condominio_id = :condominio_id
                     FOR UPDATE'
                );
                $stmtPrevia->execute([
                    ':id'            => $liberacaoPreviaId,
                    ':condominio_id' => $condominioId,
                ]);
                $previa = $stmtPrevia->fetch();

                if (!$previa || $previa['status'] !== 'APROVADA') {
                    throw new InvalidArgumentException('Liberação prévia inválida ou não aprovada.');
                }
                if ($previa['validade_ate'] !== null && strtotime((string) $previa['validade_ate']) < time()) {
                    throw new InvalidArgumentException('Liberação prévia expirada.');
                }

                $this->pdo->prepare(
                    "UPDATE liberacoes_previas SET status = 'UTILIZADA' WHERE id = :id"
                )->execute([':id' => $liberacaoPreviaId]);
            } else {
                $liberacaoPreviaId = null;
            }

            $stmtMov = $this->pdo->prepare(
                'INSERT INTO movimentacoes
                    (condominio_id, pessoa_id, terreno_destino_id, veiculo_id, liberacao_previa_id,
                     categoria, origem_registro, camera_lpr_id, confianca_ocr, status,
                     observacao, porteiro_entrada_id)
                 VALUES
                    (:condominio_id, :pessoa_id, :terreno_id, :veiculo_id, :previa_id,
                     :categoria, :origem, :camera_id, :confianca, :status,
                     :observacao, :porteiro_id)'
            );
            $stmtMov->execute([
                ':condominio_id' => $condominioId,
                ':pessoa_id'     => $pessoaId,
                ':terreno_id'    => $terrenoDestinoId,
                ':veiculo_id'    => $veiculoId,
                ':previa_id'     => $liberacaoPreviaId,
                ':categoria'     => $categoria,
                ':origem'        => $origemRegistro,
                ':camera_id'     => $cameraLprId,
                ':confianca'     => $confiancaOcr,
                ':status'        => 'EM_CIRCULACAO',
                ':observacao'    => $observacao !== null && trim($observacao) !== '' ? trim($observacao) : null,
                ':porteiro_id'   => $porteiroId,
            ]);
            $movimentacaoId = (int) $this->pdo->lastInsertId();

            $detalhes = json_encode([
                'pessoa_id'  => $pessoaId,
                'veiculo_id' => $veiculoId,
                'categoria'  => $categoria,
                'origem'     => $origemRegistro,
            ], JSON_UNESCAPED_UNICODE);

            $this->pdo->prepare(
                'INSERT INTO logs_auditoria
                    (condominio_id, usuario_id, acao, tabela_afetada, registro_id, detalhes_json, ip_origem)
                 VALUES
                    (:condominio_id, :usuario_id, :acao, :tabela, :registro_id, :detalhes, :ip)'
            )->execute([
                ':condominio_id' => $condominioId,
                ':usuario_id'    => $porteiroId,
                ':acao'          => 'REGISTRAR_ENTRADA',
                ':tabela'        => 'movimentacoes',
                ':registro_id'   => $movimentacaoId,
                ':detalhes'      => $detalhes,
                ':ip'            => $ipOrigem,
            ]);

            $this->pdo->commit();

            return [
                'movimentacao_id' => $movimentacaoId,
                'pessoa_id'       => $pessoaId,
                'veiculo_id'      => $veiculoId,
            ];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ($e instanceof InvalidArgumentException) {
                throw $e;
            }
            error_log('Erro em MovimentacaoService::registrarEntrada: ' . $e->getMessage());
            throw new RuntimeException('Não foi possível registrar a entrada.');
        }
    }

    public function registrarSaida(
        int $condominioId,
        int $porteiroId,
        int $movimentacaoId,
        ?string $ipOrigem = null
    ): void {
        if ($condominioId <= 0 || $porteiroId <= 0 || $movimentacaoId <= 0) {
            throw new InvalidArgumentException('Parâmetros inválidos para registrar saída.');
        }

        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare(
                "UPDATE movimentacoes
                 SET status = 'FINALIZADO',
                     data_hora_saida = NOW(),
                     porteiro_saida_id = :porteiro_id
                 WHERE id = :id
                   AND condominio_id = :condominio_id
                   AND status = 'EM_CIRCULACAO'"
            );
            $stmt->execute([
                ':porteiro_id'   => $porteiroId,
                ':id'            => $movimentacaoId,
                ':condominio_id' => $condominioId,
            ]);

            if ($stmt->rowCount() === 0) {
                throw new InvalidArgumentException('Movimentação não encontrada ou já finalizada.');
            }

            $this->pdo->prepare(
                'INSERT INTO logs_auditoria
                    (condominio_id, usuario_id, acao, tabela_afetada, registro_id, detalhes_json, ip_origem)
                 VALUES
                    (:condominio_id, :usuario_id, :acao, :tabela, :registro_id, :detalhes, :ip)'
            )->execute([
                ':condominio_id' => $condominioId,
                ':usuario_id'    => $porteiroId,
                ':acao'          => 'REGISTRAR_SAIDA',
                ':tabela'        => 'movimentacoes',
                ':registro_id'   => $movimentacaoId,
                ':detalhes'      => '{"status":"FINALIZADO"}',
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
            error_log('Erro em MovimentacaoService::registrarSaida: ' . $e->getMessage());
            throw new RuntimeException('Não foi possível registrar a saída.');
        }
    }
}