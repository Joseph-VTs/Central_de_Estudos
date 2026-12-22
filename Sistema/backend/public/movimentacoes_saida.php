<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/autoload.php';

use Portaria\Config\Conexao;
use Portaria\Service\MovimentacaoService;

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['erro' => 'Método não permitido.']);
    exit;
}

session_start();

$perfil       = $_SESSION['perfil'] ?? 'DEFAULT';
$condominioId = (int) ($_SESSION['condominio_id'] ?? 1);
$usuarioId    = (int) ($_SESSION['usuario_id'] ?? 4);

if (!in_array($perfil, ['DEV', 'SINDICO', 'ADM', 'DEFAULT'], true)) {
    http_response_code(403);
    echo json_encode(['erro' => 'Sem permissão para registrar saída.']);
    exit;
}

$payload = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($payload)) {
    http_response_code(400);
    echo json_encode(['erro' => 'JSON inválido.']);
    exit;
}

try {
    $service = new MovimentacaoService(Conexao::obterInstancia());
    $service->registrarSaida(
        condominioId: $condominioId,
        porteiroId: $usuarioId,
        movimentacaoId: (int) ($payload['movimentacao_id'] ?? 0),
        ipOrigem: $_SERVER['REMOTE_ADDR'] ?? null
    );

    echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE);
} catch (InvalidArgumentException $e) {
    http_response_code(422);
    echo json_encode(['erro' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['erro' => 'Erro interno ao registrar saída.'], JSON_UNESCAPED_UNICODE);
}