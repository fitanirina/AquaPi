<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class AuditUserActions
{
    public function handle(Request $request, Closure $next)
    {
        $actor = $request->user();
        $response = $next($request);

        if ($actor && ! in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true) && $response->getStatusCode() < 400) {
            try {
                if (! Schema::hasTable('audit_logs')) return $response;
            } catch (\Throwable $exception) {
                report($exception);
                return $response;
            }
            $route = $request->route();
            $subjectType = null;
            $subjectId = null;
            if ($route) {
                foreach ($route->parameters() as $parameter) {
                    if (is_object($parameter) && method_exists($parameter, 'getKey')) {
                        $subjectType = class_basename($parameter);
                        $subjectId = (string) $parameter->getKey();
                        break;
                    }
                }
            }

            try {
                AuditLog::create([
                    'user_id' => $actor->id,
                    'exploitation_id' => $actor->exploitation_id,
                    'event' => $request->method().' '.($route && $route->getName() ? $route->getName() : $request->path()),
                    'route_name' => $route ? $route->getName() : null,
                    'method' => $request->method(),
                    'subject_type' => $subjectType,
                    'subject_id' => $subjectId,
                    'ip_address' => $request->ip(),
                    'created_at' => now(),
                ]);
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        return $response;
    }
}
