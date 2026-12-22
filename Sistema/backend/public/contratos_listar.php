<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/autoload.php';

use Portaria\Config\Conexao;
use Portaria\Service\ContratoConsultaService;

header('Content-Type: application/json; charset=utf-8');
session_start();

$perfil       = $_SESSION['perfil'] ?? 'SINDICO';
$condominioId = (int) ($_SESSION['condominio_id'] ?? 1);

if (!in_array($perfil, ['DEV', 'SINDICO', 'ADM', 'DEFAULT'], true)) {
    http_response_code(403);
    echo json_encode(['erro' => 'Sem permissão para consultar contratos.']);
    exit;
}

try {
    $service = new ContratoConsultaService(Conexao::obterInstancia());
    $status = isset($_GET['status']) ? (string) $_GET['status'] : null;
    $dados = $service->listar($condominioId, $status);

    echo json_encode(['ok' => true, 'dados' => $dados], JSON_UNESCAPED_UNICODE);
} catch (InvalidArgumentException $e) {
    http_response_code(422);
    echo json_encode(['erro' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('Erro em contratos_listar.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['erro' => 'Erro interno ao listar contratos.'], JSON_UNESCAPED_UNICODE);
}