<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CashTransaction;
use App\Support\CashReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** F-09: catat pemasukan dan pengeluaran beserta bukti. */
class CashController extends Controller
{
    public function index(Request $request)
    {
        $month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->input('bulan')) ? $request->input('bulan') : now()->format('Y-m');

        return view('admin.cash.index', ['report' => CashReport::for($month)]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'type' => 'required|in:masuk,keluar',
            'category' => ['required', 'string', 'max:60'],
            'amount' => 'required|integer|min:1',
            'transaction_date' => 'required|date|before_or_equal:today',
            'description' => 'required|string|max:255',
            'proof' => [Rule::requiredIf($request->input('type') === 'keluar'), 'nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ], ['proof.required' => 'Bukti wajib dilampirkan untuk pengeluaran.'], [
            'type' => 'jenis', 'category' => 'kategori', 'amount' => 'jumlah', 'transaction_date' => 'tanggal', 'description' => 'keterangan', 'proof' => 'bukti',
        ]);

        $tx = CashTransaction::create([
            'type' => $data['type'],
            'category' => $data['category'],
            'amount' => $data['amount'],
            'transaction_date' => $data['transaction_date'],
            'description' => $data['description'],
            'proof_path' => $request->file('proof')?->store('cash-proofs', 'local'),
            'created_by' => $request->user()->id,
        ]);
        AuditLog::record('kas.dicatat', $tx, ['type' => $tx->type, 'amount' => $tx->amount, 'category' => $tx->category]);

        return redirect()->route('admin.cash.index', ['bulan' => $tx->transaction_date->format('Y-m')])->with('status', 'Transaksi kas dicatat.');
    }

    public function destroy(CashTransaction $transaction)
    {
        if ($transaction->payment_id) {
            return back()->withErrors(['cash' => 'Kas dari pembayaran IPL tidak bisa dihapus.']);
        }
        AuditLog::record('kas.dihapus', $transaction, $transaction->only(['type', 'amount', 'category', 'description']));
        $transaction->delete();
        if ($transaction->proof_path) {
            Storage::disk('local')->delete($transaction->proof_path);
        }

        return back()->with('status', 'Transaksi kas dihapus (tercatat di log audit).');
    }
}
