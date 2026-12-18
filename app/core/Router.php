<?php
declare(strict_types=1);


final class Router
{
    private array $routes = [];

    public function get(string $pattern, string $handler, array $options = []): void
    {
        $this->add('GET', $pattern, $handler, $options);
    }

    public function post(string $pattern, string $handler, array $options = []): void
    {
        $this->add('POST', $pattern, $handler, $options);
    }

    private function add(string $method, string $pattern, string $handler, array $options): void
    {
        $this->routes[] = [
            'method'  => $method,
            'regex'   => $this->compile($pattern),
            'handler' => $handler,
            'options' => $options,
        ];
    }

    
    private function compile(string $pattern): string
    {
        $regex = preg_replace('#\{[a-zA-Z_]+\}#', '([^/]+)', $pattern);
        return '#^' . $regex . '$#';
    }

    
    public static function basePath(): string
    {
        $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
        return $dir === '/' || $dir === '.' ? '' : rtrim($dir, '/');
    }

    
    private function path(string $uri): string
    {
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        $path = rawurldecode($path);

        $base = self::basePath();
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base));
        }

        $path = '/' . trim($path, '/');
        return $path === '' ? '/' : $path;
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = $this->path($uri);
        $pathMatched = false;

        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $path, $matches)) {
                continue;
            }

            $pathMatched = true;

            if ($route['method'] !== $method) {
                continue;
            }

            array_shift($matches); 
            $this->run($route, $matches);
            return;
        }


        if ($pathMatched) {
            self::error(405);
            return;
        }

        self::error(404);
    }

    private function run(array $route, array $params): void
    {
        $options = $route['options'];

        $needAuth = !empty($options['auth']) || !empty($options['roles']);
        if ($needAuth) {
            if (!Auth::check()) {
                flash('error', 'Увійдіть у систему, щоб переглянути цю сторінку.');
                redirect('/login');
                return;
            }

            if (!empty($options['roles']) && !Auth::hasRole($options['roles'])) {
                self::error(403);
                return;
            }
        }


        if ($route['method'] === 'POST') {
            Csrf::verify();
        }

        [$class, $action] = explode('@', $route['handler']);

        if (!class_exists($class) || !method_exists($class, $action)) {
            self::error(404);
            return;
        }

        $controller = new $class();
        $controller->$action(...$params);
    }

  
    public static function error(int $code): void
    {
        http_response_code($code);

        $view = __DIR__ . '/../views/errors/' . ($code === 403 ? '403' : '404') . '.php';

        if (is_file($view)) {
            $errorCode = $code;
            require $view;
        } else {
            echo "Помилка {$code}";
        }
    }
}