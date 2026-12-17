<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Throwable;

class CatalogController extends Controller
{
    private array $resources = [
        'products' => ['title' => 'Manajemen Barang', 'table' => 'barang', 'key' => 'id_barang'],
        'categories' => ['title' => 'Kategori Barang', 'table' => 'kategori', 'key' => 'id_kategori'],
        'suppliers' => ['title' => 'Data Supplier', 'table' => 'supplier', 'key' => 'id_supplier'],
    ];

    private function configFor(string $resource): array
    {
        abort_unless(isset($this->resources[$resource]), 404);
        return $this->resources[$resource];
    }

    public function index(string $resource)
    {
        $config = $this->configFor($resource);
        $query = DB::table($config['table']);

        if ($resource === 'products') {
            $query = DB::table('barang as b')
                ->join('kategori as k', 'k.id_kategori', '=', 'b.id_kategori')
                ->join('supplier as s', 's.id_supplier', '=', 'b.id_supplier')
                ->leftJoin('stok_barang as sg', function ($join) { $join->on('sg.id_barang', '=', 'b.id_barang')->where('sg.lokasi_stok', '=', 'GUDANG'); })
                ->leftJoin('stok_barang as sk', function ($join) { $join->on('sk.id_barang', '=', 'b.id_barang')->where('sk.lokasi_stok', '=', 'KASIR'); })
                ->select('b.*', 'k.nama_kategori', 's.nama_supplier', DB::raw('COALESCE(sg.jumlah_stok,0) as stok_gudang'), DB::raw('COALESCE(sk.jumlah_stok,0) as stok_kasir'))
                ->orderByDesc('b.id_barang');
        } else {
            $query->orderByDesc($config['key']);
        }

        $rows = $query->paginate(12)->withQueryString();
        return view('catalog.index', compact('resource', 'config', 'rows'));
    }

    public function supplierHistory(int $id)
    {
        $supplier = DB::table('supplier')->where('id_supplier', $id)->first();
        abort_unless($supplier, 404);
        $rows = DB::table('barang_masuk as h')
            ->join('detail_barang_masuk as d', 'd.id_masuk', '=', 'h.id_masuk')
            ->join('barang as b', 'b.id_barang', '=', 'd.id_barang')
            ->join('users as u', 'u.id_user', '=', 'h.id_user')
            ->where('h.id_supplier', $id)
            ->select('h.kode_masuk', 'h.tanggal_masuk', 'h.catatan', 'd.jumlah', 'd.harga_beli', 'b.nama_barang', 'b.sku', 'u.nama as nama_admin')
            ->orderByDesc('h.tanggal_masuk')->paginate(15);
        $summary = [
            'units' => (int) DB::table('detail_barang_masuk as d')->join('barang_masuk as h', 'h.id_masuk', '=', 'd.id_masuk')->where('h.id_supplier', $id)->sum('d.jumlah'),
            'receipts' => (int) DB::table('barang_masuk')->where('id_supplier', $id)->count(),
            'products' => (int) DB::table('detail_barang_masuk as d')->join('barang_masuk as h', 'h.id_masuk', '=', 'd.id_masuk')->where('h.id_supplier', $id)->distinct('d.id_barang')->count('d.id_barang'),
        ];
        return view('catalog.supplier-history', compact('supplier', 'rows', 'summary'));
    }

    public function create(string $resource)
    {
        $config = $this->configFor($resource);
        $record = null;
        $categories = DB::table('kategori')->where('status', 'AKTIF')->orderBy('nama_kategori')->get();
        $suppliers = DB::table('supplier')->where('status', 'AKTIF')->orderBy('nama_supplier')->get();

        return view('catalog.form', compact('resource', 'config', 'record', 'categories', 'suppliers'));
    }

    public function edit(string $resource, int $id)
    {
        $config = $this->configFor($resource);
        $record = DB::table($config['table'])->where($config['key'], $id)->first();
        abort_unless($record, 404);
        $categories = DB::table('kategori')->where('status', 'AKTIF')->orderBy('nama_kategori')->get();
        $suppliers = DB::table('supplier')->where('status', 'AKTIF')->orderBy('nama_supplier')->get();

        return view('catalog.form', compact('resource', 'config', 'record', 'categories', 'suppliers'));
    }

