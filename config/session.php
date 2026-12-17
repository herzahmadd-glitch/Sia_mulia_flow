<?php
// Handler session berbasis MySQL untuk lingkungan serverless (Vercel) agar login tetap persisten.
if (!function_exists('sia_register_mysql_session_handler')) {
    function sia_register_mysql_session_handler(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $host = getenv('DB_HOST') ?: '127.0.0.1';
        $port = getenv('DB_PORT') ?: '3306';
        $name = getenv('DB_NAME') ?: 'sia_mulia_flow';
        $user = getenv('DB_USER') ?: 'root';
        $pass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        $ssl = strtolower((string)(getenv('DB_SSL') ?: ''));
        if (in_array($ssl, ['1', 'true', 'yes', 'required'], true) && defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
        }

        try {
            $pdo = new PDO("mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4", $user, $pass, $options);
            $pdo->exec("CREATE TABLE IF NOT EXISTS sia_sessions (
                id VARCHAR(128) NOT NULL PRIMARY KEY,
                data MEDIUMBLOB NOT NULL,
                last_access INT UNSIGNED NOT NULL,
                INDEX idx_last_access (last_access)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        } catch (Throwable $e) {
            return; // Fallback ke file session bawaan jika DB belum siap
        }

        $handler = new class($pdo) implements SessionHandlerInterface {
            private PDO $pdo;
            public function __construct(PDO $pdo) { $this->pdo = $pdo; }
            public function open(string $path, string $name): bool { return true; }
            public function close(): bool { return true; }
            public function read(string $id): string|false {
                $st = $this->pdo->prepare('SELECT data FROM sia_sessions WHERE id = ? LIMIT 1');
                $st->execute([$id]);
                $row = $st->fetch();
                return $row ? (string)$row['data'] : '';
            }
            public function write(string $id, string $data): bool {
                $st = $this->pdo->prepare(
                    'INSERT INTO sia_sessions (id, data, last_access) VALUES (?, ?, ?)
                     ON DUPLICATE KEY UPDATE data = VALUES(data), last_access = VALUES(last_access)'
                );
                return $st->execute([$id, $data, time()]);
            }
            public function destroy(string $id): bool {
                $st = $this->pdo->prepare('DELETE FROM sia_sessions WHERE id = ?');
                return $st->execute([$id]);
            }
            public function gc(int $max_lifetime): int|false {
                $st = $this->pdo->prepare('DELETE FROM sia_sessions WHERE last_access < ?');
                $st->execute([time() - $max_lifetime]);
                return $st->rowCount();
            }
        };

        session_set_save_handler($handler, true);
        if (!headers_sent()) {
            $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'secure' => $isHttps,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
    }
}
