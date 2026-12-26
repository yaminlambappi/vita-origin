<?php

namespace App\View\Components;

use App\Models\Menu;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\Component;

class LeftNav extends Component
{
    public $menus;

    public $mm; // main menu

    public $sm; // sub menu

    /**
     * Create a new component instance.
     */
    public function __construct()
    {
        $this->menus = $this->getMenusForUser();

        $this->mm = request()->mm ? request()->mm : session()->get('mm');
        $this->sm = request()->sm ? request()->sm : session()->get('sm');
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        return view('components.left-nav');
    }

    public function getMenusForUser()
    {
        $user = auth()->user();

        // return Cache::remember("menus_{$user->id}", 60, function () use ($user) {
        if ($user->is_superuser) {
            $menus = Menu::active()->orderBy('menu_order', 'asc')->get();
        } else {
            // $role_id = session('role_id');
            $role = session()->has('role') ? session('role') : null;
            // Role::find($role_id);
            $menus = $role ? $role->menus()->active()->orderBy('menu_order', 'asc')->get() : [];
        }

        $preparedData = collect([]);
        foreach ($menus as $menu) {
            if (! $menu->parent_menu_id) {
                $menu->title = preg_replace('/^\d+\s*[—–-]\s*/u', '', (string) $menu->title);
                $preparedData->push($menu);
                $menu->main_menu = true;

                $sub_menus = collect([]);
                foreach ($menus as $sub_menu) {
                    if ($menu->id === $sub_menu->parent_menu_id) {
                        $sub_menus->push($sub_menu);
                    }
                }

                if (str_contains($menu->title, 'Manage Website') && $user->is_superuser) {
                    $existingTitles = $sub_menus->pluck('title')->map(fn ($t) => strtolower($t))->all();
                    try {
                        $extraPages = \App\Models\Page::query()
                            ->whereNotIn('slug', ['about'])
                            ->orderBy('sort_order')
                            ->get(['id', 'title', 'slug']);
                        foreach ($extraPages as $p) {
                            $label = 'Page: ' . $p->title;
                            if (! in_array(strtolower($label), $existingTitles, true)) {
                                $dynamicMenu = new Menu([
                                    'title' => $label,
                                    'route_name' => null,
                                    'menu_order' => 90,
                                    'parent_menu_id' => $menu->id,
                                    'is_active' => 1,
                                ]);
                                $dynamicMenu->menu_url = '/admin/cms/pages/' . $p->slug;
                                $sub_menus->push($dynamicMenu);
                            }
                        }
                    } catch (\Throwable) {
                    }
                }

                $menu->sub_menus = $sub_menus;
            }
        }

        return $preparedData;
        // });
    }
}
