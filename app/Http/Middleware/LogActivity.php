<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LogActivity
{
    private const AUTH_PATHS = ['login', 'logout', 'forgot-password', 'reset-password', 'confirm-password', 'password'];

    /**
     * Audit-log state-changing requests made by staff (and staff authentication attempts).
     * Webhooks and public storefront forms are not logged here; they have their own records.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->isMethod('GET') || $request->is('webhooks/*')) {
            return $response;
        }

        $staff = auth('web')->user();

        if (! $staff && ! $request->is(self::AUTH_PATHS)) {
            return $response;
        }

        $role = session()->has('role') ? session()->get('role')->title : 'n/a';
        $excludedKeys = array_merge(
            ['password', 'password_confirmation', 'current_password', 'password_current', '_token', '_method', 'file', 'images', 'cover', 'og_image', 'image', 'logo'],
            array_keys($request->allFiles())
        );

        activity($request->method())
            ->withProperties([
                'url' => $request->fullUrl(),
                'ip' => $request->ip(),
                'method' => $request->method(),
                'agent' => $request->header('user-agent'),
                'user' => [
                    'name' => $staff ? $staff->name_with_userid : 'Guest',
                    'role' => $role,
                ],
                'form_data' => $request->except($excludedKeys),
            ])
            ->log($request->fullUrl());

        return $response;
    }
}
