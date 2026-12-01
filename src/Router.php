<?php
declare(strict_types=1);

final class Router {
    private array $routes = [];

    public function get(string $path, callable $handler): void { $this->add('GET', $path, $handler); }
    public function post(string $path, callable $handler): void { $this->add('POST', $path, $handler); }
    private function add(string $method, string $path, callable $handler): void {
        $this->routes[] = [$method, $path, $handler];
    }

    public function dispatch(string $method, string $uri): void {
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        $base = rtrim((string)cfg('base_url',''), '/');
        if ($base !== '' && str_starts_with($path, $base)) $path = substr($path, strlen($base)) ?: '/';
        if ($path === '') $path = '/';
        foreach ($this->routes as [$m, $route, $handler]) {
            if ($m !== $method) continue;
            $params = $this->match($route, $path);
            if ($params !== null) {
                $handler($params);
                return;
            }
        }
        http_response_code(404);
        view('404', ['title' => 'Not Found']);
    }

    private function match(string $route, string $path): ?array {
        $pattern = preg_replace('#\{([a-zA-Z_]+)\}#', '(?P<$1>[^/]+)', $route);
        $pattern = '#^' . $pattern . '$#';
        if (preg_match($pattern, $path, $m)) {
            $params = [];
            foreach ($m as $k => $v) if (is_string($k)) $params[$k] = $v;
            return $params;
        }
        return null;
    }
}
