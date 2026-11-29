<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Minimal URL router.
 *
 * Routes are registered in public/index.php as method + path pattern +
 * [Controller, method]. dispatch() calls the first route that matches,
 * and passes the {placeholders} from the URL as arguments.
 */
final class Router
{
    /** @var array<int, array{string, string, array{0: string, 1: string}}> */
    private array $routes = [];

    /**
     * Registers a GET route.
     *
     * @param array{0: string, 1: string} $handler [ControllerClass, method]
     */
    public function get(string $path, array $handler): void
    {
        $this->add('GET', $path, $handler);
    }

    /**
     * Registers a POST route.
     *
     * @param array{0: string, 1: string} $handler [ControllerClass, method]
     */
    public function post(string $path, array $handler): void
    {
        $this->add('POST', $path, $handler);
    }

    /**
     * Registers a route for one HTTP method.
     *
     * The $path can contain placeholders written as {name}. For example,
     * "/boards/{slug}" matches "/boards/plant-diseases" and gives the
     * controller the value "plant-diseases" for the parameter "slug".
     *
     * Placeholders are turned into a regular expression, so the route can be
     * matched with preg_match() in dispatch(). The steps are:
     *
     *   1. preg_replace() finds every "{name}" in $path and replaces it with
     *      the named capture group "(?P<name>[^/]+)". The group matches one or
     *      more characters that are not a slash, so one placeholder always
     *      covers exactly one URL segment.
     *
     *   2. The result is wrapped in "#^" and "$#". The "^" and "$" anchors make
     *      the whole URL path have to match, not just a part of it, so
     *      "/boards/x/extra" does not match "/boards/{slug}". The "#" symbol
     *      is the regex delimiter.
     *
     *   3. The method, the regex, and the handler ([ControllerClass, action])
     *      are stored in $this->routes. Nothing is executed here. The routes
     *      are checked in the order they were registered, when dispatch() runs.
     *
     * Example:
     *   $path  = "/b/{slug}"
     *   $regex = "#^/b/(?P<slug>[^/]+)$#"
     *
     * Limitations:
     *   - Characters that have a special meaning in regular expressions, such
     *     as "." or "?", are not escaped. A static route like "/data.json" also
     *     matches "/dataXjson". Escape the static parts with preg_quote() if
     *     this becomes a problem.
     *   - Every placeholder name must be unique within the same path and must
     *     be a valid name (letters, digits, underscore), because it becomes the
     *     name of a regex group.
     *   - The "#" character must not appear in the path, because it is the
     *     regex delimiter.
     *
     * @param string                $method  HTTP method in uppercase, such as "GET" or "POST"
     * @param string                $path    URL pattern, starting with "/", with optional {placeholders}
     * @param array{0: string, 1: string} $handler  [ControllerClass::class, "methodName"]
     */
    private function add(string $method, string $path, array $handler): void
    {
        $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $path) . '$#';

        $this->routes[] = [$method, $regex, $handler];
    }

    /**
     * Finds the route for the request and runs its controller method.
     * When no route matches, the 404 page is shown.
     *
     * @param string $method HTTP method of the request
     * @param string $path   URL path without the query string
     */
    public function dispatch(string $method, string $path): void
    {
        foreach ($this->routes as [$routeMethod, $regex, [$class, $action]]) {
            if ($routeMethod !== $method || !preg_match($regex, $path, $matches)) {
                continue;
            }

            // keep only named parameters, in the order they appear in the URL
            $params = array_values(array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY));

            (new $class())->$action(...$params);
            return;
        }

        http_response_code(404);
        ob_start();
        require dirname(__DIR__) . '/views/errors/404.php';
        $content = ob_get_clean();
        $currentUser = $_SESSION['user'] ?? null;
        require dirname(__DIR__) . '/views/layout.php';
    }
}
