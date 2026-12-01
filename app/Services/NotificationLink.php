<?php

namespace App\Services;

class NotificationLink
{
    /**
     * Resolve a stored notification link to a path inside this application.
     *
     * @param  array<string, mixed>  $data
     */
    public function path(array $data): ?string
    {
        $url = $data['url'] ?? null;

        if (! is_string($url) || $url === '') {
            return null;
        }

        foreach ([rtrim((string) config('app.url'), '/'), rtrim(url('/'), '/')] as $base) {
            if ($url === $base || str_starts_with($url, $base.'/')) {
                $url = substr($url, strlen($base)) ?: '/';

                break;
            }
        }

        return str_starts_with($url, '/') && ! str_starts_with($url, '//') && ! str_contains($url, '\\') ? $url : null;
    }
}
