<?php

namespace App\Http\Middleware;

use App\Support\EnvironmentPathResolver;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class NormalizeSubpathRequest
{
    /**
     * Pastikan request yang masuk melalui subfolder (misal /akademik/login dari reverse proxy OpenResty/Nginx
     * atau Apache mod_rewrite dengan SCRIPT_NAME=/index.php) tetap diproses sebagai /login oleh router Laravel,
     * sementara baseUrl dan requestUri tetap mempertahankan /akademik untuk Inertia dan route().
     */
    public function handle(Request $request, Closure $next): Response
    {
        $basePath = EnvironmentPathResolver::resolveBasePath($request);
        if ($basePath === '') {
            return $next($request);
        }

        $pathInfo = $request->getPathInfo();
        $matchesPrefix = $pathInfo === $basePath || str_starts_with($pathInfo, $basePath.'/');

        if ($matchesPrefix) {
            $requestUri = (string) $request->server->get('REQUEST_URI', $request->getRequestUri());

            if ($requestUri === $basePath) {
                $request->server->set('REQUEST_URI', $basePath.'/');
            } elseif (str_starts_with($requestUri, $basePath.'?')) {
                $request->server->set('REQUEST_URI', $basePath.'/'.substr($requestUri, strlen($basePath)));
            }

            $request->server->set('SCRIPT_NAME', $basePath.'/index.php');

            $scriptFilename = (string) $request->server->get('SCRIPT_FILENAME', '');
            if ($scriptFilename === '' || basename($scriptFilename) !== 'index.php') {
                $request->server->set('SCRIPT_FILENAME', base_path('public/index.php'));
            }

            $request->initialize(
                $request->query->all(),
                $request->request->all(),
                $request->attributes->all(),
                $request->cookies->all(),
                $request->files->all(),
                $request->server->all(),
                $request->getContent(),
            );
        }

        return $next($request);
    }
}
