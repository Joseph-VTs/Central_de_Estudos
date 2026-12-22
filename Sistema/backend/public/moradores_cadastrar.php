<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/autoload.php';

use Portaria\Config\Conexao;
use Portaria\Service\MoradorService;

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['erro' => 'Método não permitido.']);
    exit;
}

session_start();

$perfilUsuario = $_SESSION['perfil'] ?? 'SINDICO';
$condominioId  = (int) ($_SESSION['condominio_id'] ?? 1);
$usuarioId     = (int) ($_SESSION['usuario_id'] ?? 2);

if (!in_array($perfilUsuario, ['DEV', 'SINDICO', 'ADM'], true)) {
    http_response_code(403);
    echo json_encode(['erro' => 'Sem permissão para cadastrar moradores.']);
    exit;
}

$payload = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($payload)) {
    http_response_code(400);
    echo json_encode(['erro' => 'JSON inválido.']);
    exit;
}

try {
    $service = new MoradorService(Conexao::obterInstancia());

    $resultado = $service->cadastrarMorador(
        condominioId: $condominioId,
        usuarioExecutorId: $usuarioId,
        nomeCompleto: (string) ($payload['nome_completo'] ?? ''),
        tipoDocumento: (string) ($payload['tipo_documento'] ?? ''),
        numeroDocumento: (string) ($payload['numero_documento'] ?? ''),
        terrenoId: (int) ($payload['terreno_id'] ?? 0),
        tipoVinculo: (string) ($payload['tipo_vinculo'] ?? ''),
        telefone: isset($payload['telefone']) ? (string) $payload['telefone'] : null,
        email: isset($payload['email']) ? (string) $payload['email'] : null,
        dataInicio: isset($payload['data_inicio']) ? (string) $payload['data_inicio'] : null,
        ipOrigem: $_SERVER['REMOTE_ADDR'] ?? null
    );

    http_response_code(201);
    echo json_encode(['ok' => true, 'dados' => $resultado], JSON_UNESCAPED_UNICODE);
} catch (InvalidArgumentException $e) {
    http_response_code(422);
    echo json_encode(['erro' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['erro' => 'Erro interno ao cadastrar morador.'], JSON_UNESCAPED_UNICODE);
}