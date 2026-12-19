<?php
// PostgreSQL session handler for Vercel serverless runtime.
if (!function_exists('sia_register_mysql_session_handler')) {
    function sia_register_mysql_session_handler(): void
    {
        // Front controller and module bootstrap may both include this setup.
        // Register a handler only once per PHP request.
        static $registered = false;
        if ($registered || session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        // Reuse the application's PDO connection. Opening a second PostgreSQL
        // connection and running DDL on every request adds avoidable latency.
        $pdo = $GLOBALS['pdo'] ?? null;
        if (!$pdo instanceof PDO) {
            error_log('MuliaFlow session handler: shared PDO connection is not available.');
            return;
        }

        // Tabel public.sia_sessions disiapkan melalui migrasi database.
        // Hindari CREATE TABLE/INDEX pada setiap request serverless.

        $handler = new class($pdo) implements SessionHandlerInterface {
            private PDO $pdo;

            public function __construct(PDO $pdo) { $this->pdo = $pdo; }
            public function open(string $path, string $name): bool { return true; }
            public function close(): bool { return true; }

            public function read(string $id): string|false {
                $st = $this->pdo->prepare("SELECT encode(data, 'base64') AS data FROM public.sia_sessions WHERE id = ? LIMIT 1");
                $st->execute([$id]);
                $row = $st->fetch();
                if (!$row) {
                    return '';
                }
                // Read BYTEA through PostgreSQL base64 encoding so the PHP
                // session payload is returned as exact bytes on every PDO build.
                $payload = base64_decode((string)$row['data'], true);
                return $payload === false ? '' : $payload;
            }

            public function write(string $id, string $data): bool {
                $st = $this->pdo->prepare(
                    'INSERT INTO public.sia_sessions (id, data, last_access)
                     VALUES (?, decode(?, \'base64\'), ?)
                     ON CONFLICT (id) DO UPDATE
                     SET data = EXCLUDED.data, last_access = EXCLUDED.last_access'
                );
                return $st->execute([$id, base64_encode($data), time()]);
            }

            public function destroy(string $id): bool {
                $st = $this->pdo->prepare('DELETE FROM public.sia_sessions WHERE id = ?');
                return $st->execute([$id]);
            }

            public function gc(int $max_lifetime): int|false {
                $st = $this->pdo->prepare('DELETE FROM public.sia_sessions WHERE last_access < ?');
                $st->execute([time() - $max_lifetime]);
                return $st->rowCount();
            }
        };

        if (!session_set_save_handler($handler, true)) {
            error_log('MuliaFlow session handler could not be registered.');
            return;
        }
        $registered = true;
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
