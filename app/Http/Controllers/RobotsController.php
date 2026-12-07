<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

class RobotsController extends Controller
{
    /**
     * Let search engines into the shop on the live site only, and keep them out of private areas.
     */
    public function __invoke(): Response
    {
        $rules = app()->isProduction()
            ? [
                'User-agent: *',
                ...collect(['/account', '/admin', '/agreements', '/cart', '/checkout', '/dashboard', '/designer/', '/issues', '/livewire', '/payments', '/settings'])
                    ->map(fn (string $path): string => "Disallow: {$path}"),
                '',
                'Sitemap: '.route('sitemap'),
            ]
            : ['User-agent: *', 'Disallow: /'];

        return response(implode("\n", $rules)."\n")->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
