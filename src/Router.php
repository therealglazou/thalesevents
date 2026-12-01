<?php
declare(strict_types=1);

final class Router
{
    private array $routes = [];

    public function get(string $pattern, callable $handler): void
    {
        $this->routes[] = ['GET', $pattern, $handler];
    }

    public function post(string $pattern, callable $handler): void
    {
        $this->routes[] = ['POST', $pattern, $handler];
    }

    public function dispatch(string $method, string $path): void
    {
        $path = '/' . trim($path, '/');
        $allowed = false;
        foreach ($this->routes as [$m, $pattern, $handler]) {
            $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[A-Za-z0-9_-]+)', $pattern) . '$#';
            if (preg_match($regex, $path, $match)) {
                if ($m !== $method) {
                    $allowed = true;
                    continue;
                }
                $params = array_filter($match, 'is_string', ARRAY_FILTER_USE_KEY);
                if ($method === 'POST') {
                    Csrf::check();
                }
                $handler(...array_values($params));
                return;
            }
        }
        if ($allowed) {
            http_response_code(405);
            echo __('Méthode non autorisée');
            return;
        }
        abort(404);
    }
}
