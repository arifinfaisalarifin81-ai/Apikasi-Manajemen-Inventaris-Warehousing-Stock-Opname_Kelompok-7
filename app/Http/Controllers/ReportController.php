<?php

namespace App\Http\Controllers;

use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    /** Jenis laporan => [judul, role yang boleh] */
    private const TYPES = [
        'stock'    => ['Laporan Stok', ['admin', 'kepala_gudang', 'staff']],
        'stock-in' => ['Laporan Barang Masuk', ['admin', 'kepala_gudang', 'staff']],
        'stock-out'=> ['Laporan Barang Keluar', ['admin', 'kepala_gudang', 'staff']],
        'transfer' => ['Laporan Transfer Antar Gudang', ['admin', 'kepala_gudang', 'staff']],
        'opname'   => ['Laporan Stock Opname & Selisih', ['admin', 'kepala_gudang']],
        'movement' => ['Riwayat Pergerakan Barang', ['admin', 'kepala_gudang']],
        'activity' => ['Log Aktivitas', ['admin', 'kepala_gudang', 'staff']],
    ];

    public function index(Request $request)
    {
        $role = $request->user()->roleSlug();
        $types = collect(self::TYPES)->filter(fn ($t) => in_array($role, $t[1], true))->map(fn ($t) => $t[0]);
        return view('reports.index', ['types' => $types]);
    }

    public function show(Request $request, string $type)
    {
        $u = $request->user();
        abort_unless(in_array($u->roleSlug(), self::TYPES[$type][1], true), 403);
        $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date'], 'warehouse_id' => ['nullable', 'integer'], 'export' => ['nullable', 'in:csv']]);

        $wid = $u->scopedWarehouseId() ?? ($request->filled('warehouse_id') ? $request->integer('warehouse_id') : null);
        $from = $request->filled('from') ? $request->date('from')->toDateString() : null;
        $to = $request->filled('to') ? $request->date('to')->toDateString() : null;
        $limit = $request->query('export') === 'csv' ? 5000 : 300;

        [$cols, $rows] = $this->{'build'.str_replace(' ', '', ucwords(str_replace('-', ' ', $type)))}($u, $wid, $from, $to, $limit);

        if ($request->query('export') === 'csv') {
            return $this->csv($type, $cols, $rows);
        }
        return view('reports.show', [
            'type' => $type, 'title' => self::TYPES[$type][0], 'cols' => $cols, 'rows' => $rows, 'limit' => $limit,
            'warehouses' => $u->isStaff() ? collect() : Warehouse::orderBy('name')->get(),
            'hasDates' => $type !== 'stock',
        ]);
    }

    private function csv(string $type, array $cols, $rows)
    {
        return response()->streamDownload(function () use ($cols, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            // Cegah CSV/formula injection: sel berawalan = + - @ diberi apostrof
            $safe = fn ($v) => is_string($v) && $v !== '' && str_contains('=+-@', $v[0]) ? "'".$v : $v;
            fputcsv($out, $cols);
            foreach ($rows as $r) fputcsv($out, array_map($safe, array_values($r)));
            fclose($out);
        }, "laporan-$type-".now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // ------------------------------------------------------------------ builders
    private function buildStock($u, $wid, $from, $to, $limit): array
    {
        $rows = DB::table('stocks as s')
            ->join('items as i', 'i.id', '=', 's.item_id')->join('warehouses as w', 'w.id', '=', 's.warehouse_id')
            ->leftJoin('categories as c', 'c.id', '=', 'i.category_id')->leftJoin('units as un', 'un.id', '=', 'i.unit_id')
            ->whereNull('i.deleted_at')
            ->when($wid, fn ($q) => $q->where('s.warehouse_id', $wid))
            ->orderBy('w.name')->orderBy('i.code')->limit($limit)
            ->get(['i.code', 'i.name as item', 'c.name as category', 'w.name as warehouse', 's.quantity', 'un.symbol', 'i.min_stock'])
            ->map(fn ($r) => [$r->code, $r->item, $r->category, $r->warehouse, $r->quantity, $r->symbol, $r->min_stock,
                $r->quantity <= $r->min_stock ? 'Menipis' : 'Aman'])->all();
        return [['Kode', 'Barang', 'Kategori', 'Gudang', 'Stok', 'Satuan', 'Stok Min', 'Status'], $rows];
    }

    private function inOut(string $kind, $u, $wid, $from, $to, $limit): array
    {
        [$h, $d, $fk] = $kind === 'in' ? ['stock_ins', 'stock_in_details', 'stock_in_id'] : ['stock_outs', 'stock_out_details', 'stock_out_id'];
        $q = DB::table("$d as d")->join("$h as h", 'h.id', '=', "d.$fk")
            ->join('items as i', 'i.id', '=', 'd.item_id')->join('warehouses as w', 'w.id', '=', 'h.warehouse_id')
            ->join('users as us', 'us.id', '=', 'h.created_by')
            ->when($kind === 'in', fn ($x) => $x->leftJoin('suppliers as sp', 'sp.id', '=', 'h.supplier_id'))
            ->where('h.status', 'selesai')
            ->when($wid, fn ($x) => $x->where('h.warehouse_id', $wid))
            ->when($u->isStaff(), fn ($x) => $x->where('h.created_by', $u->id))
            ->when($from, fn ($x) => $x->whereDate('h.transaction_date', '>=', $from))
            ->when($to, fn ($x) => $x->whereDate('h.transaction_date', '<=', $to))
            ->orderByDesc('h.transaction_date')->orderByDesc('h.id')->limit($limit);

        $select = ['h.transaction_date', 'h.code', 'w.name as warehouse', 'i.code as icode', 'i.name as item', 'd.quantity', 'us.name as uname'];
        $select[] = $kind === 'in' ? 'sp.name as party' : 'h.destination as party';

        $rows = $q->get($select)->map(fn ($r) => [substr($r->transaction_date, 0, 10), $r->code, $r->warehouse, $r->party ?? '-', $r->icode, $r->item, $r->quantity, $r->uname])->all();
        return [['Tanggal', 'No. Transaksi', 'Gudang', $kind === 'in' ? 'Supplier' : 'Tujuan', 'Kode', 'Barang', 'Jumlah', 'Petugas'], $rows];
    }

    private function buildStockIn($u, $wid, $from, $to, $limit): array { return $this->inOut('in', $u, $wid, $from, $to, $limit); }
    private function buildStockOut($u, $wid, $from, $to, $limit): array { return $this->inOut('out', $u, $wid, $from, $to, $limit); }

    private function buildTransfer($u, $wid, $from, $to, $limit): array
    {
        $q = DB::table('stock_transfers as t')
            ->join('warehouses as fw', 'fw.id', '=', 't.from_warehouse_id')->join('warehouses as tw', 'tw.id', '=', 't.to_warehouse_id')
            ->join('users as cu', 'cu.id', '=', 't.created_by')
            ->leftJoin('users as au', 'au.id', '=', 't.approved_by')->leftJoin('users as ru', 'ru.id', '=', 't.received_by')
            ->leftJoin(DB::raw('(SELECT stock_transfer_id, COUNT(*) AS n, SUM(quantity_sent) AS sent, SUM(COALESCE(quantity_received,0)) AS recv FROM stock_transfer_details GROUP BY stock_transfer_id) x'), 'x.stock_transfer_id', '=', 't.id')
            ->when($wid, fn ($z) => $z->where(fn ($w) => $w->where('t.from_warehouse_id', $wid)->orWhere('t.to_warehouse_id', $wid)))
            ->when($from, fn ($z) => $z->whereDate('t.transfer_date', '>=', $from))
            ->when($to, fn ($z) => $z->whereDate('t.transfer_date', '<=', $to))
            ->orderByDesc('t.id')->limit($limit);

        $rows = $q->get(['t.code', 't.transfer_date', 'fw.name as fname', 'tw.name as tname', 'x.n', 'x.sent', 'x.recv', 't.status',
            't.has_discrepancy', 'cu.name as cname', 'au.name as aname', 'ru.name as rname'])
            ->map(function ($r) {
                $selisih = in_array($r->status, ['diterima'], true) ? (int) $r->sent - (int) $r->recv : '-';
                return [$r->code, substr($r->transfer_date, 0, 10), $r->fname, $r->tname, (int) $r->n, (int) $r->sent,
                    $r->status === 'diterima' ? (int) $r->recv : '-', $selisih, ucfirst(str_replace('_', ' ', $r->status)),
                    $r->cname, $r->aname ?? '-', $r->rname ?? '-'];
            })->all();
        return [['No. Transfer', 'Tanggal', 'Gudang Asal', 'Gudang Tujuan', 'Jenis Barang', 'Dikirim', 'Diterima', 'Selisih', 'Status', 'Pengaju', 'Penyetuju', 'Penerima'], $rows];
    }

    private function buildOpname($u, $wid, $from, $to, $limit): array
    {
        $rows = DB::table('stock_opnames as o')
            ->join('warehouses as w', 'w.id', '=', 'o.warehouse_id')->join('users as cu', 'cu.id', '=', 'o.created_by')
            ->leftJoin('users as ru', 'ru.id', '=', 'o.reviewed_by')
            ->leftJoin(DB::raw('(SELECT stock_opname_id, SUM(CASE WHEN difference <> 0 THEN 1 ELSE 0 END) AS n, SUM(difference) AS net, SUM(ABS(difference)) AS abs_diff FROM stock_opname_details GROUP BY stock_opname_id) x'), 'x.stock_opname_id', '=', 'o.id')
            ->when($wid, fn ($q) => $q->where('o.warehouse_id', $wid))
            ->when($from, fn ($q) => $q->whereDate('o.opname_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('o.opname_date', '<=', $to))
            ->orderByDesc('o.id')->limit($limit)
            ->get(['o.code', 'o.opname_date', 'w.name as wname', 'o.status', 'x.n', 'x.net', 'x.abs_diff', 'cu.name as cname', 'ru.name as rname', 'o.review_notes'])
            ->map(fn ($r) => [$r->code, substr($r->opname_date, 0, 10), $r->wname, ucfirst($r->status), (int) $r->n, (int) $r->net, (int) $r->abs_diff, $r->cname, $r->rname ?? '-', $r->review_notes ?? '-'])->all();
        return [['No. Opname', 'Tanggal', 'Gudang', 'Status', 'Item Selisih', 'Selisih Bersih', 'Total Selisih (abs)', 'Staff', 'Pemeriksa', 'Catatan'], $rows];
    }

    private function buildMovement($u, $wid, $from, $to, $limit): array
    {
        $rows = DB::table('stock_movements as m')
            ->join('items as i', 'i.id', '=', 'm.item_id')->join('warehouses as w', 'w.id', '=', 'm.warehouse_id')
            ->leftJoin('users as us', 'us.id', '=', 'm.user_id')
            ->when($wid, fn ($q) => $q->where('m.warehouse_id', $wid))
            ->when($from, fn ($q) => $q->whereDate('m.created_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('m.created_at', '<=', $to))
            ->orderByDesc('m.id')->limit($limit)
            ->get(['m.created_at', 'w.name as wname', 'i.code', 'i.name as item', 'm.type', 'm.quantity', 'm.balance_after', 'm.reference_code', 'us.name as uname'])
            ->map(fn ($r) => [substr($r->created_at, 0, 16), $r->wname, $r->code, $r->item, strtoupper(str_replace('_', ' ', $r->type)),
                ($r->quantity > 0 ? '+' : '').$r->quantity, $r->balance_after, $r->reference_code ?? '-', $r->uname ?? '-'])->all();
        return [['Waktu', 'Gudang', 'Kode', 'Barang', 'Jenis', 'Perubahan', 'Saldo', 'Referensi', 'Petugas'], $rows];
    }

    private function buildActivity($u, $wid, $from, $to, $limit): array
    {
        $rows = DB::table('activity_logs as l')->leftJoin('users as us', 'us.id', '=', 'l.user_id')
            ->when($u->isStaff(), fn ($q) => $q->where('l.user_id', $u->id))      // Staff hanya riwayat sendiri
            ->when($from, fn ($q) => $q->whereDate('l.created_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('l.created_at', '<=', $to))
            ->orderByDesc('l.id')->limit($limit)
            ->get(['l.created_at', 'us.name as uname', 'l.action', 'l.description', 'l.ip_address'])
            ->map(fn ($r) => [substr($r->created_at, 0, 16), $r->uname ?? 'Sistem', $r->action, $r->description, $r->ip_address ?? '-'])->all();
        return [['Waktu', 'Pengguna', 'Aksi', 'Keterangan', 'IP'], $rows];
    }
}
