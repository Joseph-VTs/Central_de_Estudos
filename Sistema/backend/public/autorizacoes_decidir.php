<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/autoload.php';

use Portaria\Config\Conexao;
use Portaria\Service\AutorizacaoFrequenteService;

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['erro' => 'Método não permitido.']);
    exit;
}

session_start();

$perfil       = $_SESSION['perfil'] ?? 'SINDICO';
$condominioId = (int) ($_SESSION['condominio_id'] ?? 1);
$usuarioId    = (int) ($_SESSION['usuario_id'] ?? 0);

if ($usuarioId <= 0 || !in_array($perfil, ['DEV', 'SINDICO'], true)) {
    http_response_code(403);
    echo json_encode(['erro' => 'Apenas Síndico ou DEV podem aprovar/reprovar autorizações.']);
    exit;
}

$payload = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($payload)) {
    http_response_code(400);
    echo json_encode(['erro' => 'JSON inválido.']);
    exit;
}

try {
    $service = new AutorizacaoFrequenteService(Conexao::obterInstancia());
    $dados = $service->decidir(
        condominioId: $condominioId,
        usuarioId: $usuarioId,
        autorizacaoId: (int) ($payload['autorizacao_id'] ?? 0),
        decisao: (string) ($payload['decisao'] ?? ''),
        motivo: isset($payload['motivo']) ? (string) $payload['motivo'] : null,
        ipOrigem: $_SERVER['REMOTE_ADDR'] ?? null
    );

    echo json_encode(['ok' => true, 'dados' => $dados], JSON_UNESCAPED_UNICODE);
} catch (InvalidArgumentException $e) {
    http_response_code(422);
    echo json_encode(['erro' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('Erro em autorizacoes_decidir.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['erro' => 'Erro interno ao decidir autorização.'], JSON_UNESCAPED_UNICODE);
}