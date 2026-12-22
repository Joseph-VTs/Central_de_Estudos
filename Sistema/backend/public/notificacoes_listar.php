<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/autoload.php';

use Portaria\Config\Conexao;
use Portaria\Service\NotificacaoService;

header('Content-Type: application/json; charset=utf-8');
session_start();

$usuarioId    = (int) ($_SESSION['usuario_id'] ?? 0);
$condominioId = (int) ($_SESSION['condominio_id'] ?? 1);

if ($usuarioId <= 0) {
    http_response_code(401);
    echo json_encode(['erro' => 'Sessão não autenticada.']);
    exit;
}

try {
    $service = new NotificacaoService(Conexao::obterInstancia());
    $dados = $service->listarParaUsuario($condominioId, $usuarioId, (int) ($_GET['limite'] ?? 20));
    echo json_encode(['ok' => true, 'dados' => $dados], JSON_UNESCAPED_UNICODE);
} catch (InvalidArgumentException $e) {
    http_response_code(422);
    echo json_encode(['erro' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('Erro em notificacoes_listar.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['erro' => 'Erro interno ao carregar notificações.'], JSON_UNESCAPED_UNICODE);
}