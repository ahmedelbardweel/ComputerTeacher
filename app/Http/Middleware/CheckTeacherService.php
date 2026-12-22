<?php

namespace App\Http\Middleware;

use App\Services\TeacherServices;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckTeacherService
{
    public function handle(Request $request, Closure $next): Response
    {
        $services = app(TeacherServices::class);
        $allowed = $services->allowed($request->user());
        $request->attributes->set('teacherServices', $allowed);
        if ($request->routeIs('tools.home')) {
            $request->attributes->set('lockedServices', $services->rules->where('enabled', true)->except(array_keys($allowed))->whereIn('audience', ['subscribers', 'plans']));
        }
        $required = match (true) {
            $request->routeIs('tools.home') => [],
            $request->routeIs('tools.questions*') => ['questions'],
            $request->routeIs('tools.license.*') => ['license'],
            $request->routeIs('tools.pdf') => [$request->route('kind'), 'print'],
            $request->route('kind') === 'exam' && $request->routeIs('tools.create', 'tools.store') => ['exam', 'questions'],
            default => [$request->route('kind')],
        };
        foreach ($required as $code) {
            if (! isset($allowed[$code])) {
                $rule = $services->rules->get($code);
                $showPlans = $rule?->enabled && in_array($rule->audience, ['subscribers', 'plans'], true);
                $name = TeacherServices::CATALOG[$code][0] ?? 'الخدمة';
                if ($request->expectsJson()) {
                    abort(403, 'الخدمة غير متاحة لحسابك.');
                }

                return response()->view('tools.denied', compact('name', 'showPlans'), 403, ['Cache-Control' => 'private, no-store']);
            }
        }
        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
