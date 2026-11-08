<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SanitizeApiInput
{
    protected int $maxStringLength = 10000;

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') || $request->isMethod('HEAD')) {
            return $next($request);
        }

        $request->merge($this->sanitizeInput($request->all()));

        return $next($request);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function sanitizeInput(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_string($value)) {
                $data[$key] = mb_substr(strip_tags($value), 0, $this->maxStringLength);
            } elseif (is_array($value)) {
                $data[$key] = $this->sanitizeInput($value);
            }
        }

        return $data;
    }
}
