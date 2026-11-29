<?php

declare(strict_types=1);

abstract class Controller
{
    protected string $page = 'health-dashboard';
    protected string $title = 'Health Tracker';
    protected array $stylesheets = ['assets/css/health-tracker.css'];
    protected array $scripts = ['assets/js/health-tracker.js'];

    protected function render(string $view, array $data = []): void
    {
        $file = __DIR__ . '/../Views/pages/' . $view . '.php';

        if (!is_file($file)) {
            http_response_code(404);
            echo 'View not found';
            return;
        }

        $title = $this->title;
        $currentPage = $this->page;
        $stylesheets = $this->stylesheets;
        $scripts = $this->scripts;
        $GLOBALS['currentPage'] = $currentPage;
        $breadcrumb = ['Saha+', $title];
        $backOfficeUrl = base_url('index.php?page=admin-health');
        $csrf = $this->csrfToken();

        extract($data, EXTR_SKIP);

        ob_start();
        require $file;
        $content = (string) ob_get_clean();

        $flash = $_SESSION['ht_flash'] ?? null;
        unset($_SESSION['ht_flash']);

        if (str_starts_with($view, 'front/')) {
            require __DIR__ . '/../../ui-kit/app/Views/layout_kit.php';
            return;
        }

        require __DIR__ . '/../Views/layout.php';
    }

    protected function csrfToken(): string
    {
        if (empty($_SESSION['ht_csrf'])) {
            $_SESSION['ht_csrf'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['ht_csrf'];
    }

    protected function requirePost(string $returnPage): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $token = (string) ($_POST['csrf'] ?? '');

        if ($method !== 'POST' || !hash_equals($this->csrfToken(), $token)) {
            $_SESSION['ht_flash'] = [
                'type' => 'danger',
                'message' => 'Form expired. Please try again.',
            ];
            ht_redirect($returnPage);
        }
    }

    protected function flash(string $type, string $message): void
    {
        $_SESSION['ht_flash'] = [
            'type' => $type,
            'message' => $message,
        ];
    }
}
