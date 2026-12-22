<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/autoload.php';

use Portaria\Config\Conexao;
use Portaria\Service\ContratoValidacaoService;

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['erro' => 'Método não permitido.']);
    exit;
}

session_start();

$perfil       = $_SESSION['perfil'] ?? 'SINDICO';
$condominioId = (int) ($_SESSION['condominio_id'] ?? 1);
$usuarioId    = (int) ($_SESSION['usuario_id'] ?? 2);

if (!in_array($perfil, ['DEV', 'SINDICO'], true)) {
    http_response_code(403);
    echo json_encode(['erro' => 'Apenas Síndico ou DEV podem validar/rejeitar contratos.']);
    exit;
}

$payload = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($payload)) {
    http_response_code(400);
    echo json_encode(['erro' => 'JSON inválido.']);
    exit;
}

try {
    $service = new ContratoValidacaoService(Conexao::obterInstancia());
    $dados = $service->decidirContrato(
        condominioId: $condominioId,
        usuarioId: $usuarioId,
        contratoId: (int) ($payload['contrato_id'] ?? 0),
        decisao: (string) ($payload['decisao'] ?? ''),
        dataInicio: isset($payload['data_inicio']) ? (string) $payload['data_inicio'] : null,
        duracaoDias: isset($payload['duracao_dias']) ? (int) $payload['duracao_dias'] : null,
        motivo: isset($payload['motivo']) ? (string) $payload['motivo'] : null,
        ipOrigem: $_SERVER['REMOTE_ADDR'] ?? null
    );

    echo json_encode(['ok' => true, 'dados' => $dados], JSON_UNESCAPED_UNICODE);
} catch (InvalidArgumentException $e) {
    http_response_code(422);
    echo json_encode(['erro' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['erro' => 'Erro interno ao validar contrato.'], JSON_UNESCAPED_UNICODE);
}