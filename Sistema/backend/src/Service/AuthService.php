<?php
declare(strict_types=1);

namespace Portaria\Service;

use InvalidArgumentException;
use PDO;
use RuntimeException;

final class AuthService
{
    public function __construct(private readonly PDO $pdo) {}

    /**
     * @return array{
     *   usuario_id: int,
     *   condominio_id: ?int,
     *   pessoa_id: ?int,
     *   nome_usuario: string,
     *   perfil: string,
     *   eh_porteiro: int
     * }
     */
    public function autenticar(string $login, string $senha, ?string $ipOrigem = null): array
    {
        $loginNormalizado = strtolower(trim($login));
        if ($loginNormalizado === '' || $senha === '') {
            throw new InvalidArgumentException('Login e senha são obrigatórios.');
        }

        $stmt = $this->pdo->prepare(
            'SELECT id, condominio_id, pessoa_id, nome_usuario, senha_hash, perfil, eh_porteiro, ativo
             FROM usuarios
             WHERE LOWER(login) = :login
             LIMIT 1'
        );
        $stmt->execute([':login' => $loginNormalizado]);
        $usuario = $stmt->fetch();

        if (!$usuario || (int) $usuario['ativo'] !== 1) {
            $this->registrarAuditoria(null, null, 'LOGIN_FALHA', $loginNormalizado, $ipOrigem);
            throw new RuntimeException('Credenciais inválidas ou usuário inativo.');
        }

        if (!password_verify($senha, (string) $usuario['senha_hash'])) {
            $this->registrarAuditoria(
                condominioId: $usuario['condominio_id'] !== null ? (int) $usuario['condominio_id'] : null,
                usuarioId: (int) $usuario['id'],
                acao: 'LOGIN_FALHA_SENHA',
                loginTentado: $loginNormalizado,
                ipOrigem: $ipOrigem
            );
            throw new RuntimeException('Credenciais inválidas ou usuário inativo.');
        }

        // Se for SINDICO, exige mandato ativo para evitar acesso de ex-síndico
        if ($usuario['perfil'] === 'SINDICO' && $usuario['condominio_id'] !== null) {
            $stmtMandato = $this->pdo->prepare(
                'SELECT id FROM mandatos_sindico
                 WHERE condominio_id = :condominio_id
                   AND usuario_id = :usuario_id
                   AND ativo = 1
                   AND data_fim IS NULL
                 LIMIT 1'
            );
            $stmtMandato->execute([
                ':condominio_id' => (int) $usuario['condominio_id'],
                ':usuario_id'    => (int) $usuario['id'],
            ]);
            if (!$stmtMandato->fetch()) {
                throw new RuntimeException('Mandato de síndico encerrado para este condomínio.');
            }
        }

        $this->pdo->prepare('UPDATE usuarios SET ultimo_acesso_em = NOW() WHERE id = :id')
            ->execute([':id' => (int) $usuario['id']]);

        $this->registrarAuditoria(
            condominioId: $usuario['condominio_id'] !== null ? (int) $usuario['condominio_id'] : null,
            usuarioId: (int) $usuario['id'],
            acao: 'LOGIN_SUCESSO',
            loginTentado: $loginNormalizado,
            ipOrigem: $ipOrigem
        );

        return [
            'usuario_id'    => (int) $usuario['id'],
            'condominio_id' => $usuario['condominio_id'] !== null ? (int) $usuario['condominio_id'] : null,
            'pessoa_id'     => $usuario['pessoa_id'] !== null ? (int) $usuario['pessoa_id'] : null,
            'nome_usuario'  => (string) $usuario['nome_usuario'],
            'perfil'        => (string) $usuario['perfil'],
            'eh_porteiro'   => (int) $usuario['eh_porteiro'],
        ];
    }

    private function registrarAuditoria(
        ?int $condominioId,
        ?int $usuarioId,
        string $acao,
        string $loginTentado,
        ?string $ipOrigem
    ): void {
        $detalhes = json_encode(['login' => $loginTentado], JSON_UNESCAPED_UNICODE);

        $stmt = $this->pdo->prepare(
            'INSERT INTO logs_auditoria
                (condominio_id, usuario_id, acao, tabela_afetada, registro_id, detalhes_json, ip_origem)
             VALUES
                (:condominio_id, :usuario_id, :acao, :tabela, :registro_id, :detalhes, :ip)'
        );
        $stmt->execute([
            ':condominio_id' => $condominioId,
            ':usuario_id'    => $usuarioId,
            ':acao'          => $acao,
            ':tabela'        => 'usuarios',
            ':registro_id'   => $usuarioId,
            ':detalhes'      => $detalhes,
            ':ip'            => $ipOrigem,
        ]);
    }
}