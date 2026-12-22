<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/autoload.php';

use Portaria\Config\Conexao;

$pdo = Conexao::obterInstancia();
$storageRelativo = $_ENV['STORAGE_PATH'] ?? 'storage';
$storageBase = realpath(dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $storageRelativo));

if ($storageBase === false) {
    exit(1);
}

$stmt = $pdo->query(
    "SELECT id, caminho_foto
     FROM encomendas
     WHERE caminho_foto IS NOT NULL
       AND foto_expira_em IS NOT NULL
       AND foto_expira_em < CURDATE()"
);

$removidos = 0;
foreach ($stmt->fetchAll() as $row) {
    $relativo = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, (string) $row['caminho_foto']);
    $alvo = realpath($storageBase . DIRECTORY_SEPARATOR . $relativo);

    if ($alvo !== false && str_starts_with($alvo, $storageBase . DIRECTORY_SEPARATOR) && is_file($alvo)) {
        @unlink($alvo);
    }

    $pdo->prepare('UPDATE encomendas SET caminho_foto = NULL WHERE id = :id')
        ->execute([':id' => (int) $row['id']]);
    $removidos++;
}

echo "Encomendas limpas: {$removidos}\n";