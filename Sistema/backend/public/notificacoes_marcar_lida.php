<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/autoload.php';

use Portaria\Config\Conexao;
use Portaria\Service\NotificacaoService;

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['erro' => 'Método não permitido.']);
    exit;
}

session_start();

$usuarioId    = (int) ($_SESSION['usuario_id'] ?? 0);
$condominioId = (int) ($_SESSION['condominio_id'] ?? 1);

if ($usuarioId <= 0) {
    http_response_code(401);
    echo json_encode(['erro' => 'Sessão não autenticada.']);
    exit;
}

$payload = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($payload)) {
    $payload = [];
}

try {
    $notificacaoId = isset($payload['notificacao_id']) && $payload['notificacao_id'] !== ''
        ? (int) $payload['notificacao_id']
        : null;

    $service = new NotificacaoService(Conexao::obterInstancia());
    $atualizadas = $service->marcarComoLida($condominioId, $usuarioId, $notificacaoId);

    echo json_encode(['ok' => true, 'atualizadas' => $atualizadas], JSON_UNESCAPED_UNICODE);
} catch (InvalidArgumentException $e) {
    http_response_code(422);
    echo json_encode(['erro' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('Erro em notificacoes_marcar_lida.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['erro' => 'Erro interno ao atualizar notificação.'], JSON_UNESCAPED_UNICODE);
}