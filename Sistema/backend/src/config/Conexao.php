<?php
declare(strict_types=1);

namespace Portaria\Config;

use PDO;
use PDOException;
use RuntimeException;

final class Conexao
{
    private static ?PDO $instancia = null;
    private static bool $envCarregado = false;

    private function __construct() {}

    public static function obterInstancia(): PDO
    {
        if (self::$instancia === null) {
            if (!self::$envCarregado) {
                $raizProjeto = dirname(__DIR__, 3);
                $envPath = $raizProjeto . DIRECTORY_SEPARATOR . '.env';

                if (!is_file($envPath)) {
                    $envPath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . '.env';
                }

                EnvLoader::carregar($envPath);
                self::$envCarregado = true;
            }

            $host    = $_ENV['DB_HOST'] ?? '127.0.0.1';
            $porta   = $_ENV['DB_PORT'] ?? '3306';
            $banco   = $_ENV['DB_NAME'] ?? 'sistema_portaria';
            $usuario = $_ENV['DB_USER'] ?? 'root';
            $senha   = $_ENV['DB_PASS'] ?? '';

            $dsn = "mysql:host={$host};port={$porta};dbname={$banco};charset=utf8mb4";

            try {
                self::$instancia = new PDO($dsn, $usuario, $senha, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);
            } catch (PDOException $e) {
                error_log('Erro de conexão PDO: ' . $e->getMessage());
                throw new RuntimeException('Falha ao conectar ao banco de dados.');
            }
        }

        return self::$instancia;
    }
}