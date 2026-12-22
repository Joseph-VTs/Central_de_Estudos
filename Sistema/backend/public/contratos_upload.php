<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/autoload.php';

use Portaria\Config\Conexao;
use Portaria\Service\ContratoService;

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['erro' => 'Método não permitido.']);
    exit;
}

session_start();

$perfil       = $_SESSION['perfil'] ?? 'MORADOR';
$condominioId = (int) ($_SESSION['condominio_id'] ?? 1);
$usuarioId    = (int) ($_SESSION['usuario_id'] ?? 5);

if (!in_array($perfil, ['DEV', 'SINDICO', 'ADM', 'MORADOR'], true)) {
    http_response_code(403);
    echo json_encode(['erro' => 'Sem permissão para anexar contrato.']);
    exit;
}

$contratoId = (int) ($_POST['contrato_id'] ?? 0);
$arquivo = $_FILES['contrato'] ?? null;

if (!is_array($arquivo)) {
    http_response_code(400);
    echo json_encode(['erro' => 'Envie o ficheiro no campo "contrato".']);
    exit;
}

try {
    $pdo = Conexao::obterInstancia();
    $storageRelativo = $_ENV['STORAGE_PATH'] ?? 'storage';
    $storageBase = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $storageRelativo);

    $service = new ContratoService($pdo, $storageBase);
    $dados = $service->anexarContratoAssinado(
        condominioId: $condominioId,
        usuarioId: $usuarioId,
        contratoId: $contratoId,
        arquivo: $arquivo,
        ipOrigem: $_SERVER['REMOTE_ADDR'] ?? null
    );

    http_response_code(201);
    echo json_encode(['ok' => true, 'dados' => $dados], JSON_UNESCAPED_UNICODE);
} catch (InvalidArgumentException $e) {
    http_response_code(422);
    echo json_encode(['erro' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['erro' => 'Erro interno ao anexar contrato.'], JSON_UNESCAPED_UNICODE);
}