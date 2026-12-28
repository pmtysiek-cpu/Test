<?php

declare(strict_types=1);

namespace VeloForum\Controller;

use PDO;
use VeloForum\Core\Csrf;
use VeloForum\Core\Database;
use VeloForum\Core\View;
use VeloForum\Migration\Ic5Migrator;
use VeloForum\Service\AuthService;

final class MigratorController
{
    public function __construct(
        private readonly View $view,
        private readonly PDO $targetDb,
        private readonly array $ic5Config,
        private readonly AuthService $auth
    ) {
    }

    public function index(): void
    {
        if (!$this->isAuthorized()) {
            $this->view->renderError(
                403,
                'Dostęp do kreatora migracji jest zablokowany',
                'Kreator migracji z Invision Community 5 w przeglądarce jest dostępny wyłącznie dla zalogowanego administratora forum.',
                [
                    'errorArea'   => 'Migrator IC5',
                    'errorHint'   => 'Zaloguj się na konto z uprawnieniami administratora albo uruchom migrację z konsoli serwera (SSH): php bin/migrate-ic5.php.',
                    'currentUser' => $this->auth->currentMember(),
                ]
            );
        }

        $this->view->render('migrator', [
            'pageTitle'      => 'Migrator Invision Community 5',
            'ic5Config'      => $this->sanitizedConfigForView($this->ic5Config),
            'hasEnvPassword' => trim((string) ($this->ic5Config['password'] ?? '')) !== '',
            'report'         => null,
            'error'          => null,
            'currentUser'    => $this->auth->currentMember(),
        ]);
    }

    public function run(): void
    {
        if (!$this->isAuthorized()) {
            $this->view->renderError(
                403,
                'Brak uprawnień administratora',
                'Uruchomienie migracji bazy danych wymaga zalogowania na konto administratora.',
                [
                    'errorArea'   => 'Migrator IC5',
                    'errorHint'   => 'Na pustej bazie użyj migratora CLI po SSH: php bin/migrate-ic5.php.',
                    'currentUser' => $this->auth->currentMember(),
                ]
            );
        }
        if (!Csrf::verify($_POST['_csrf'] ?? null) || !Csrf::verifySameOrigin()) {
            $this->view->renderError(
                403,
                'Nieprawidłowy token bezpieczeństwa (CSRF)',
                'Odśwież stronę migratora i uruchom proces ponownie.',
                [
                    'errorArea'   => 'Migrator IC5',
                    'currentUser' => $this->auth->currentMember(),
                ]
            );
        }

        $submittedPassword = (string) ($_POST['password'] ?? '');
        $effectivePassword = $submittedPassword !== ''
            ? $submittedPassword
            : (string) ($this->ic5Config['password'] ?? '');

        $cfg = [
            'host'     => trim((string) ($_POST['host'] ?? $this->ic5Config['host'])),
            'port'     => (int) ($_POST['port'] ?? $this->ic5Config['port']),
            'database' => trim((string) ($_POST['database'] ?? $this->ic5Config['database'])),
            'username' => trim((string) ($_POST['username'] ?? $this->ic5Config['username'])),
            'password' => $effectivePassword,
            'prefix'   => trim((string) ($_POST['prefix'] ?? '')),
            'charset'  => 'utf8mb4',
        ];
        $safeCfg = $this->sanitizedConfigForView($cfg);
        $hasEnvPassword = trim((string) ($this->ic5Config['password'] ?? '')) !== '';

        @set_time_limit(0);

        $logErr = static function (string $msg): void {
            error_log('[VeloForum Migrator] ' . $msg);
            $logDir = dirname(__DIR__, 2) . '/storage/logs';
            if (!is_dir($logDir)) {
                @mkdir($logDir, 0755, true);
            }
            if (is_dir($logDir) && is_writable($logDir)) {
                @file_put_contents($logDir . '/veloforum.log', '[' . date('Y-m-d H:i:s') . '] [Migrator] ' . $msg . PHP_EOL, FILE_APPEND | LOCK_EX);
            }
        };

        try {
            $sourceDb = Database::connect($cfg);
        } catch (\Throwable $connEx) {
            $msg = $connEx->getMessage();
            $logErr('Connect error: ' . $msg);
            $hint = 'Nie udało się połączyć z bazą źródłową IC5. Sprawdź parametry połączenia w logach serwera.';
            if (stripos($msg, 'Access denied') !== false || str_contains($msg, '[1045]')) {
                $hint = 'Błąd logowania do bazy IC5 (1045): nieprawidłowy użytkownik lub hasło.';
            } elseif (stripos($msg, 'Unknown database') !== false || str_contains($msg, '[1049]')) {
                $hint = 'Baza IC5 wskazana w polu „Nazwa bazy IC5” nie istnieje (1049).';
            } elseif (stripos($msg, 'Connection refused') !== false || stripos($msg, 'timed out') !== false || str_contains($msg, '[2002]')) {
                $hint = 'Nie można połączyć z hostem MySQL IC5 (2002): sprawdź host (np. localhost / 127.0.0.1 lub IP serwera) oraz port.';
            }
            $this->view->render('migrator', [
                'pageTitle'      => 'Migrator Invision Community 5',
                'ic5Config'      => $safeCfg,
                'hasEnvPassword' => $hasEnvPassword,
                'report'         => null,
                'error'          => $hint,
                'currentUser'    => $this->auth->currentMember(),
            ]);
            return;
        }

        try {
            $migrator = new Ic5Migrator($sourceDb, $this->targetDb, $cfg['prefix']);
            $report = $migrator->run();
            $this->view->render('migrator', [
                'pageTitle'      => 'Migrator Invision Community 5',
                'ic5Config'      => $safeCfg,
                'hasEnvPassword' => $hasEnvPassword,
                'report'         => $report,
                'error'          => null,
                'currentUser'    => $this->auth->currentMember(),
            ]);
        } catch (\Throwable $e) {
            $logErr('Run error: ' . $e->getMessage());
            $this->view->render('migrator', [
                'pageTitle'      => 'Migrator Invision Community 5',
                'ic5Config'      => $safeCfg,
                'hasEnvPassword' => $hasEnvPassword,
                'report'         => null,
                'error'          => 'Połączono z bazą IC5, ale wystąpił problem podczas migracji. Szczegóły zapisano w storage/logs/veloforum.log.',
                'currentUser'    => $this->auth->currentMember(),
            ]);
        }
    }

    /**
     * Zwraca konfigurację bez hasła bazy danych — hasło nigdy nie trafia do kodu HTML formularza.
     *
     * @param array<string, mixed> $cfg
     * @return array<string, mixed>
     */
    private function sanitizedConfigForView(array $cfg): array
    {
        $safe = $cfg;
        $safe['password'] = '';
        return $safe;
    }

    /**
     * Dostęp do kreatora WWW wymaga zalogowanego konta administratora.
     * Na pustej bazie (0 kont) migrację należy wykonać przez bezpieczny skrypt CLI (php bin/migrate-ic5.php).
     */
    private function isAuthorized(): bool
    {
        $user = $this->auth->currentMember();
        return $user !== null && (int) ($user['is_admin'] ?? 0) === 1;
    }
}
