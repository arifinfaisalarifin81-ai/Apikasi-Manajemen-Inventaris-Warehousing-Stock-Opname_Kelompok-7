<?php

namespace App\Http\Controllers;

use App\Http\Requests\MasterRequest;
use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** CRUD generik master data. Resource di-whitelist di route + config/wms.php; hak akses: view/manage per role. */
class MasterController extends Controller
{
    private function cfg(string $resource, string $need): array
    {
        $c = config("wms.master.$resource");
        abort_unless($c, 404);
        abort_unless(in_array(auth()->user()->roleSlug(), $c[$need], true), 403, 'Anda tidak memiliki hak akses.');
        return $c;
    }

    public function index(Request $request, string $resource)
    {
        $c = $this->cfg($resource, 'view');
        $q = $c['model']::query()->with($c['with'] ?? []);

        if ($s = $request->string('q')->toString()) {
            $like = '%'.addcslashes($s, '%_\\').'%';          // LIKE di-escape + parameter binding
            $q->where(function ($w) use ($c, $like) {
                foreach ($c['search'] as $col) {
                    $w->orWhere($col, 'like', $like);
                }
            });
        }

        return view('master.index', [
            'c' => $c, 'resource' => $resource,
            'rows' => $q->latest('id')->paginate(12)->withQueryString(),
            'canManage' => in_array(auth()->user()->roleSlug(), $c['manage'], true),
        ]);
    }

    public function create(string $resource)
    {
        $c = $this->cfg($resource, 'manage');
        return view('master.form', ['c' => $c, 'resource' => $resource, 'record' => null, 'options' => $this->options($c)]);
    }

    public function store(MasterRequest $request, string $resource)
    {
        $c = $request->config();
        $record = new $c['model']();
        $this->persist($request, $c, $record, $resource);
        ActivityLogger::log("$resource.create", "Menambah {$c['title']}: ".($record->name ?? $record->id), $record);
        return redirect()->route('master.index', $resource)->with('success', 'Data berhasil ditambahkan.');
    }

    public function edit(string $resource, int $id)
    {
        $c = $this->cfg($resource, 'manage');
        return view('master.form', ['c' => $c, 'resource' => $resource, 'record' => $c['model']::findOrFail($id), 'options' => $this->options($c)]);
    }

    public function update(MasterRequest $request, string $resource, int $id)
    {
        $c = $request->config();
        $record = $c['model']::findOrFail($id);
        $this->persist($request, $c, $record, $resource);
        ActivityLogger::log("$resource.update", "Mengubah {$c['title']}: ".($record->name ?? $record->id), $record);
        return redirect()->route('master.index', $resource)->with('success', 'Data berhasil diperbarui.');
    }

    public function destroy(string $resource, int $id)
    {
        $c = $this->cfg($resource, 'manage');
        abort_if($c['no_delete'] ?? false, 403, 'Data ini tidak dapat dihapus, gunakan penonaktifan.');
        $record = $c['model']::findOrFail($id);
        try {
            $label = $record->name ?? $record->id;
            $record->delete();
        } catch (QueryException) {
            return back()->with('error', 'Data masih digunakan pada data lain sehingga tidak dapat dihapus.');
        }
        ActivityLogger::log("$resource.delete", "Menghapus {$c['title']}: $label");
        return back()->with('success', 'Data berhasil dihapus.');
    }

    private function options(array $c): array
    {
        $out = [];
        foreach ($c['fields'] as $f) {
            if (($f['type'] ?? '') === 'select') {
                $o = $f['options'];
                $out[$f['name']] = $o['model']::orderBy($o['label'])->pluck($o['label'], $o['key'] ?? 'id')->all();
            }
        }
        return $out;
    }

    private function persist(MasterRequest $request, array $c, Model $record, string $resource): void
    {
        $data = $request->validated();           // hanya data tervalidasi (anti mass-assignment)

        foreach ($c['fields'] as $f) {
            if ($f['type'] === 'checkbox') {
                $data[$f['name']] = $request->boolean($f['name']);
            }
            if ($f['type'] === 'password' && empty($data[$f['name']])) {
                unset($data[$f['name']]);
            }
        }

        $role = null;
        if ($resource === 'users') {
            $role = $data['role'];
            unset($data['role']);                 // role dikelola Spatie, bukan kolom users
            if ($role === 'staff' && empty($data['warehouse_id'])) {
                throw ValidationException::withMessages(['warehouse_id' => 'Staff wajib ditugaskan ke satu gudang.']);
            }
            if ($record->exists && $record->id === auth()->id()) {
                if (! $data['is_active']) {
                    throw ValidationException::withMessages(['is_active' => 'Anda tidak dapat menonaktifkan akun sendiri.']);
                }
                if ($role !== $record->roleSlug()) {
                    throw ValidationException::withMessages(['role' => 'Anda tidak dapat mengubah role akun sendiri.']);
                }
            }
        }

        $record->fill($data)->save();
        if ($role) {
            $record->syncRoles($role);
        }
    }
}
