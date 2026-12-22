<?php
declare(strict_types=1);

namespace Portaria\Service;

use InvalidArgumentException;
use PDO;
use Portaria\Validation\PessoaValidator;
use RuntimeException;
use Throwable;

final class MoradorService
{
    private const TIPOS_VINCULO = ['PROPRIETARIO', 'INQUILINO', 'PARENTESCO'];

    public function __construct(private readonly PDO $pdo) {}

    /**
     * Cadastra (ou reaproveita) pessoa, cria vínculo ativo no terreno e registra auditoria.
     *
     * @return array{pessoa_id: int, vinculo_id: int}
     */
    public function cadastrarMorador(
        int $condominioId,
        int $usuarioExecutorId,
        string $nomeCompleto,
        string $tipoDocumento,
        string $numeroDocumento,
        int $terrenoId,
        string $tipoVinculo,
        ?string $telefone = null,
        ?string $email = null,
        ?string $dataInicio = null,
        ?string $ipOrigem = null
    ): array {
        if ($condominioId <= 0 || $usuarioExecutorId <= 0 || $terrenoId <= 0) {
            throw new InvalidArgumentException('Parâmetros de identificação inválidos.');
        }

        $tipoVinculo = strtoupper(trim($tipoVinculo));
        if (!in_array($tipoVinculo, self::TIPOS_VINCULO, true)) {
            throw new InvalidArgumentException('Tipo de vínculo inválido.');
        }

        $nomeValidado = PessoaValidator::validarNome($nomeCompleto);
        $tipoDoc = strtoupper(trim($tipoDocumento));
        $docNormalizado = PessoaValidator::normalizarDocumento($tipoDoc, $numeroDocumento);
        $dataInicio = $dataInicio ?? date('Y-m-d');

        $telefoneLimpo = $telefone !== null && trim($telefone) !== ''
            ? preg_replace('/\D/', '', $telefone)
            : null;
        $emailLimpo = $email !== null && trim($email) !== ''
            ? filter_var(trim($email), FILTER_VALIDATE_EMAIL) ?: throw new InvalidArgumentException('E-mail inválido.')
            : null;

        $this->pdo->beginTransaction();

        try {
            // Confere se o terreno pertence ao mesmo condomínio
            $stmtTerreno = $this->pdo->prepare(
                'SELECT id FROM terrenos WHERE id = :id AND condominio_id = :condominio_id AND ativo = 1'
            );
            $stmtTerreno->execute([
                ':id'            => $terrenoId,
                ':condominio_id' => $condominioId,
            ]);
            if (!$stmtTerreno->fetch()) {
                throw new InvalidArgumentException('Terreno não encontrado para este condomínio.');
            }

            // Verifica se a pessoa já existe no condomínio pelo documento
            $stmtBusca = $this->pdo->prepare(
                'SELECT id FROM pessoas
                 WHERE condominio_id = :condominio_id
                   AND tipo_documento = :tipo_doc
                   AND numero_documento = :num_doc
                 LIMIT 1'
            );
            $stmtBusca->execute([
                ':condominio_id' => $condominioId,
                ':tipo_doc'      => $tipoDoc,
                ':num_doc'       => $docNormalizado,
            ]);
            $existente = $stmtBusca->fetch();

            if ($existente) {
                $pessoaId = (int) $existente['id'];
                $stmtUpdate = $this->pdo->prepare(
                    'UPDATE pessoas
                     SET nome_completo = :nome,
                         telefone = COALESCE(:telefone, telefone),
                         email = COALESCE(:email, email)
                     WHERE id = :id AND condominio_id = :condominio_id'
                );
                $stmtUpdate->execute([
                    ':nome'          => $nomeValidado,
                    ':telefone'      => $telefoneLimpo,
                    ':email'         => $emailLimpo,
                    ':id'            => $pessoaId,
                    ':condominio_id' => $condominioId,
                ]);
            } else {
                $stmtInsert = $this->pdo->prepare(
                    'INSERT INTO pessoas
                        (condominio_id, nome_completo, tipo_documento, numero_documento, telefone, email)
                     VALUES
                        (:condominio_id, :nome, :tipo_doc, :num_doc, :telefone, :email)'
                );
                $stmtInsert->execute([
                    ':condominio_id' => $condominioId,
                    ':nome'          => $nomeValidado,
                    ':tipo_doc'      => $tipoDoc,
                    ':num_doc'       => $docNormalizado,
                    ':telefone'      => $telefoneLimpo,
                    ':email'         => $emailLimpo,
                ]);
                $pessoaId = (int) $this->pdo->lastInsertId();
            }

            // Impede vínculo ativo duplicado da mesma pessoa no mesmo terreno
            $stmtDup = $this->pdo->prepare(
                'SELECT id FROM morador_terreno_vinculos
                 WHERE pessoa_id = :pessoa_id
                   AND terreno_id = :terreno_id
                   AND ativo = 1
                   AND data_fim IS NULL
                 LIMIT 1'
            );
            $stmtDup->execute([
                ':pessoa_id'  => $pessoaId,
                ':terreno_id' => $terrenoId,
            ]);
            if ($stmtDup->fetch()) {
                throw new InvalidArgumentException('Esta pessoa já possui vínculo ativo neste terreno.');
            }

            $stmtVinculo = $this->pdo->prepare(
                'INSERT INTO morador_terreno_vinculos
                    (pessoa_id, terreno_id, tipo_vinculo, data_inicio, data_fim, ativo)
                 VALUES
                    (:pessoa_id, :terreno_id, :tipo_vinculo, :data_inicio, NULL, 1)'
            );
            $stmtVinculo->execute([
                ':pessoa_id'    => $pessoaId,
                ':terreno_id'   => $terrenoId,
                ':tipo_vinculo'=> $tipoVinculo,
                ':data_inicio'  => $dataInicio,
            ]);
            $vinculoId = (int) $this->pdo->lastInsertId();

            $detalhes = json_encode([
                'terreno_id'    => $terrenoId,
                'tipo_vinculo'  => $tipoVinculo,
                'tipo_documento'=> $tipoDoc,
            ], JSON_UNESCAPED_UNICODE);

            $stmtAudit = $this->pdo->prepare(
                'INSERT INTO logs_auditoria
                    (condominio_id, usuario_id, acao, tabela_afetada, registro_id, detalhes_json, ip_origem)
                 VALUES
                    (:condominio_id, :usuario_id, :acao, :tabela, :registro_id, :detalhes, :ip)'
            );
            $stmtAudit->execute([
                ':condominio_id' => $condominioId,
                ':usuario_id'    => $usuarioExecutorId,
                ':acao'          => 'CADASTRAR_MORADOR_VINCULO',
                ':tabela'        => 'morador_terreno_vinculos',
                ':registro_id'   => $vinculoId,
                ':detalhes'      => $detalhes,
                ':ip'            => $ipOrigem,
            ]);

            $this->pdo->commit();

            return [
                'pessoa_id'  => $pessoaId,
                'vinculo_id' => $vinculoId,
            ];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ($e instanceof InvalidArgumentException) {
                throw $e;
            }
            error_log('Erro em MoradorService::cadastrarMorador: ' . $e->getMessage());
            throw new RuntimeException('Não foi possível concluir o cadastro do morador.');
        }
    }
}