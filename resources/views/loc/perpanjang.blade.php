@extends('layouts.app')

@section('content')
<div class="max-w-2xl mx-auto py-8 px-4">
    <div class="bg-white shadow-md rounded-lg p-6">
        {{-- Header --}}
        <div class="border-b pb-4 mb-6">
            <h2 class="text-xl font-bold text-gray-800">
                Perpanjang Promo LOC #{{ $loc->id }}
            </h2>
            <p class="text-sm text-gray-500 mt-1">
                Supplier: <span class="font-semibold text-gray-700">{{ $loc->supplier_name }}</span>
            </p>
        </div>

        {{-- Info Periode Saat Ini --}}
        <div class="bg-blue-50 border border-blue-200 rounded-md p-4 mb-6 text-sm text-blue-800">
            <p><strong>Periode Akhir Saat Ini:</strong> {{ \Carbon\Carbon::parse($loc->periode_akhir)->format('d M Y') }}</p>
            <p class="mt-1">
                <strong>Status Perpanjangan:</strong> 
                @if($loc->sudah_diperpanjang)
                    <span class="px-2 py-0.5 bg-green-100 text-green-800 rounded-full text-xs font-medium">Sudah Diperpanjang</span>
                @else
                    <span class="px-2 py-0.5 bg-yellow-100 text-yellow-800 rounded-full text-xs font-medium">Belum Diperpanjang</span>
                @endif
            </p>
        </div>

        {{-- Form Perpanjangan --}}
        {{-- Pastikan nama route 'loc.perpanjang.update' sesuai dengan web.php kamu --}}
        <form action="{{ route('loc.perpanjang.update', $loc->id) }}" method="POST">
            @csrf
            @method('PUT')

            {{-- Input Periode Akhir Baru --}}
            <div class="mb-4">
                <label for="periode_akhir" class="block text-sm font-medium text-gray-700 mb-1">
                    Periode Akhir Baru <span class="text-red-500">*</span>
                </label>
                <input 
                    type="date" 
                    name="periode_akhir" 
                    id="periode_akhir"
                    value="{{ old('periode_akhir', $loc->periode_akhir) }}"
                    min="{{ $loc->periode_akhir }}"
                    required
                    class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500 @error('periode_akhir') border-red-500 @enderror"
                >
                @error('periode_akhir')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Input No RAF Referensi (Otomatis mengubah sudah_diperpanjang jadi true jika diisi) --}}
            <div class="mb-6">
                <label for="no_raf_referensi" class="block text-sm font-medium text-gray-700 mb-1">
                    No. RAF Referensi
                </label>
                <input 
                    type="text" 
                    name="no_raf_referensi" 
                    id="no_raf_referensi"
                    value="{{ old('no_raf_referensi', $loc->no_raf_referensi) }}"
                    placeholder="Masukkan nomor RAF referensi..."
                    class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500 @error('no_raf_referensi') border-red-500 @enderror"
                >
                <p class="text-xs text-gray-500 mt-1">
                    *Mengisi kolom ini akan otomatis menandai promo sebagai <strong>Sudah Diperpanjang</strong>.
                </p>
                @error('no_raf_referensi')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Tombol Aksi --}}
            <div class="flex items-center justify-end gap-3 border-t pt-4">
                <a href="{{ url()->previous() }}" class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-md">
                    Batal
                </a>
                <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 rounded-md shadow-sm">
                    Simpan Perpanjangan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
