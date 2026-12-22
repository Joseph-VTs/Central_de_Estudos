<?php
declare(strict_types=1);

namespace Portaria\Service;

use finfo;
use InvalidArgumentException;
use PDO;
use RuntimeException;
use Throwable;

final class ContratoService
{
    private const MIME_PERMITIDOS = [
        'application/pdf' => 'pdf',
        'image/png'       => 'png',
        'image/jpeg'      => 'jpg',
    ];

    private const TAMANHO_MAX_BYTES = 10 * 1024 * 1024; // 10 MB

    public function __construct(
        private readonly PDO $pdo,
        private readonly string $storageBasePath
    ) {}

    /**
     * Guarda anexo assinado fora do webroot, regista hash SHA-256 e audita.
     *
     * @param array{
     *   name?: string,
     *   type?: string,
     *   tmp_name?: string,
     *   error?: int,
     *   size?: int
     * } $arquivo
     * @return array{anexo_id: int, sha256: string, caminho_relativo: string}
     */
    public function anexarContratoAssinado(
        int $condominioId,
        int $usuarioId,
        int $contratoId,
        array $arquivo,
        ?string $ipOrigem = null
    ): array {
        if ($condominioId <= 0 || $usuarioId <= 0 || $contratoId <= 0) {
            throw new InvalidArgumentException('Parâmetros de identificação inválidos.');
        }

        if (($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('Falha no upload do ficheiro.');
        }

        $tmpName = (string) ($arquivo['tmp_name'] ?? '');
        if ($tmpName === '' || !is_uploaded_file($tmpName)) {
            throw new InvalidArgumentException('Ficheiro de upload inválido.');
        }

        $tamanho = (int) ($arquivo['size'] ?? 0);
        if ($tamanho <= 0 || $tamanho > self::TAMANHO_MAX_BYTES) {
            throw new InvalidArgumentException('O ficheiro deve ter entre 1 byte e 10 MB.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeDetectado = (string) $finfo->file($tmpName);
        if (!isset(self::MIME_PERMITIDOS[$mimeDetectado])) {
            throw new InvalidArgumentException('Formato não permitido. Use apenas PDF, PNG ou JPEG.');
        }

        $extensao = self::MIME_PERMITIDOS[$mimeDetectado];
        $sha256 = hash_file('sha256', $tmpName);
        if ($sha256 === false) {
            throw new RuntimeException('Não foi possível calcular o hash SHA-256.');
        }

        $nomeOriginal = basename((string) ($arquivo['name'] ?? "contrato.{$extensao}"));
        $nomeOriginal = preg_replace('/[^\p{L}\p{N}\._\- ]/u', '_', $nomeOriginal) ?? "contrato.{$extensao}";

        $subPasta = sprintf('contratos/%d/%s', $condominioId, date('Y/m'));
        $pastaAbsoluta = rtrim($this->storageBasePath, "/\\") . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $subPasta);

        if (!is_dir($pastaAbsoluta) && !mkdir($pastaAbsoluta, 0750, true) && !is_dir($pastaAbsoluta)) {
            throw new RuntimeException('Não foi possível criar a pasta de armazenamento.');
        }

        $nomeFicheiro = sprintf('ct_%d_%s.%s', $contratoId, bin2hex(random_bytes(8)), $extensao);
        $caminhoAbsoluto = $pastaAbsoluta . DIRECTORY_SEPARATOR . $nomeFicheiro;
        $caminhoRelativo = $subPasta . '/' . $nomeFicheiro;

        if (!move_uploaded_file($tmpName, $caminhoAbsoluto)) {
            throw new RuntimeException('Falha ao mover o ficheiro para o armazenamento.');
        }

        $this->pdo->beginTransaction();

        try {
            $stmtContrato = $this->pdo->prepare(
                'SELECT id, status FROM contratos WHERE id = :id AND condominio_id = :condominio_id FOR UPDATE'
            );
            $stmtContrato->execute([
                ':id'            => $contratoId,
                ':condominio_id' => $condominioId,
            ]);
            $contrato = $stmtContrato->fetch();
            if (!$contrato) {
                throw new InvalidArgumentException('Contrato não encontrado para este condomínio.');
            }

            $stmtAnexo = $this->pdo->prepare(
                'INSERT INTO contrato_anexos
                    (contrato_id, caminho_arquivo, nome_original, mime_type, tamanho_bytes, sha256_hash, enviado_por_id)
                 VALUES
                    (:contrato_id, :caminho, :nome_orig, :mime, :tamanho, :hash, :enviado_por)'
            );
            $stmtAnexo->execute([
                ':contrato_id' => $contratoId,
                ':caminho'     => $caminhoRelativo,
                ':nome_orig'   => $nomeOriginal,
                ':mime'        => $mimeDetectado,
                ':tamanho'     => $tamanho,
                ':hash'        => $sha256,
                ':enviado_por' => $usuarioId,
            ]);
            $anexoId = (int) $this->pdo->lastInsertId();

            $this->pdo->prepare(
                "UPDATE contratos
                 SET status = 'EM_ANALISE'
                 WHERE id = :id AND condominio_id = :condominio_id"
            )->execute([
                ':id'            => $contratoId,
                ':condominio_id' => $condominioId,
            ]);

            $detalhes = json_encode([
                'contrato_id' => $contratoId,
                'anexo_id'    => $anexoId,
                'mime_type'   => $mimeDetectado,
                'sha256'      => $sha256,
            ], JSON_UNESCAPED_UNICODE);

            $this->pdo->prepare(
                'INSERT INTO logs_auditoria
                    (condominio_id, usuario_id, acao, tabela_afetada, registro_id, detalhes_json, ip_origem)
                 VALUES
                    (:condominio_id, :usuario_id, :acao, :tabela, :registro_id, :detalhes, :ip)'
            )->execute([
                ':condominio_id' => $condominioId,
                ':usuario_id'    => $usuarioId,
                ':acao'          => 'ANEXAR_CONTRATO_ASSINADO',
                ':tabela'        => 'contrato_anexos',
                ':registro_id'   => $anexoId,
                ':detalhes'      => $detalhes,
                ':ip'            => $ipOrigem,
            ]);

            $this->pdo->commit();

            return [
                'anexo_id'         => $anexoId,
                'sha256'           => $sha256,
                'caminho_relativo' => $caminhoRelativo,
            ];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if (is_file($caminhoAbsoluto)) {
                @unlink($caminhoAbsoluto);
            }
            if ($e instanceof InvalidArgumentException) {
                throw $e;
            }
            error_log('Erro em ContratoService::anexarContratoAssinado: ' . $e->getMessage());
            throw new RuntimeException('Não foi possível registar o anexo do contrato.');
        }
    }
}