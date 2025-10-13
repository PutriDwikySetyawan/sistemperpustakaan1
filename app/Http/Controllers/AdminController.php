<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Loan;

class AdminController extends Controller
{
    public function index ()
    {
        return view ('dashboard.admin');
    }

    public function fines()
    {
        $userFines = Loan::with('user')
            ->whereNotNull('fine_paid_at')
            ->selectRaw('user_id, SUM(fine_amount) as total_fine, COUNT(*) as loan_count')
            ->groupBy('user_id')
            ->with('user')
            ->get()
            ->map(function ($loan) {
                return [
                    'user' => $loan->user,
                    'total_fine' => $loan->total_fine,
                    'loan_count' => $loan->loan_count,
                ];
            });

        $totalPaid = Loan::whereNotNull('fine_paid_at')->sum('fine_amount');

        return view('admin.fines', compact('userFines', 'totalPaid'));
    }
}
