<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CashierController extends Controller
{
    public function pos(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $products = DB::table('barang as b')
            ->leftJoin('kategori as k', 'k.id_kategori', '=', 'b.id_kategori')
            ->join('stok_barang as sb', function ($join) { $join->on('sb.id_barang', '=', 'b.id_barang')->where('sb.lokasi_stok', '=', 'KASIR'); })
            ->where('b.status', 'AKTIF')->where('sb.jumlah_stok', '>', 0)
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) { $sub->where('b.nama_barang', 'like', "%{$search}%")->orWhere('b.sku', 'like', "%{$search}%"); });
            })
            ->select('b.*', 'k.nama_kategori', 'sb.jumlah_stok as stok_kasir')->orderBy('b.nama_barang')->get();

        $cart = $this->cartLines();
        $cartTotal = collect($cart)->sum(fn ($item) => $item->harga_jual * $item->qty);
        return view('cashier.pos', compact('products', 'cart', 'cartTotal', 'search'));
    }

    public function addToCart(Request $request)
    {
        $data = $request->validate(['id_barang' => ['required', 'integer', 'exists:barang,id_barang'], 'qty' => ['required', 'integer', 'min:1']]);
        $product = DB::table('barang as b')->join('stok_barang as s', function ($join) { $join->on('s.id_barang', '=', 'b.id_barang')->where('s.lokasi_stok', '=', 'KASIR'); })->where('b.id_barang', $data['id_barang'])->where('b.status', 'AKTIF')->select('b.id_barang', 'b.harga_jual', 'b.nama_barang', 's.jumlah_stok')->first();
        if (!$product || (int) $product->jumlah_stok < (int) $data['qty']) {
            return back()->withErrors(['qty' => 'Stok kasir tidak mencukupi untuk jumlah tersebut.']);
        }

        $cart = session('cart', []);
        $currentQty = (int) ($cart[$product->id_barang] ?? 0);
        $newQty = $currentQty + (int) $data['qty'];
        if ($newQty > (int) $product->jumlah_stok) {
            return back()->withErrors(['qty' => 'Jumlah pada keranjang melebihi stok kasir yang tersedia.']);
        }
        $cart[$product->id_barang] = $newQty;
        session(['cart' => $cart]);

        return redirect()->route('kasir.pos')->with('success', $product->nama_barang.' ditambahkan ke keranjang.');
    }

    public function updateCart(Request $request, int $id)
    {
        $data = $request->validate(['qty' => ['required', 'integer', 'min:1']]);
        $stock = DB::table('stok_barang')->where('id_barang', $id)->where('lokasi_stok', 'KASIR')->value('jumlah_stok');
        if ($stock === null || (int) $data['qty'] > (int) $stock) {
            return back()->withErrors(['qty' => 'Jumlah melebihi stok kasir.']);
        }
        $cart = session('cart', []);
        if (array_key_exists($id, $cart)) {
            $cart[$id] = (int) $data['qty'];
            session(['cart' => $cart]);
        }
        return redirect()->route('kasir.pos')->with('success', 'Jumlah keranjang diperbarui.');
    }

    public function removeFromCart(int $id)
    {
        $cart = session('cart', []);
        unset($cart[$id]);
        session(['cart' => $cart]);
        return redirect()->route('kasir.pos')->with('success', 'Produk dihapus dari keranjang.');
    }

    public function clearCart()
    {
        session()->forget('cart');
        return redirect()->route('kasir.pos')->with('success', 'Keranjang dikosongkan.');
    }

    public function checkout(Request $request)
    {
        $cart = session('cart', []);
        if ($cart === []) {
            return back()->withErrors(['cart' => 'Keranjang masih kosong.']);
        }
        $data = $request->validate([
            'metode_pembayaran' => ['required', 'in:TUNAI,QRIS'],
            'uang_diterima' => ['nullable', 'numeric', 'min:0'],
        ]);

        $transactionId = DB::transaction(function () use ($cart, $data) {
            $userId = (int) $this->currentUser()['id_user'];
            $lines = [];
            $total = 0;
            foreach ($cart as $productId => $qty) {
                $product = DB::table('barang')->where('id_barang', (int) $productId)->where('status', 'AKTIF')->lockForUpdate()->first();
                $stock = DB::table('stok_barang')->where('id_barang', (int) $productId)->where('lokasi_stok', 'KASIR')->lockForUpdate()->first();
                if (!$product || !$stock || (int) $stock->jumlah_stok < (int) $qty) {
                    throw ValidationException::withMessages(['cart' => 'Ada produk yang stoknya berubah atau tidak mencukupi. Periksa kembali keranjang.']);
                }
                $subtotal = round((float) $product->harga_jual * (int) $qty, 2);
                $total = round($total + $subtotal, 2);
                $lines[] = ['product' => $product, 'stock' => $stock, 'qty' => (int) $qty, 'subtotal' => $subtotal];
            }

            $received = $data['metode_pembayaran'] === 'QRIS' ? $total : (float) ($data['uang_diterima'] ?? 0);
            if ($received < $total) {
                throw ValidationException::withMessages(['uang_diterima' => 'Uang yang diterima tidak boleh kurang dari total transaksi.']);
            }

            $transactionCode = 'TRX-'.now()->format('YmdHis').'-'.Str::upper(Str::random(6));
            $transactionId = DB::table('transaksi')->insertGetId([
                'kode_transaksi' => $transactionCode,
                'id_user' => $userId, 'tanggal' => now(), 'total' => $total,
                'metode_pembayaran' => $data['metode_pembayaran'], 'status' => 'SELESAI',
                'uang_diterima' => $received, 'kembalian' => $received - $total,
            ]);

            foreach ($lines as $line) {
                $product = $line['product'];
                $qty = $line['qty'];
                $before = (int) $line['stock']->jumlah_stok;
                $after = $before - $qty;
                DB::table('detail_transaksi')->insert([
                    'id_transaksi' => $transactionId, 'id_barang' => $product->id_barang,
                    'qty' => $qty, 'harga' => $product->harga_jual,
                    'harga_modal' => $product->harga_modal, 'subtotal' => $line['subtotal'],
                ]);
                DB::table('stok_barang')->where('id_stok', $line['stock']->id_stok)->update(['jumlah_stok' => $after]);
                DB::table('riwayat_stok')->insert([
                    'id_barang' => $product->id_barang, 'id_user' => $userId, 'jenis' => 'PENJUALAN', 'lokasi' => 'KASIR',
                    'jumlah' => $qty, 'stok_sebelum' => $before, 'stok_sesudah' => $after,
                    'referensi_tabel' => 'transaksi', 'referensi_id' => $transactionId,
                    'keterangan' => 'Penjualan melalui POS', 'tanggal' => now(),
                ]);
            }

            $admins = DB::table('users')->where('role', 'admin')->pluck('id_user');
            foreach ($admins as $adminId) {
                DB::table('notifikasi')->insert([
                    'id_user' => $adminId, 'judul' => 'Penjualan Berhasil',
                    'pesan' => 'Transaksi '.$transactionCode.' berhasil diselesaikan oleh Kasir dengan total '.$this->rupiah($total).'.',
                    'kategori' => 'PENJUALAN', 'tanggal' => now(), 'status' => 'BELUM_DIBACA',
                ]);
            }

            return $transactionId;
        });

        session()->forget('cart');
        return redirect()->route('kasir.receipt', $transactionId)->with('success', 'Transaksi berhasil diselesaikan.');
    }

    public function receipt(int $id)
    {
        $transaction = $this->transactionDetails($id);
        abort_unless($transaction && (int) $transaction->id_user === (int) $this->currentUser()['id_user'], 404);
        $items = DB::table('detail_transaksi as d')->join('barang as b', 'b.id_barang', '=', 'd.id_barang')->select('d.*', 'b.nama_barang', 'b.sku')->where('d.id_transaksi', $id)->get();
        return view('cashier.receipt', compact('transaction', 'items'));
    }

    public function history(Request $request)
    {
        $rows = DB::table('transaksi')->where('id_user', $this->currentUser()['id_user'])
            ->when($request->filled('tanggal_mulai'), fn ($q) => $q->whereDate('tanggal', '>=', $request->input('tanggal_mulai')))
            ->when($request->filled('tanggal_akhir'), fn ($q) => $q->whereDate('tanggal', '<=', $request->input('tanggal_akhir')))
            ->orderByDesc('tanggal')->paginate(15)->withQueryString();
        return view('cashier.history', compact('rows'));
    }

    public function detail(int $id)
    {
        $transaction = $this->transactionDetails($id);
        abort_unless($transaction && (int) $transaction->id_user === (int) $this->currentUser()['id_user'], 404);
        $items = DB::table('detail_transaksi as d')->join('barang as b', 'b.id_barang', '=', 'd.id_barang')->select('d.*', 'b.nama_barang', 'b.sku')->where('d.id_transaksi', $id)->get();
        return view('cashier.receipt', compact('transaction', 'items'));
    }

    private function cartLines(): array
    {
        $cart = session('cart', []);
        if ($cart === []) return [];
        $products = DB::table('barang')->whereIn('id_barang', array_keys($cart))->get()->keyBy('id_barang');
        $lines = [];
        foreach ($cart as $id => $qty) {
            if (!isset($products[$id])) continue;
            $product = $products[$id];
            $product->qty = (int) $qty;
            $product->subtotal = (float) $product->harga_jual * (int) $qty;
            $lines[] = $product;
        }
        return $lines;
    }

    private function transactionDetails(int $id): ?object
    {
        return DB::table('transaksi as t')->join('users as u', 'u.id_user', '=', 't.id_user')->select('t.*', 'u.nama as nama_kasir')->where('t.id_transaksi', $id)->first();
    }
}
