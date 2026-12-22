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
    echo json_encode(['erro' => 'Sem permissão para registrar entrada.']);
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

    $dados = $service->registrarEntrada(
        condominioId: $condominioId,
        porteiroId: $usuarioId,
        nomeCompleto: (string) ($payload['nome_completo'] ?? ''),
        tipoDocumento: (string) ($payload['tipo_documento'] ?? ''),
        numeroDocumento: (string) ($payload['numero_documento'] ?? ''),
        categoria: (string) ($payload['categoria'] ?? 'VISITANTE'),
        terrenoDestinoId: isset($payload['terreno_destino_id']) ? (int) $payload['terreno_destino_id'] : null,
        placa: isset($payload['placa']) ? (string) $payload['placa'] : null,
        modeloVeiculo: isset($payload['modelo_veiculo']) ? (string) $payload['modelo_veiculo'] : null,
        corVeiculo: isset($payload['cor_veiculo']) ? (string) $payload['cor_veiculo'] : null,
        anoVeiculo: isset($payload['ano_veiculo']) ? (int) $payload['ano_veiculo'] : null,
        liberacaoPreviaId: isset($payload['liberacao_previa_id']) ? (int) $payload['liberacao_previa_id'] : null,
        observacao: isset($payload['observacao']) ? (string) $payload['observacao'] : null,
        origemRegistro: (string) ($payload['origem_registro'] ?? 'PORTARIA'),
        cameraLprId: isset($payload['camera_lpr_id']) ? (string) $payload['camera_lpr_id'] : null,
        confiancaOcr: isset($payload['confianca_ocr']) ? (float) $payload['confianca_ocr'] : null,
        ipOrigem: $_SERVER['REMOTE_ADDR'] ?? null
    );

    http_response_code(201);
    echo json_encode(['ok' => true, 'dados' => $dados], JSON_UNESCAPED_UNICODE);
} catch (InvalidArgumentException $e) {
    http_response_code(422);
    echo json_encode(['erro' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['erro' => 'Erro interno ao registrar entrada.'], JSON_UNESCAPED_UNICODE);
}