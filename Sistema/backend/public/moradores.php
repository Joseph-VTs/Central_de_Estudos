<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/autoload.php';

use Portaria\Config\Conexao;
use Portaria\Repository\MoradorRepository;

$pdo = Conexao::obterInstancia();
$repo = new MoradorRepository($pdo);

// Em produção, condominio_id vem da sessão autenticada do utilizador
$condominioId = 1;

$resultados = $repo->buscar(
    condominioId: $condominioId,
    nome: $_GET['nome'] ?? null,
    rua: $_GET['rua'] ?? null,
    blocoLote: $_GET['bloco_lote'] ?? null,
    numeroCasa: $_GET['casa'] ?? null,
    placa: $_GET['placa'] ?? null
);

header('Content-Type: application/json; charset=utf-8');
echo json_encode($resultados, JSON_UNESCAPED_UNICODE);