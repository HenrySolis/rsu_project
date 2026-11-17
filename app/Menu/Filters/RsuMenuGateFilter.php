<?php

namespace App\Menu\Filters;

use JeroenNoten\LaravelAdminLte\Menu\Filters\GateFilter;

class RsuMenuGateFilter extends GateFilter
{
    protected function isAuthorized($item): bool
    {
        if (empty($item['can'])) {
            return true;
        }

        $abilities = is_array($item['can']) ? $item['can'] : [$item['can']];

        foreach ($abilities as $ability) {
            if (is_string($ability) && rsu_can($ability)) {
                return true;
            }
        }

        return false;
    }
}
