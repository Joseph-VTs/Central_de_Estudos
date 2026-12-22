<?php
declare(strict_types=1);

namespace Portaria\Service;

use finfo;
use InvalidArgumentException;
use PDO;
use RuntimeException;
use Throwable;

final class EncomendaService
{
    private const MIME_FOTO_PERMITIDOS = [
        'image/png'  => 'png',
        'image/jpeg' => 'jpg',
    ];

    private const TAMANHO_MAX_BYTES = 8 * 1024 * 1024; // 8 MB

    public function __construct(
        private readonly PDO $pdo,
        private readonly string $storageBasePath
    ) {}

    /**
     * Registra encomenda, salva foto volátil (14 a 21 dias), cria notificação e audita.
     *
     * @param ?array{name?: string, tmp_name?: string, error?: int, size?: int} $foto
     */
    public function registrarEncomenda(
        int $condominioId,
        int $porteiroId,
        int $terrenoId,
        ?int $pessoaDestinatariaId = null,
        ?string $apelidoUtilizado = null,
        ?string $transportadora = null,
        int $diasRetencaoFoto = 21,
        ?array $foto = null,
        ?string $ipOrigem = null
    ): array {
        if ($condominioId <= 0 || $porteiroId <= 0 || $terrenoId <= 0) {
            throw new InvalidArgumentException('Parâmetros de identificação inválidos.');
        }

        if ($diasRetencaoFoto < 14 || $diasRetencaoFoto > 21) {
            throw new InvalidArgumentException('A retenção da foto deve ser entre 14 e 21 dias.');
        }

        $caminhoRelativo = null;
        $caminhoAbsoluto = null;
        $fotoExpiraEm = null;

        if (is_array($foto) && ($foto['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            if (($foto['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
                throw new InvalidArgumentException('Falha no upload da foto da encomenda.');
            }

            $tmpName = (string) ($foto['tmp_name'] ?? '');
            if ($tmpName === '' || !is_uploaded_file($tmpName)) {
                throw new InvalidArgumentException('Foto de encomenda inválida.');
            }

            $tamanho = (int) ($foto['size'] ?? 0);
            if ($tamanho <= 0 || $tamanho > self::TAMANHO_MAX_BYTES) {
                throw new InvalidArgumentException('A foto deve ter entre 1 byte e 8 MB.');
            }

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = (string) $finfo->file($tmpName);
            if (!isset(self::MIME_FOTO_PERMITIDOS[$mime])) {
                throw new InvalidArgumentException('A foto da encomenda deve ser PNG ou JPEG.');
            }

            $ext = self::MIME_FOTO_PERMITIDOS[$mime];
            $subPasta = sprintf('encomendas/%d/%s', $condominioId, date('Y/m'));
            $pastaAbsoluta = rtrim($this->storageBasePath, "/\\") . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $subPasta);

            if (!is_dir($pastaAbsoluta) && !mkdir($pastaAbsoluta, 0750, true) && !is_dir($pastaAbsoluta)) {
                throw new RuntimeException('Não foi possível criar a pasta de encomendas.');
            }

            $nomeArquivo = sprintf('enc_%d_%s.%s', $terrenoId, bin2hex(random_bytes(8)), $ext);
            $caminhoAbsoluto = $pastaAbsoluta . DIRECTORY_SEPARATOR . $nomeArquivo;
            $caminhoRelativo = $subPasta . '/' . $nomeArquivo;

            if (!move_uploaded_file($tmpName, $caminhoAbsoluto)) {
                throw new RuntimeException('Falha ao salvar a foto da encomenda.');
            }

            $fotoExpiraEm = date('Y-m-d', strtotime("+{$diasRetencaoFoto} days"));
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

            $apelidoLimpo = $apelidoUtilizado !== null && trim($apelidoUtilizado) !== '' ? trim($apelidoUtilizado) : null;
            $transpLimpa  = $transportadora !== null && trim($transportadora) !== '' ? trim($transportadora) : null;

            $stmtEnc = $this->pdo->prepare(
                'INSERT INTO encomendas
                    (condominio_id, terreno_id, pessoa_destinataria_id, apelido_utilizado,
                     transportadora, caminho_foto, foto_expira_em, status, recebido_por_id)
                 VALUES
                    (:condominio_id, :terreno_id, :pessoa_id, :apelido,
                     :transportadora, :caminho_foto, :expira_em, :status, :recebido_por)'
            );
            $stmtEnc->execute([
                ':condominio_id'  => $condominioId,
                ':terreno_id'     => $terrenoId,
                ':pessoa_id'      => $pessoaDestinatariaId ?: null,
                ':apelido'        => $apelidoLimpo,
                ':transportadora' => $transpLimpa,
                ':caminho_foto'   => $caminhoRelativo,
                ':expira_em'      => $fotoExpiraEm,
                ':status'         => 'AGUARDANDO_RETIRADA',
                ':recebido_por'   => $porteiroId,
            ]);
            $encomendaId = (int) $this->pdo->lastInsertId();

            // Notifica usuários MORADOR vinculados ao terreno ativo
            $stmtMoradores = $this->pdo->prepare(
                'SELECT DISTINCT u.id AS usuario_id
                 FROM morador_terreno_vinculos mtv
                 INNER JOIN usuarios u
                     ON u.pessoa_id = mtv.pessoa_id
                    AND u.condominio_id = :condominio_id
                    AND u.perfil = \'MORADOR\'
                    AND u.ativo = 1
                 WHERE mtv.terreno_id = :terreno_id
                   AND mtv.ativo = 1
                   AND mtv.data_fim IS NULL'
            );
            $stmtMoradores->execute([
                ':condominio_id' => $condominioId,
                ':terreno_id'    => $terrenoId,
            ]);
            $usuariosDestino = $stmtMoradores->fetchAll(PDO::FETCH_COLUMN);

            $mensagem = 'Chegou uma encomenda na portaria';
            if ($transpLimpa !== null) {
                $mensagem .= " ({$transpLimpa})";
            }
            if ($apelidoLimpo !== null) {
                $mensagem .= " para {$apelidoLimpo}";
            }
            $mensagem .= '.';

            $stmtNotif = $this->pdo->prepare(
                'INSERT INTO notificacoes
                    (condominio_id, usuario_destino_id, titulo, mensagem, tipo, referencia_id, lida)
                 VALUES
                    (:condominio_id, :usuario_id, :titulo, :mensagem, \'ENCOMENDA\', :ref_id, 0)'
            );
            foreach ($usuariosDestino as $uid) {
                $stmtNotif->execute([
                    ':condominio_id' => $condominioId,
                    ':usuario_id'    => (int) $uid,
                    ':titulo'        => 'Nova encomenda na portaria',
                    ':mensagem'      => $mensagem,
                    ':ref_id'        => $encomendaId,
                ]);
            }

            $detalhes = json_encode([
                'encomenda_id'   => $encomendaId,
                'terreno_id'     => $terrenoId,
                'foto_expira_em' => $fotoExpiraEm,
                'notificados'    => count($usuariosDestino),
            ], JSON_UNESCAPED_UNICODE);

            $this->pdo->prepare(
                'INSERT INTO logs_auditoria
                    (condominio_id, usuario_id, acao, tabela_afetada, registro_id, detalhes_json, ip_origem)
                 VALUES
                    (:condominio_id, :usuario_id, :acao, :tabela, :registro_id, :detalhes, :ip)'
            )->execute([
                ':condominio_id' => $condominioId,
                ':usuario_id'    => $porteiroId,
                ':acao'          => 'REGISTRAR_ENCOMENDA',
                ':tabela'        => 'encomendas',
                ':registro_id'   => $encomendaId,
                ':detalhes'      => $detalhes,
                ':ip'            => $ipOrigem,
            ]);

            $this->pdo->commit();

            return [
                'encomenda_id'   => $encomendaId,
                'foto_expira_em' => $fotoExpiraEm,
                'notificados'    => count($usuariosDestino),
            ];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ($caminhoAbsoluto !== null && is_file($caminhoAbsoluto)) {
                @unlink($caminhoAbsoluto);
            }
            if ($e instanceof InvalidArgumentException) {
                throw $e;
            }
            error_log('Erro em EncomendaService::registrarEncomenda: ' . $e->getMessage());
            throw new RuntimeException('Não foi possível registrar a encomenda.');
        }
    }
}