@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto p-6 bg-white rounded shadow">
    @if(session('success'))
        <div class="mb-4 p-4 bg-green-100 text-green-800 rounded">
            {{ session('success') }}
        </div>
    @endif

    <h1 class="text-2xl font-semibold mb-6">Daftar Peminjaman</h1>

    @if(Auth::user()->role === 'admin' || Auth::user()->role === 'guru')
        <a href="{{ route('loans.create') }}" class="bg-blue-600 text-white px-5 py-2 rounded hover:bg-blue-700 transition inline-block mb-6">
            Pinjam Buku Baru
        </a>
    @endif

    @if($loans->count())
        <div class="overflow-x-auto">
            <table class="min-w-full bg-white rounded shadow overflow-hidden">
                <thead class="bg-gray-100 border-b border-gray-300">
                    <tr>
                        <th class="text-left py-3 px-6 font-semibold text-gray-700">Buku</th>
                        <th class="text-left py-3 px-6 font-semibold text-gray-700">Peminjam</th>
                        <th class="text-left py-3 px-6 font-semibold text-gray-700">Tanggal Pinjam</th>
                        <th class="text-left py-3 px-6 font-semibold text-gray-700">Tanggal Pengembalian</th>
                        <th class="text-left py-3 px-6 font-semibold text-gray-700">Status</th>
                        <th class="text-left py-3 px-6 font-semibold text-gray-700">Denda</th>
                        <th class="text-left py-3 px-6 font-semibold text-gray-700">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($loans as $loan)
                        <tr class="border-b border-gray-200 hover:bg-gray-50">
                            <td class="py-3 px-6">{{ $loan->book->title }}</td>
                            <td class="py-3 px-6">{{ $loan->user->name }}</td>
                            <td class="py-3 px-6">{{ $loan->loaned_at->toDateString() }}</td>
                            <td class="py-3 px-6">
                                @if($loan->status === 'kembali' || $loan->status === 'returned')
                                    {{ $loan->actual_returned_at ? $loan->actual_returned_at->toDateString() : ($loan->returned_at ? $loan->returned_at->toDateString() : '-') }}
                                @else
                                    {{ $loan->returned_at ? $loan->returned_at->toDateString() : '-' }}
                                @endif
                            </td>
                            <td class="py-3 px-6">
                                @if($loan->status === 'kembali' || $loan->status === 'returned')
                                    Kembali
                                @elseif($loan->status === 'pending')
                                    Menunggu Persetujuan
                                @elseif($loan->status === 'rejected')
                                    Ditolak
                                @elseif($loan->status === 'approved')
                                    Disetujui
                                @else
                                    {{ ucfirst($loan->status) }}
                                @endif
                            </td>
                            <td class="py-3 px-6 text-red-600 font-semibold">
                                @if($loan->calculate_fine > 0)
                                    @if($loan->is_paid)
                                        <span class="text-green-600">Dibayar</span>
                                    @else
                                        Rp {{ number_format($loan->calculate_fine, 0, ',', '.') }}
                                    @endif
                                @else
                                    -
                                @endif
                            </td>
                            <td class="py-3 px-6">
                                @if($loan->status === 'pending' && Auth::user()->role === 'admin')
                                    <form action="{{ route('loans.approve', $loan->id) }}" method="POST" class="inline mr-2">
                                        @csrf
                                        <button type="submit" class="border-2 border-green-500 text-black px-3 py-1 rounded hover:bg-green-50 transition text-sm">
                                            Setujui
                                        </button>
                                    </form>
                                    <form action="{{ route('loans.reject', $loan->id) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="border-2 border-red-500 text-black px-3 py-1 rounded hover:bg-red-50 transition text-sm">
                                            Tolak
                                        </button>
                                    </form>
                                @elseif($loan->status === 'pinjam')
                                    @if(Auth::user()->role === 'admin' || Auth::user()->role === 'guru' || (Auth::user()->role === 'siswa' && $loan->user_id === Auth::id()))
                                        <form action="{{ route('loans.return', ['loanId' => $loan->id]) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" class="border-2 border-green-500 text-black px-3 py-1 rounded hover:bg-green-50 transition text-sm">
                                                Kembalikan Buku
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-gray-500 text-sm">-</span>
                                    @endif
                                @elseif($loan->status === 'kembali' || $loan->status === 'returned')
                                    <span class="text-green-500 text-sm">Dikembalikan</span>
                                @elseif(Auth::user()->role === 'admin' && $loan->calculate_fine > 0 && !$loan->is_paid)
                                    <form action="{{ route('loans.payFine', $loan->id) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="border-2 border-blue-500 text-black px-3 py-1 rounded hover:bg-blue-50 transition text-sm">
                                            Bayar Denda
                                        </button>
                                    </form>
                                @else
                                    <span class="text-gray-500 text-sm">-</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <p class="text-gray-600">Belum ada data peminjaman.</p>
    @endif
</div>
@endsection
