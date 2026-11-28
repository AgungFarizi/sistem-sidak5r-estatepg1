<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Models\HariLibur;
use App\Models\Lokasi;
use App\Models\Pic;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** CRUD data master berbasis konfigurasi: area, PIC, pengguna, hari libur */
class MasterController extends Controller
{
    protected function defs(): array
    {
        return [
            'areas' => [
                'title' => 'Master Area', 'model' => Area::class, 'with' => ['kabag', 'pics', 'lokasi'], 'order' => 'nama',
                'hint' => 'Satu area dapat memiliki beberapa PIC. Satu Kabag dapat membawahi beberapa area. Area baru otomatis mendapat lokasi Kijung, Lakop, dan Divisi 2 (ubah di Master Lokasi).',
                'cols' => ['nama' => 'Area', 'lokasi_list' => 'Lokasi', 'kabag.name' => 'Kabag', 'pics_list' => 'PIC'],
                'fields' => [
                    ['name' => 'nama', 'label' => 'Nama area', 'type' => 'text', 'rules' => 'required|string|max:100|unique:areas,nama'],
                    ['name' => 'kabag_id', 'label' => 'Kabag penanggung jawab', 'type' => 'select', 'rules' => 'required|exists:users,id',
                        'options' => User::where('role', 'kabag')->orderBy('name')->pluck('name', 'id')->all()],
                    ['name' => 'pic_ids', 'label' => 'PIC area (boleh lebih dari satu)', 'type' => 'multi', 'sync' => 'pics', 'rules' => 'nullable|array',
                        'options' => Pic::where('aktif', true)->orderBy('nama')->pluck('nama', 'id')->all()],
                ],
            ],
            'pics' => [
                'title' => 'Master PIC', 'model' => Pic::class, 'with' => ['areas'], 'order' => 'nama',
                'hint' => 'PIC menerima WhatsApp dan mengunggah foto lewat link, tanpa login.',
                'cols' => ['nama' => 'Nama', 'no_wa' => 'No. WA', 'areas_list' => 'Area', 'aktif' => 'Aktif'],
                'fields' => [
                    ['name' => 'nama', 'label' => 'Nama PIC', 'type' => 'text', 'rules' => 'required|string|max:100'],
                    ['name' => 'no_wa', 'label' => 'Nomor WhatsApp (contoh 0812xxxx)', 'type' => 'text', 'rules' => 'required|string|max:20'],
                    ['name' => 'area_ids', 'label' => 'Area yang menjadi tanggung jawab', 'type' => 'multi', 'sync' => 'areas', 'rules' => 'nullable|array',
                        'options' => Area::orderBy('nama')->pluck('nama', 'id')->all()],
                    ['name' => 'aktif', 'label' => 'PIC aktif', 'type' => 'check', 'rules' => 'boolean', 'default' => true],
                ],
            ],
            'users' => [
                'title' => 'Pengguna', 'model' => User::class, 'with' => ['area'], 'order' => 'name',
                'hint' => 'Mandor wajib dipasangkan dengan satu area dan hanya dapat membuat serta melihat temuan di areanya. Nomor WA Kabag dipakai untuk eskalasi, nomor WA K3 untuk tembusan temuan berat, nomor WA mandor untuk info foto perbaikan.',
                'cols' => ['name' => 'Nama', 'username' => 'Username', 'role_label' => 'Peran', 'area.nama' => 'Area', 'no_wa' => 'No. WA', 'is_active' => 'Aktif'],
                'fields' => [
                    ['name' => 'name', 'label' => 'Nama lengkap', 'type' => 'text', 'rules' => 'required|string|max:100'],
                    ['name' => 'username', 'label' => 'Username', 'type' => 'text', 'rules' => 'required|alpha_dash|max:50|unique:users,username'],
                    ['name' => 'role', 'label' => 'Peran', 'type' => 'select', 'rules' => 'required|in:admin,mandor,kabag,manajemen', 'options' => User::ROLES],
                    ['name' => 'area_id', 'label' => 'Area (wajib untuk mandor)', 'type' => 'select', 'rules' => 'required_if:role,mandor|nullable|exists:areas,id',
                        'options' => Area::orderBy('nama')->pluck('nama', 'id')->all()],
                    ['name' => 'no_wa', 'label' => 'Nomor WhatsApp', 'type' => 'text', 'rules' => 'nullable|string|max:20'],
                    ['name' => 'password', 'label' => 'Password (kosongkan bila tidak diubah)', 'type' => 'password', 'rules' => 'nullable|string|min:6'],
                    ['name' => 'is_active', 'label' => 'Akun aktif', 'type' => 'check', 'rules' => 'boolean', 'default' => true],
                ],
            ],
            'lokasi' => [
                'title' => 'Master Lokasi', 'model' => Lokasi::class, 'with' => ['area'], 'order' => 'area_id',
                'hint' => 'Lokasi di dalam tiap area (bagian), misalnya Kijung, Lakop, dan Divisi 2. Mandor memberi nilai 5R dan mencatat temuan per lokasi.',
                'cols' => ['area.nama' => 'Area', 'nama' => 'Lokasi'],
                'fields' => [
                    ['name' => 'area_id', 'label' => 'Area', 'type' => 'select', 'rules' => 'required|exists:areas,id',
                        'options' => Area::orderBy('nama')->pluck('nama', 'id')->all()],
                    ['name' => 'nama', 'label' => 'Nama lokasi', 'type' => 'text', 'rules' => 'required|string|max:100'],
                ],
            ],
            'libur' => [
                'title' => 'Hari Libur', 'model' => HariLibur::class, 'with' => [], 'order' => 'tanggal',
                'hint' => 'Hari libur tidak dihitung dalam deadline, reminder, dan eskalasi.',
                'cols' => ['tanggal' => 'Tanggal', 'keterangan' => 'Keterangan'],
                'fields' => [
                    ['name' => 'tanggal', 'label' => 'Tanggal', 'type' => 'date', 'rules' => 'required|date|unique:hari_libur,tanggal'],
                    ['name' => 'keterangan', 'label' => 'Keterangan', 'type' => 'text', 'rules' => 'required|string|max:100'],
                ],
            ],
        ];
    }

