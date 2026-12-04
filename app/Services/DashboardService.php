<?php

namespace App\Services;

use App\Models\{Item, Stock, StockMovement, Warehouse};
use Carbon\Carbon;

/** Perhitungan ringkasan dashboard; dipakai Controller web (Inertia) dan API v1. */
class DashboardService
{
    public function summary(?int $wid): array
    {
        $moves = fn (string $type) => abs((int) StockMovement::where('type', $type)->whereDate('created_at', today())
            ->when($wid, fn ($q) => $q->where('warehouse_id', $wid))->sum('quantity'));

        return [
            'items'       => Item::aktif()->count(),
            'total_stock' => (int) Stock::diGudang($wid)->sum('quantity'),
            'in_today'    => $moves('in'),
            'out_today'   => $moves('out'),
            'low'         => Stock::menipis()->diGudang($wid)->count(),
        ];
    }

    public function series(?int $wid): array
    {
        $days = collect(range(6, 0))->map(fn ($i) => now()->subDays($i)->toDateString());
        $rows = StockMovement::query()
            ->whereIn('type', ['in', 'out'])
            ->where('created_at', '>=', now()->subDays(6)->startOfDay())
            ->when($wid, fn ($q) => $q->where('warehouse_id', $wid))
            ->selectRaw('DATE(created_at) as d, type, SUM(ABS(quantity)) as q')
            ->groupByRaw('DATE(created_at), type')
            ->get();

        $pick = fn (string $type) => $days->map(fn ($d) => (int) ($rows->first(fn ($r) => (string) $r->d === $d && $r->type === $type)?->q ?? 0))->all();

        return [
            'type'   => 'bar',
            'labels' => $days->map(fn ($d) => Carbon::parse($d)->translatedFormat('d M'))->all(),
            'series' => [['name' => 'Masuk', 'data' => $pick('in')], ['name' => 'Keluar', 'data' => $pick('out')]],
        ];
    }

    public function perWarehouse(): array
    {
        $from = now()->subDays(6)->startOfDay();
        return Warehouse::aktif()->get()->map(fn ($w) => [
            'id' => $w->id, 'name' => $w->name, 'code' => $w->code,
            'total'    => (int) Stock::where('warehouse_id', $w->id)->sum('quantity'),
            'low'      => Stock::menipis()->diGudang($w->id)->count(),
            'in_week'  => abs((int) StockMovement::where('warehouse_id', $w->id)->where('type', 'in')->where('created_at', '>=', $from)->sum('quantity')),
            'out_week' => abs((int) StockMovement::where('warehouse_id', $w->id)->where('type', 'out')->where('created_at', '>=', $from)->sum('quantity')),
        ])->all();
    }

    /** Daftar stok menipis (siap kirim ke frontend). */
    public function lowStock(?int $wid, int $limit = 6): array
    {
        return Stock::menipis()->diGudang($wid)->with(['item', 'warehouse'])->limit($limit)->get()
            ->map(fn ($s) => ['id' => $s->id, 'item' => $s->item->name, 'warehouse' => $s->warehouse->name, 'min' => $s->item->min_stock, 'quantity' => $s->quantity])
            ->all();
    }
}
