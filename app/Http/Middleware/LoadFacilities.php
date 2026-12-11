<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class LoadFacilities
{
    public function handle(Request $request, Closure $next): Response
    {
        $defaults = config('healink.facilities');
        $additional = DB::table('additional_facilities')->orderBy('name')->pluck('name', 'slug')->all();
        config(['healink.facilities' => $defaults + $additional]);
        try {
            return $next($request);
        } finally {
            config(['healink.facilities' => $defaults]);
        }
    }
}
