<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Transaksi;
use App\Services\TransactionService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Halaman Kasir (POS).
 *
 * Seluruh operasi keranjang & pembayaran memakai TransactionService — logika
 * yang sama dengan Transactions API, Transaction Items API, dan Transaction
 * Payments API. Halaman POS juga memanggil endpoint REST tersebut dari sisi
 * klien (public/assets/js/pos.js) agar modul POS dan API terintegrasi penuh.
 */
class CashierController extends Controller
{
    public function __construct(private readonly TransactionService $service)
    {
    }

    public function pos(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $userId = (int) $this->currentUser()['id_user'];

        $products = Barang::query()
            ->leftJoin('kategori as k', 'k.id_kategori', '=', 'barang.id_kategori')
            ->join('stok_barang as sb', function ($join) {
                $join->on('sb.id_barang', '=', 'barang.id_barang')->where('sb.lokasi_stok', '=', 'KASIR');
            })
            ->where('barang.status', 'AKTIF')
            ->where('sb.jumlah_stok', '>', 0)
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('barang.nama_barang', 'like', "%{$search}%")
                        ->orWhere('barang.sku', 'like', "%{$search}%");
                });
            })
            ->select('barang.*', 'k.nama_kategori', 'sb.jumlah_stok as stok_kasir')
            ->orderBy('barang.nama_barang')
            ->get();

        $draft = $this->service->draftAktif($userId);
        $cart = $draft ? $draft->items : collect();
        $cartTotal = (float) ($draft->total ?? 0);

        return view('cashier.pos', compact('products', 'cart', 'cartTotal', 'search', 'draft'));
    }

    public function addToCart(Request $request)
    {
        $data = $request->validate([
            'id_barang' => ['required', 'integer', 'exists:barang,id_barang'],
            'qty' => ['required', 'integer', 'min:1'],
        ]);

        $userId = (int) $this->currentUser()['id_user'];

        try {
            $draft = $this->service->draftAktif($userId) ?? $this->service->createDraft($userId);
            $this->service->addItem($draft, $data);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return redirect()->route('kasir.pos')->with('success', 'Produk ditambahkan ke keranjang.');
    }

    public function updateCart(Request $request, int $id)
    {
        $data = $request->validate(['qty' => ['required', 'integer', 'min:1']]);
        $userId = (int) $this->currentUser()['id_user'];
        $draft = $this->service->draftAktif($userId);

        if (!$draft) {
            return back()->withErrors(['qty' => 'Keranjang masih kosong.']);
        }

        $item = $draft->items()->whereKey($id)->first();
        if (!$item) {
            return back()->withErrors(['qty' => 'Item keranjang tidak ditemukan.']);
        }

        try {
            $this->service->updateItem($draft, $item, $data);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return redirect()->route('kasir.pos')->with('success', 'Jumlah keranjang diperbarui.');
    }

    public function removeFromCart(int $id)
    {
        $userId = (int) $this->currentUser()['id_user'];
        $draft = $this->service->draftAktif($userId);
        $item = $draft?->items()->whereKey($id)->first();

        if (!$item) {
            return back()->withErrors(['cart' => 'Item keranjang tidak ditemukan.']);
        }

        try {
            $this->service->removeItem($draft, $item);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return redirect()->route('kasir.pos')->with('success', 'Produk dihapus dari keranjang.');
    }

    public function clearCart()
    {
        $userId = (int) $this->currentUser()['id_user'];
        $draft = $this->service->draftAktif($userId);

        if ($draft) {
            $this->service->deleteDraft($draft);
        }

        return redirect()->route('kasir.pos')->with('success', 'Keranjang dikosongkan.');
    }

    public function checkout(Request $request)
    {
        $userId = (int) $this->currentUser()['id_user'];
        $draft = $this->service->draftAktif($userId);

        if (!$draft || $draft->items()->count() === 0) {
            return back()->withErrors(['cart' => 'Keranjang masih kosong.']);
        }

        $data = $request->validate([
            'metode_pembayaran' => ['required', 'in:TUNAI,QRIS,DEBIT,KREDIT,TRANSFER'],
            'uang_diterima' => ['nullable', 'numeric', 'min:0'],
        ]);

        try {
            $this->service->addPayment($draft, [
                'metode_pembayaran' => $data['metode_pembayaran'],
                'uang_diterima' => $data['uang_diterima'] ?? null,
            ]);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return redirect()->route('kasir.receipt', $draft->id_transaksi)
            ->with('success', 'Transaksi berhasil diselesaikan.');
    }

    /**
     * Batalkan transaksi (pembatalan mengembalikan stok kasir bila transaksi
     * sudah SELESAI) — logika sama dengan Transactions API.
     */
    public function cancel(int $id)
    {
        $transaksi = $this->findOwnTransaction($id);

        try {
            $this->service->cancel($transaksi);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return redirect()->route('kasir.history')
            ->with('success', 'Transaksi '.$transaksi->kode_transaksi.' dibatalkan dan stok kasir dikembalikan.');
    }

    public function receipt(int $id)
    {
        $transaksi = $this->findOwnTransaction($id);

        return view('cashier.receipt', [
            'transaction' => $transaksi,
            'items' => $transaksi->items()->with('barang')->get(),
            'pembayaran' => $transaksi->pembayaran()->orderBy('id_pembayaran')->get(),
        ]);
    }

    public function history(Request $request)
    {
        $rows = Transaksi::query()
            ->where('id_user', (int) $this->currentUser()['id_user'])
            ->when($request->filled('tanggal_mulai'), fn ($q) => $q->whereDate('tanggal', '>=', $request->input('tanggal_mulai')))
            ->when($request->filled('tanggal_akhir'), fn ($q) => $q->whereDate('tanggal', '<=', $request->input('tanggal_akhir')))
            ->orderByDesc('tanggal')
            ->paginate(15)
            ->withQueryString();

        return view('cashier.history', compact('rows'));
    }

    public function detail(int $id)
    {
        return $this->receipt($id);
    }

    /**
     * Kasir hanya boleh membuka transaksi miliknya sendiri.
     */
    private function findOwnTransaction(int $id): Transaksi
    {
        $transaksi = Transaksi::with('user')
            ->whereKey($id)
            ->where('id_user', (int) $this->currentUser()['id_user'])
            ->first();

        abort_unless($transaksi, 404);

        return $transaksi;
    }
}
