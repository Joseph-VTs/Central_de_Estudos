<?php
declare(strict_types=1);

namespace Portaria\Service;

use InvalidArgumentException;
use PDO;

final class NotificacaoService
{
    public function __construct(private readonly PDO $pdo) {}

    /**
     * @return array{nao_lidas: int, itens: array<int, array<string, mixed>>}
     */
    public function listarParaUsuario(int $condominioId, int $usuarioId, int $limite = 20): array
    {
        if ($condominioId <= 0 || $usuarioId <= 0) {
            throw new InvalidArgumentException('Identificação de condomínio ou usuário inválida.');
        }

        $limite = max(1, min($limite, 100));

        $stmtCount = $this->pdo->prepare(
            'SELECT COUNT(*)
             FROM notificacoes
             WHERE condominio_id = :condominio_id
               AND usuario_destino_id = :usuario_id
               AND lida = 0'
        );
        $stmtCount->execute([
            ':condominio_id' => $condominioId,
            ':usuario_id'    => $usuarioId,
        ]);
        $naoLidas = (int) $stmtCount->fetchColumn();

        $stmt = $this->pdo->prepare(
            'SELECT id, titulo, mensagem, tipo, referencia_id, lida, criado_em
             FROM notificacoes
             WHERE condominio_id = :condominio_id
               AND usuario_destino_id = :usuario_id
             ORDER BY lida ASC, criado_em DESC
             LIMIT :limite'
        );
        $stmt->bindValue(':condominio_id', $condominioId, PDO::PARAM_INT);
        $stmt->bindValue(':usuario_id', $usuarioId, PDO::PARAM_INT);
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'nao_lidas' => $naoLidas,
            'itens'     => $stmt->fetchAll(),
        ];
    }

    public function marcarComoLida(int $condominioId, int $usuarioId, ?int $notificacaoId = null): int
    {
        if ($condominioId <= 0 || $usuarioId <= 0) {
            throw new InvalidArgumentException('Identificação de condomínio ou usuário inválida.');
        }

        if ($notificacaoId !== null && $notificacaoId > 0) {
            $stmt = $this->pdo->prepare(
                'UPDATE notificacoes
                 SET lida = 1
                 WHERE id = :id
                   AND condominio_id = :condominio_id
                   AND usuario_destino_id = :usuario_id'
            );
            $stmt->execute([
                ':id'            => $notificacaoId,
                ':condominio_id' => $condominioId,
                ':usuario_id'    => $usuarioId,
            ]);
            return $stmt->rowCount();
        }

        $stmt = $this->pdo->prepare(
            'UPDATE notificacoes
             SET lida = 1
             WHERE condominio_id = :condominio_id
               AND usuario_destino_id = :usuario_id
               AND lida = 0'
        );
        $stmt->execute([
            ':condominio_id' => $condominioId,
            ':usuario_id'    => $usuarioId,
        ]);
        return $stmt->rowCount();
    }
}