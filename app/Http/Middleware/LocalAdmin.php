<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LocalAdmin
{
    public function handle(Request $request, Closure $next)
    {
        if (Auth::check()) {
            $user = Auth::user();

            if ($user->isPaymentOperator()) {
                $allowed = $request->routeIs('chat', 'payment-verifications.index', 'whatsapp.media', 'tracking.*', 'logout')
                    || $request->is('livewire/update');
                abort_unless($allowed, 403);

                if ($request->routeIs('chat')) {
                    abort_unless($user->hasPermission('ver-chat'), 403);
                }

                if ($request->routeIs('payment-verifications.index')) {
                    abort_unless($user->hasPermission('ver-comprobantes'), 403);
                }
            }

            return $next($request);
        }

        return redirect()->route('login');
    }
}
