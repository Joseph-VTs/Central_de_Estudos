<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/autoload.php';

use Portaria\Config\Conexao;
use Portaria\Service\ReservaSalaoService;

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['erro' => 'Método não permitido.']);
    exit;
}

session_start();

$perfil       = $_SESSION['perfil'] ?? 'MORADOR';
$condominioId = (int) ($_SESSION['condominio_id'] ?? 1);
$usuarioId    = (int) ($_SESSION['usuario_id'] ?? 0);

if ($usuarioId <= 0 || !in_array($perfil, ['DEV', 'SINDICO', 'ADM', 'MORADOR'], true)) {
    http_response_code(403);
    echo json_encode(['erro' => 'Sem permissão para solicitar reserva.']);
    exit;
}

$payload = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($payload)) {
    http_response_code(400);
    echo json_encode(['erro' => 'JSON inválido.']);
    exit;
}

try {
    $service = new ReservaSalaoService(Conexao::obterInstancia());
    $dados = $service->solicitar(
        condominioId: $condominioId,
        usuarioId: $usuarioId,
        terrenoId: (int) ($payload['terreno_id'] ?? 0),
        dataReserva: (string) ($payload['data_reserva'] ?? ''),
        horaInicio: (string) ($payload['hora_inicio'] ?? ''),
        horaFim: (string) ($payload['hora_fim'] ?? ''),
        observacao: isset($payload['observacao']) ? (string) $payload['observacao'] : null,
        ipOrigem: $_SERVER['REMOTE_ADDR'] ?? null
    );

    http_response_code(201);
    echo json_encode(['ok' => true, 'dados' => $dados], JSON_UNESCAPED_UNICODE);
} catch (InvalidArgumentException $e) {
    http_response_code(422);
    echo json_encode(['erro' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('Erro em reservas_solicitar.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['erro' => 'Erro interno ao solicitar reserva.'], JSON_UNESCAPED_UNICODE);
}