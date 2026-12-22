<?php
declare(strict_types=1);

namespace Portaria\Service;

use InvalidArgumentException;
use PDO;

final class ContratoConsultaService
{
    private const STATUS_VALIDOS = [
        'PENDENTE_ASSINATURA',
        'EM_ANALISE',
        'VALIDADO',
        'REJEITADO',
        'VENCIDO',
        'CANCELADO',
    ];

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
                    c.id,
                    c.tipo,
                    c.status,
                    c.data_inicio,
                    c.data_fim,
                    c.validado_em,
                    c.criado_em,
                    c.reserva_salao_id,
                    c.autorizacao_freq_id,
                    u_val.nome_usuario AS validado_por_nome,
                    ca.id AS ultimo_anexo_id,
                    ca.nome_original AS ultimo_anexo_nome,
                    ca.mime_type AS ultimo_anexo_mime,
                    ca.sha256_hash AS ultimo_anexo_sha256,
                    ca.enviado_em AS ultimo_anexo_em
                FROM contratos c
                LEFT JOIN usuarios u_val ON u_val.id = c.validado_por_id
                LEFT JOIN contrato_anexos ca ON ca.id = (
                    SELECT ca2.id
                    FROM contrato_anexos ca2
                    WHERE ca2.contrato_id = c.id
                    ORDER BY ca2.id DESC
                    LIMIT 1
                )
                WHERE c.condominio_id = :condominio_id';

        $params = [':condominio_id' => $condominioId];

        if ($status !== null && trim($status) !== '' && strtoupper(trim($status)) !== 'TODOS') {
            $statusUpper = strtoupper(trim($status));
            if (!in_array($statusUpper, self::STATUS_VALIDOS, true)) {
                throw new InvalidArgumentException('Filtro de status de contrato inválido.');
            }
            $sql .= ' AND c.status = :status';
            $params[':status'] = $statusUpper;
        }

        $sql .= ' ORDER BY FIELD(c.status, \'EM_ANALISE\', \'PENDENTE_ASSINATURA\', \'VALIDADO\', \'REJEITADO\', \'VENCIDO\', \'CANCELADO\'), c.id DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }
}