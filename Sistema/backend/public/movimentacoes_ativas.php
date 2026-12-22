<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/autoload.php';

use Portaria\Config\Conexao;

header('Content-Type: application/json; charset=utf-8');
session_start();

$perfil       = $_SESSION['perfil'] ?? 'DEFAULT';
$condominioId = (int) ($_SESSION['condominio_id'] ?? 1);

if (!in_array($perfil, ['DEV', 'SINDICO', 'ADM', 'DEFAULT'], true)) {
    http_response_code(403);
    echo json_encode(['erro' => 'Sem permissão.']);
    exit;
}

$pdo = Conexao::obterInstancia();
$stmt = $pdo->prepare(
    "SELECT
        m.id,
        m.categoria,
        m.origem_registro,
        m.observacao,
        m.data_hora_entrada,
        p.nome_completo,
        p.tipo_documento,
        p.numero_documento,
        v.placa,
        v.tipo_placa,
        r.nome AS rua,
        t.bloco,
        t.numero_lote,
        t.numero_casa
     FROM movimentacoes m
     INNER JOIN pessoas p ON p.id = m.pessoa_id
     LEFT JOIN veiculos v ON v.id = m.veiculo_id
     LEFT JOIN terrenos t ON t.id = m.terreno_destino_id
     LEFT JOIN ruas r ON r.id = t.rua_id
     WHERE m.condominio_id = :condominio_id
       AND m.status = 'EM_CIRCULACAO'
     ORDER BY m.data_hora_entrada DESC"
);
$stmt->execute([':condominio_id' => $condominioId]);

echo json_encode(['ok' => true, 'dados' => $stmt->fetchAll()], JSON_UNESCAPED_UNICODE);