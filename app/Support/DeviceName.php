<?php

namespace App\Support;

/** "Chrome auf Android" from a user agent, so lists of devices are readable */
class DeviceName
{
    public static function from(?string $agent): ?string
    {
        if (! $agent) {
            return null;
        }
        $browser = match (true) {
            str_contains($agent, 'Edg/') => 'Edge', str_contains($agent, 'Firefox/') => 'Firefox', str_contains($agent, 'Chrome/') => 'Chrome',
            str_contains($agent, 'Safari/') => 'Safari', default => 'Browser',
        };
        $system = match (true) {
            str_contains($agent, 'Android') => 'Android', (bool) preg_match('/iPhone|iPad|iPod/', $agent) => 'iPhone/iPad',
            str_contains($agent, 'Windows') => 'Windows', str_contains($agent, 'Mac OS') => 'Mac', str_contains($agent, 'Linux') => 'Linux', default => null,
        };

        return $browser.($system ? ' auf '.$system : '');
    }
}
