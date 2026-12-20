<?php
declare(strict_types=1);


abstract class Controller
{
   
    
    protected function render(string $__view, array $__data = [], string $__title = ''): void
    {
        $__file = __DIR__ . '/../views/' . $__view . '.php';

        if (!is_file($__file)) {
            throw new RuntimeException('Вигляд не знайдено: ' . $__view);
        }

        $appName = Env::get('APP_NAME', 'Chess Info System');
        $pageTitle = $__title !== '' ? $__title . ' | ' . $appName : $appName;

        extract($__data, EXTR_SKIP);

        require __DIR__ . '/../views/layouts/header.php';
        require $__file;
        require __DIR__ . '/../views/layouts/footer.php';
    }

   
    protected function json(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }


    protected function post(string $key, string $default = ''): string
    {
        $value = $_POST[$key] ?? $default;
        return is_string($value) ? trim($value) : $default;
    }

   
    protected function query(string $key, string $default = ''): string
    {
        $value = $_GET[$key] ?? $default;
        return is_string($value) ? trim($value) : $default;
    }

    
    protected function queryInt(string $key, int $default = 0): int
    {
        $value = $_GET[$key] ?? null;
        return is_string($value) && ctype_digit($value) ? (int) $value : $default;
    }

    
    protected function page(): int
    {
        return max(1, $this->queryInt('page', 1));
    }

   
    protected function abort(int $code): never
    {
        Router::error($code);
        exit;
    }

    
    protected function authorize(bool $allowed): void
    {
        if (!$allowed) {
            $this->abort(403);
        }
    }

    
    protected function findOr404(?array $row): array
    {
        if ($row === null) {
            $this->abort(404);
        }

        return $row;
    }
}