    protected function def(string $entity): array
    {
        return $this->defs()[$entity] ?? abort(404);
    }

    public function index(Request $r, string $entity): View
    {
        $def = $this->def($entity);
        $model = $def['model'];
        $rows = $model::with($def['with'])->orderBy($def['order'], $entity === 'libur' ? 'desc' : 'asc')->get();
        $edit = $r->filled('edit') ? $model::find($r->edit) : null;
        $hapus = $r->filled('delete') ? $model::find($r->input('delete')) : null;
        $tambah = $r->boolean('create');

        return view('admin.master', compact('entity', 'def', 'rows', 'edit', 'hapus', 'tambah'));
    }

    protected function rules(array $def, ?int $id = null): array
    {
        $rules = [];
        foreach ($def['fields'] as $f) {
            $rule = $f['rules'];
            if ($id) {
                $rule = preg_replace('/unique:(\w+),(\w+)/', 'unique:$1,$2,'.$id, $rule);
            }
            $rules[$f['name']] = $rule;
            if ($f['type'] === 'multi') {
                $rules[$f['name'].'.*'] = 'integer';
            }
        }

        return $rules;
    }

    protected function simpan(Request $r, array $def, $model, bool $baru)
    {
        $rules = $this->rules($def, $baru ? null : $model->id);
        if ($model instanceof Lokasi) {
            // nama lokasi unik di dalam satu area
            $rules['nama'] = ['required', 'string', 'max:100',
                Rule::unique('lokasi', 'nama')->where('area_id', $r->input('area_id'))->ignore($baru ? null : $model->id)];
        }
        $r->validate($rules, [
            'area_id.required_if' => 'Area wajib dipilih untuk akun mandor.',
            'nama.unique' => 'Lokasi dengan nama itu sudah ada di area ini.',
        ]);
        foreach ($def['fields'] as $f) {
            $n = $f['name'];
            if ($f['type'] === 'multi') {
                continue;
            }
            if ($f['type'] === 'check') {
                $model->{$n} = $r->boolean($n);
            } elseif ($f['type'] === 'password') {
                if ($r->filled($n)) {
                    $model->{$n} = $r->input($n);
                } elseif ($baru) {
                    $model->{$n} = 'password'; // kata sandi awal; segera diganti pengguna
                }
            } else {
                $model->{$n} = $r->input($n);
            }
        }
        if ($model instanceof User) {
            if ($baru) {
                $model->email = $r->input('username').'@sidak.local';
            }
            if ($model->role !== 'mandor') {
                $model->area_id = null; // area hanya berlaku untuk mandor
            }
        }
        $model->save();
        if ($model instanceof Area && $baru) {
            foreach (Lokasi::STANDAR as $nama) { // area baru langsung punya lokasi standar
                Lokasi::firstOrCreate(['area_id' => $model->id, 'nama' => $nama]);
            }
        }
        foreach ($def['fields'] as $f) {
            if ($f['type'] === 'multi') {
                $model->{$f['sync']}()->sync($r->input($f['name'], []));
            }
        }
    }

    public function store(Request $r, string $entity)
    {
        $def = $this->def($entity);
        $this->simpan($r, $def, new $def['model'], true);

        return redirect()->route('master.index', $entity)->with('ok', 'Data ditambahkan.');
    }

    public function update(Request $r, string $entity, int $id)
    {
        $def = $this->def($entity);
        $this->simpan($r, $def, $def['model']::findOrFail($id), false);

        return redirect()->route('master.index', $entity)->with('ok', 'Data diperbarui.');
    }

    public function destroy(Request $r, string $entity, int $id)
    {
        $def = $this->def($entity);
        if ($entity === 'users' && $id === $r->user()->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun yang sedang dipakai.');
        }
        try {
            $def['model']::findOrFail($id)->delete();
        } catch (QueryException $e) {
            return back()->with('error', 'Data tidak dapat dihapus karena masih dipakai (temuan, penilaian, atau lokasi di dalamnya). Hapus data turunannya lebih dulu, atau nonaktifkan.');
        }

        return redirect()->route('master.index', $entity)->with('ok', 'Data dihapus.');
    }
}
