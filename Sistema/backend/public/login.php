<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/autoload.php';

use Portaria\Config\Conexao;
use Portaria\Service\AuthService;

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['erro' => 'Método não permitido.']);
    exit;
}

$payload = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($payload)) {
    http_response_code(400);
    echo json_encode(['erro' => 'JSON inválido.']);
    exit;
}

try {
    $pdo = Conexao::obterInstancia();
    $auth = new AuthService($pdo);

    $dados = $auth->autenticar(
        login: (string) ($payload['login'] ?? ''),
        senha: (string) ($payload['senha'] ?? ''),
        ipOrigem: $_SERVER['REMOTE_ADDR'] ?? null
    );

    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
    ]);
    session_regenerate_id(true);

    $_SESSION['usuario_id']    = $dados['usuario_id'];
    $_SESSION['condominio_id'] = $dados['condominio_id'];
    $_SESSION['pessoa_id']     = $dados['pessoa_id'];
    $_SESSION['nome_usuario']  = $dados['nome_usuario'];
    $_SESSION['perfil']        = $dados['perfil'];
    $_SESSION['eh_porteiro']   = $dados['eh_porteiro'];

    echo json_encode(['ok' => true, 'sessao' => $dados], JSON_UNESCAPED_UNICODE);
} catch (InvalidArgumentException $e) {
    http_response_code(422);
    echo json_encode(['erro' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
} catch (RuntimeException $e) {
    http_response_code(401);
    echo json_encode(['erro' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('Erro em login.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['erro' => 'Erro interno ao autenticar.'], JSON_UNESCAPED_UNICODE);
}