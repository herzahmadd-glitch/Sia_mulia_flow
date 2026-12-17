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

        $host = getenv('DB_HOST') ?: 'db.bcflsnzwpcjdwrwhnqjo.supabase.co';
        $port = getenv('DB_PORT') ?: '5432';
        $name = getenv('DB_NAME') ?: 'postgres';
        $user = getenv('DB_USER') ?: 'postgres';
        $pass = getenv('DB_PASS') ?: '';

        if ($pass === '' || !extension_loaded('pdo_pgsql')) {
            error_log('MuliaFlow session handler: DB_PASS missing or pdo_pgsql unavailable.');
            return;
        }

        try {
            $pdo = new PDO(
                "pgsql:host={$host};port={$port};dbname={$name};sslmode=require",
                $user,
                $pass,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );

            $pdo->exec("CREATE TABLE IF NOT EXISTS public.sia_sessions (
                id VARCHAR(128) PRIMARY KEY,
                data BYTEA NOT NULL,
                last_access BIGINT NOT NULL
            )");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_sia_sessions_last_access ON public.sia_sessions (last_access)");

        } catch (Throwable $e) {
            error_log('MuliaFlow PostgreSQL session setup failed: ' . $e->getMessage());
            return; // fallback to PHP's default session handler
        }

        $handler = new class($pdo) implements SessionHandlerInterface {
            private PDO $pdo;

            public function __construct(PDO $pdo) { $this->pdo = $pdo; }
            public function open(string $path, string $name): bool { return true; }
            public function close(): bool { return true; }

            public function read(string $id): string|false {
                $st = $this->pdo->prepare('SELECT data FROM public.sia_sessions WHERE id = ? LIMIT 1');
                $st->execute([$id]);
                $row = $st->fetch();
                if (!$row) {
                    return '';
                }
                // PDO_PGSQL may return BYTEA as a stream resource. Casting that
                // resource to string produces "Resource id #...", corrupting
                // PHP's serialized session payload and causing decode warnings.
                $payload = $row['data'];
                if (is_resource($payload)) {
                    $payload = stream_get_contents($payload);
                }
                return is_string($payload) ? $payload : '';
            }

            public function write(string $id, string $data): bool {
                $st = $this->pdo->prepare(
                    'INSERT INTO public.sia_sessions (id, data, last_access)
                     VALUES (?, ?, ?)
                     ON CONFLICT (id) DO UPDATE
                     SET data = EXCLUDED.data, last_access = EXCLUDED.last_access'
                );
                $st->bindValue(1, $id, PDO::PARAM_STR);
                $st->bindValue(2, $data, PDO::PARAM_LOB);
                $st->bindValue(3, time(), PDO::PARAM_INT);
                return $st->execute();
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
