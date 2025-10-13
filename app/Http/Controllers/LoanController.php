<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Loan;
use App\Models\Book;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class LoanController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $loans = Loan::with(['user', 'book'])->latest()->paginate(10);
        return view('loans.index', compact('loans'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $books = Book::where('stock', '>', 0)->get();
        return view('loans.create', compact('books'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'book_id' => 'required|exists:books,id',
            'loan_date' => 'required|date',
            'return_date' => 'required|date|after:loan_date',
            'user_id' => 'nullable|exists:users,id',
        ]);

        $userId = $request->user_id ?? Auth::id();
        $user = User::findOrFail($userId);
        $book = Book::findOrFail($request->book_id);

        if ($book->stock <= 0) {
            return back()->withErrors(['book_id' => 'Buku tidak tersedia.']);
        }
        $status = ($user->role === 'siswa') ? 'pending' : 'pinjam';

        DB::transaction(function () use ($userId, $request, $book, $status) {
            Loan::create([
                'user_id' => $userId,
                'book_id' => $book->id,
                'loaned_at' => $request->loan_date,
                'returned_at' => $request->return_date,
                'status' => $status,
            ]);

            if ($status === 'pinjam') {
                $book->decrement('stock');
            }
        });

        $message = ($status === 'pending') ? 'Permintaan peminjaman menunggu persetujuan admin.' : 'Peminjaman berhasil diajukan.';

        return redirect()->route('loans.history')->with('success', $message);
    }

    /**
     * Display the specified resource.
     */
    public function show(Loan $loan)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Loan $loan)
    {
        $books = Book::where('stock', '>', 0)->get();
        return view('loans.edit', compact('loan', 'books'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Loan $loan)
    {
        $request->validate([
            'book_id' => 'required|exists:books,id',
            'loan_date' => 'required|date',
            'return_date' => 'required|date|after:loan_date',
        ]);

        $book = Book::findOrFail($request->book_id);

        DB::transaction(function () use ($request, $loan, $book) {
            $loan->update([
                'book_id' => $book->id,
                'loaned_at' => $request->loan_date,
                'returned_at' => $request->return_date,
            ]);

            // Handle stock if book changed
            if ($loan->getOriginal('book_id') != $book->id) {
                $oldBook = Book::find($loan->getOriginal('book_id'));
                $oldBook->increment('stock');
                $book->decrement('stock');
            }
        });

        return redirect()->route('loans.index')->with('success', 'Peminjaman berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Loan $loan)
    {
        DB::transaction(function () use ($loan) {
            $book = $loan->book;
            $loan->delete();
            $book->increment('stock');
        });

        return redirect()->route('loans.index')->with('success', 'Peminjaman berhasil dihapus.');
    }

    /**
     * Display loan history.
     */
    public function history()
    {
        if (Auth::user()->role === 'admin') {
            $loans = Loan::with(['user', 'book'])->latest()->paginate(10);
        } else {
            $loans = Loan::with(['user', 'book'])->where('user_id', Auth::id())->latest()->paginate(10);
        }
        return view('loans.history', compact('loans'));
    }

    /**
     * Return a book.
     */
    public function returnBook(Request $request, $loanId)
    {
        $loan = Loan::findOrFail($loanId);

        if ($loan->user_id != Auth::id() && Auth::user()->role !== 'admin') {
            abort(403);
        }

        // Calculate fine based on actual return date
        $expectedReturn = \Carbon\Carbon::parse($loan->returned_at);
        $actualReturn = now();
        $daysLate = max(0, $actualReturn->diffInDays($expectedReturn, false));

        $fineAmount = 0;
        if ($daysLate >= 1) {
            $fineAmount = $daysLate * 5000;
        }

        $loan->update([
            'actual_returned_at' => $actualReturn,
            'status' => 'kembali',
            'fine_amount' => $fineAmount,
        ]);

        $loan->book->increment('stock');

        if (Auth::user()->role === 'admin') {
            return redirect()->route('loans.index')->with('success', 'Buku berhasil dikembalikan.');
        }

        return redirect()->route('loans.history')->with('success', 'Buku berhasil dikembalikan.');
    }

    /**
     * Approve a loan (admin only).
     */
    public function approve($id)
    {
        $loan = Loan::findOrFail($id);

        if ($loan->status !== 'pending') {
            return redirect()->back()->with('error', 'Hanya peminjaman pending yang bisa disetujui.');
        }

        DB::transaction(function () use ($loan) {
            $loan->update(['status' => 'pinjam']);
            $loan->book->decrement('stock');
        });

        return redirect()->back()->with('success', 'Peminjaman disetujui dan stok buku berkurang.');
    }

    /**
     * Reject a loan (admin only).
     */
    public function reject($id)
    {
        if (Auth::user()->role !== 'admin') {
            abort(403);
        }

        $loan = Loan::findOrFail($id);

        if ($loan->status !== 'pending') {
            return redirect()->back()->with('error', 'Hanya peminjaman pending yang bisa ditolak.');
        }

        $loan->update(['status' => 'rejected']);

        return redirect()->back()->with('success', 'Peminjaman ditolak.');
    }

    /**
     * Pay fine for a loan (admin only).
     */
    public function payFine($id)
    {
        if (Auth::user()->role !== 'admin') {
            abort(403);
        }

        $loan = Loan::findOrFail($id);

        if ($loan->fine_amount <= 0 || $loan->fine_paid_at) {
            return redirect()->back()->with('error', 'Tidak ada denda untuk dibayar atau sudah dibayar.');
        }

        $loan->update(['fine_paid_at' => now()]);

        return redirect()->back()->with('success', 'Denda berhasil dicatat sebagai dibayar.');
    }
}
