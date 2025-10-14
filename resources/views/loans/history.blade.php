@extends('layouts.app')

@section('content')
<div class="max-w-4xl mx-auto p-6 bg-white rounded shadow">
    @if(session('success'))
        <div class="mb-4 p-4 bg-green-100 text-green-800 rounded">
            {{ session('success') }}
        </div>
    @endif
    <h1 class="text-2xl font-semibold mb-6">Riwayat Peminjaman</h1>
    @if($loans->count())
        <table class="w-full border-collapse border border-gray-300">
            <thead>
                <tr class="bg-gray-100">
                    @if(Auth::user()->role === 'admin')
                        <th class="border border-gray-300 px-4 py-2 text-left">Peminjam</th>
                    @endif
                    <th class="border border-gray-300 px-4 py-2 text-left">Judul Buku</th>
                    <th class="border border-gray-300 px-4 py-2 text-left">Tanggal Pinjam</th>
                    <th class="border border-gray-300 px-4 py-2 text-left">Tanggal Pengembalian</th>
                    <th class="border border-gray-300 px-4 py-2 text-left">Status</th>
                    <th class="border border-gray-300 px-4 py-2 text-left">Denda</th>
                    @if(Auth::user()->role === 'admin')
                    <th class="border border-gray-300 px-4 py-2 text-left">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @foreach($loans as $loan)
                    <tr>
                        @if(Auth::user()->role === 'admin')
                            <td class="border border-gray-300 px-4 py-2">{{ $loan->user->name }}</td>
                        @endif
                        <td class="border border-gray-300 px-4 py-2">{{ $loan->book ? $loan->book->title : 'Buku tidak ditemukan' }}</td>
                        <td class="border border-gray-300 px-4 py-2">{{ $loan->loaned_at->toDateString() }}</td>
                        <td class="border border-gray-300 px-4 py-2">
                            @if($loan->status === 'kembali' || $loan->status === 'returned')
                                {{ $loan->actual_returned_at ? $loan->actual_returned_at->toDateString() : '-' }}
                            @else
                                {{ $loan->returned_at ? $loan->returned_at->toDateString() : '-' }}
                            @endif
                        </td>
                        <td class="border border-gray-300 px-4 py-2">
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
                        <td class="border border-gray-300 px-4 py-2 text-red-600 font-semibold">
                            @if($loan->status === 'kembali')
                                @if($loan->fine_amount > 0)
                                    @if($loan->is_paid)
                                        <span class="text-green-600">Dibayar</span>
                                    @else
                                        Rp {{ number_format($loan->fine_amount, 0, ',', '.') }}
                                    @endif
                                @else
                                    Rp 0
                                @endif
                            @else
                                @if($loan->calculate_fine > 0)
                                    Rp {{ number_format($loan->calculate_fine, 0, ',', '.') }}
                                @else
                                    -
                                @endif
                            @endif
                        </td>
                        @if(Auth::user()->role === 'admin')
                        <td class="border border-gray-300 px-4 py-2">
                            @if($loan->status === 'pinjam')
                                <form action="{{ route('loans.return', $loan->id) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" class="border-2 px-3 py-1 rounded transition text-sm border-green-500 text-green-700 hover:bg-green-50">
                                        Kembalikan Buku
                                    </button>
                                </form>
                            @elseif($loan->status === 'kembali' || $loan->status === 'returned')
                                <span class="text-green-500 text-sm">Dikembalikan</span>
                            @else
                                <span class="text-gray-500 text-sm">Tidak dapat dikembalikan</span>
                            @endif
                        </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="mt-4">
            {{ $loans->links() }}
        </div>
    @else
        <p class="text-center text-gray-500">Belum ada riwayat peminjaman.</p>
    @endif
</div>
@endsection