    public function store(Request $request, string $resource)
    {
        $config = $this->configFor($resource);
        $data = $this->validatedData($request, $resource);
        $data['created_at'] = now();
        if ($resource === 'products') {
            $data['updated_at'] = now();
        }
        if ($request->hasFile('foto')) {
            $data['foto'] = $request->file('foto')->store($resource === 'categories' ? 'kategori' : 'barang', 'public');
        }

        DB::table($config['table'])->insert($data);

        return redirect()->route('admin.catalog.index', $resource)->with('success', $config['title'].' berhasil ditambahkan.');
    }

    public function update(Request $request, string $resource, int $id)
    {
        $config = $this->configFor($resource);
        $record = DB::table($config['table'])->where($config['key'], $id)->first();
        abort_unless($record, 404);
        $data = $this->validatedData($request, $resource, $id);
        unset($data['created_at']);
        if (!$request->hasFile('foto')) { unset($data['foto']); }
        if ($resource === 'products') {
            $data['updated_at'] = now();
        }
        if ($request->hasFile('foto')) {
            $data['foto'] = $request->file('foto')->store($resource === 'categories' ? 'kategori' : 'barang', 'public');
        }

        DB::table($config['table'])->where($config['key'], $id)->update($data);

        return redirect()->route('admin.catalog.index', $resource)->with('success', $config['title'].' berhasil diperbarui.');
    }

    public function destroy(string $resource, int $id)
    {
        $config = $this->configFor($resource);
        $record = DB::table($config['table'])->where($config['key'], $id)->first();
        abort_unless($record, 404);

        // Data master yang sudah dipakai transaksi dinonaktifkan agar histori tetap aman.
        try {
            DB::table($config['table'])->where($config['key'], $id)->delete();
            $message = $config['title'].' berhasil dihapus.';
        } catch (Throwable) {
            if (in_array($resource, ['products', 'categories', 'suppliers'], true)) {
                DB::table($config['table'])->where($config['key'], $id)->update(['status' => 'NONAKTIF']);
                if ($resource === 'products') {
                    DB::table('barang')->where('id_barang', $id)->update(['updated_at' => now()]);
                }
                $message = 'Data sudah memiliki riwayat, sehingga statusnya diubah menjadi NONAKTIF.';
            } else {
                $message = 'Data tidak dapat dihapus karena masih digunakan.';
            }
        }

        return redirect()->route('admin.catalog.index', $resource)->with('success', $message);
    }

    private function validatedData(Request $request, string $resource, ?int $id = null): array
    {
        $imageRules = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'];

        return match ($resource) {
            'categories' => $request->validate([
                'nama_kategori' => ['required', 'string', 'max:100', Rule::unique('kategori', 'nama_kategori')->ignore($id, 'id_kategori')],
                'deskripsi' => ['nullable', 'string'],
                'status' => ['required', Rule::in(['AKTIF', 'NONAKTIF'])],
                'foto' => $imageRules,
            ]),
            'suppliers' => $request->validate([
                'nama_supplier' => ['required', 'string', 'max:100'],
                'alamat' => ['nullable', 'string'],
                'no_telp' => ['nullable', 'string', 'max:30'],
                'email' => ['nullable', 'email', 'max:150'],
                'status' => ['required', Rule::in(['AKTIF', 'NONAKTIF'])],
            ]),
            'products' => $request->validate([
                'nama_barang' => ['required', 'string', 'max:100'],
                'sku' => ['required', 'string', 'max:50', Rule::unique('barang', 'sku')->ignore($id, 'id_barang')],
                'id_kategori' => ['required', 'integer', 'exists:kategori,id_kategori'],
                'id_supplier' => ['required', 'integer', 'exists:supplier,id_supplier'],
                'harga_modal' => ['required', 'numeric', 'min:0'],
                'harga_jual' => ['required', 'numeric', 'min:0'],
                'status' => ['required', Rule::in(['AKTIF', 'NONAKTIF'])],
                'foto' => $imageRules,
            ]),
            default => abort(404),
        };
    }
}
