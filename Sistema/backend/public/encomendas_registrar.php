<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/autoload.php';

use Portaria\Config\Conexao;
use Portaria\Service\EncomendaService;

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
    echo json_encode(['erro' => 'Sem permissão para registrar encomendas.']);
    exit;
}

try {
    $pdo = Conexao::obterInstancia();
    $storageRelativo = $_ENV['STORAGE_PATH'] ?? 'storage';
    $storageBase = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $storageRelativo);

    $service = new EncomendaService($pdo, $storageBase);
    $dados = $service->registrarEncomenda(
        condominioId: $condominioId,
        porteiroId: $usuarioId,
        terrenoId: (int) ($_POST['terreno_id'] ?? 0),
        pessoaDestinatariaId: isset($_POST['pessoa_destinataria_id']) && $_POST['pessoa_destinataria_id'] !== ''
            ? (int) $_POST['pessoa_destinataria_id']
            : null,
        apelidoUtilizado: isset($_POST['apelido_utilizado']) ? (string) $_POST['apelido_utilizado'] : null,
        transportadora: isset($_POST['transportadora']) ? (string) $_POST['transportadora'] : null,
        diasRetencaoFoto: isset($_POST['dias_retencao_foto']) && $_POST['dias_retencao_foto'] !== ''
            ? (int) $_POST['dias_retencao_foto']
            : 21,
        foto: $_FILES['foto'] ?? null,
        ipOrigem: $_SERVER['REMOTE_ADDR'] ?? null
    );

    http_response_code(201);
    echo json_encode(['ok' => true, 'dados' => $dados], JSON_UNESCAPED_UNICODE);
} catch (InvalidArgumentException $e) {
    http_response_code(422);
    echo json_encode(['erro' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['erro' => 'Erro interno ao registrar encomenda.'], JSON_UNESCAPED_UNICODE);
}