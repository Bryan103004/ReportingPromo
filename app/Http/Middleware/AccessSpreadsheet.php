<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class AccessSpreadsheet
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        if(auth()->user()->can('access-spreadsheet')){
            return $next($request);
        }else{
            return response()->view('error.403', [
                'message' => 'Anda tidak memiliki izin untuk mengakses halaman spreadsheet.'
            ], 403);
        }
    }
}
