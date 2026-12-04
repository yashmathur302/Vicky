<?php

namespace App\View\Composers;

use Illuminate\View\View;

class SidebarLeftComposer
{
    public function compose(View $view): void
    {
        $navItems = array_map(function (array $item): array {
            $routeName = $item['route'] ?? null;

            return [
                'label'  => $item['label'],
                'icon'   => $item['icon'],
                'tone'   => $item['tone'],
                'href'   => $routeName ? route($routeName) : '#',
                'active' => $routeName !== null && request()->routeIs($routeName),
            ];
        }, config('sidebar-left.primary', []));

        $view->with([
            'appName'     => config('app.name', 'TeachYou'),
            'currentYear' => date('Y'),
            'navItems'    => $navItems,
        ]);
    }
}