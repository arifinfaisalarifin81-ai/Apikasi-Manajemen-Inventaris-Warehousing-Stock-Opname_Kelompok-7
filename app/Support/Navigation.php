<?php

namespace App\Support;

use App\Models\{StockOpname, StockTransfer, User};

/** Menu sidebar: satu sumber untuk layout Blade dan layout Vue (Inertia). */
class Navigation
{
    public static function for(User $u): array
    {
        $role = $u->roleSlug();
        $home = ['admin' => 'admin.dashboard', 'kepala_gudang' => 'kepala.dashboard', 'staff' => 'staff.dashboard'][$role] ?? 'dashboard';

        $badge = 0;
        if ($role === 'kepala_gudang') {
            $badge = StockOpname::diajukan()->count() + StockTransfer::diajukan()->count();
        } elseif ($role === 'staff' && $u->warehouse_id) {
            $badge = StockTransfer::where('to_warehouse_id', $u->warehouse_id)->dalamPerjalanan()->count();
        }

        $item = fn (string $label, string $route, string $icon, array $params = [], ?array $match = null, bool $inertia = false, int $badge = 0) => [
            'label' => $label, 'href' => route($route, $params), 'icon' => $icon, 'inertia' => $inertia, 'badge' => $badge,
            'active' => request()->routeIs(...($match ?? [$route])) && ($route !== 'reports.show' || request()->route('type') === 'activity'),
        ];

        $sections = [
            ['title' => 'Menu', 'items' => [$item('Dashboard', $home, 'home', [], [$home], true)]],
            ['title' => 'Operasional', 'items' => [
                $item('Stok Gudang', 'stocks.index', 'layers', [], ['stocks.*'], true),
                $item('Barang Masuk', 'stock-ins.index', 'in', [], ['stock-ins.*']),
                $item('Barang Keluar', 'stock-outs.index', 'out', [], ['stock-outs.*']),
                $item('Transfer Gudang', 'transfers.index', 'shuffle', [], ['transfers.*'], false, $badge),
                $item('Stock Opname', 'opnames.index', 'clip', [], ['opnames.*']),
            ]],
            ['title' => 'Laporan', 'items' => [
                array_merge($item('Laporan', 'reports.index', 'chart', [], ['reports.index']), ['active' => request()->routeIs('reports.*') && request()->route('type') !== 'activity']),
                $item('Log Aktivitas', 'reports.show', 'activity', ['type' => 'activity'], ['reports.show']),
            ]],
        ];

        $master = [];
        foreach (config('wms.master') as $key => $c) {
            if (in_array($role, $c['view'], true)) {
                $master[] = ['label' => $c['title'], 'href' => route('master.index', $key), 'icon' => $c['icon'], 'inertia' => false, 'badge' => 0,
                    'active' => request()->route('resource') === $key];
            }
        }
        if ($master) {
            $sections[] = ['title' => 'Master Data', 'items' => $master];
        }
        return $sections;
    }
}
