@extends('layouts.app')

@section('content')
<div class="max-w-6xl mx-auto p-6 bg-white rounded shadow">
    @if(session('success'))
        <div class="mb-4 p-4 bg-green-100 text-green-800 rounded">
            {{ session('success') }}
        </div>
    @endif

    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-semibold">Rekap Denda Peminjaman</h1>
        <a href="{{ route('admin.dashboard') }}" class="bg-gray-600 text-white px-4 py-2 rounded hover:bg-gray-700 transition">
            Kembali ke Dashboard
        </a>
    </div>

    @if(isset($totalPaid))
        <div class="mb-4 p-4 bg-blue-100 text-blue-800 rounded">
            Total Denda yang Sudah Dibayar: Rp {{ number_format($totalPaid, 0, ',', '.') }}
        </div>
    @endif

    @if($userFines->count())
        <div class="overflow-x-auto">
            <table class="min-w-full bg-white rounded shadow overflow-hidden">
                <thead class="bg-gray-100 border-b border-gray-300">
                    <tr>
                        <th class="text-left py-3 px-6 font-semibold text-gray-700">Nama</th>
                        <th class="text-left py-3 px-6 font-semibold text-gray-700">Role</th>
                        <th class="text-left py-3 px-6 font-semibold text-gray-700">Jumlah Denda (Rp)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($userFines as $userFine)
                        <tr class="border-b border-gray-200 hover:bg-gray-50">
                            <td class="py-3 px-6">{{ $userFine['user']->name }}</td>
                            <td class="py-3 px-6">{{ ucfirst($userFine['user']->role) }}</td>
                            <td class="py-3 px-6 font-semibold text-red-600">
                                Rp {{ number_format($userFine['total_fine'], 0, ',', '.') }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <p class="text-center text-gray-500">Belum ada data denda.</p>
    @endif
</div>
@endsection
