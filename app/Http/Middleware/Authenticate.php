<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;

class Authenticate extends Middleware
{
    protected function redirectTo(Request $request): ?string
    {
        if ($request->expectsJson() || $request->header("Accept") === "application/json") {
            return null;
        }

        return route("login");
    }

    protected function unauthenticated($request, array $guards)
    {
        if ($request->expectsJson() || $request->header("Accept") === "application/json") {
            abort(401, "Unauthenticated.");
        }

        return parent::unauthenticated($request, $guards);
    }
}
