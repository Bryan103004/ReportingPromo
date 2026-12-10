@extends('layouts.app')

@section('content')
    @php
        $sheetUrl = 'https://docs.google.com/spreadsheets/d/' . rawurlencode($spreadsheet->spreadsheet_id) . '/edit';
    @endphp

    <div class="px-4 py-6 sm:px-6 lg:px-8">
        <div class="mb-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <a href="{{ route('spreadsheets.index') }}" class="inline-flex items-center text-sm font-medium text-blue-700 hover:text-blue-900">
                    <svg class="mr-1.5 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                    </svg>
                    Kembali ke daftar
                </a>
                <h1 class="mt-2 truncate text-2xl font-bold text-gray-900 sm:text-3xl">{{ $spreadsheet->title }}</h1>
                <p class="mt-1 text-sm font-medium text-blue-700 bg-blue-50">
                    Google Sheets
                    <span class="mx-1 font-medium text-blue-700">•</span>
                    Terakhir diubah {{ optional($spreadsheet->updated_at)->diffForHumans() ?? '-' }}
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                <a href="{{ route('spreadsheets.download', $spreadsheet->id) }}"
                    class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                    Download .xlsx
                </a>
                <a href="{{ $sheetUrl }}" target="_blank" rel="noopener noreferrer"
                    class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                    Buka di Google Sheets
                    <svg class="ml-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 3h7v7m-1-6L10 14M5 7H4a1 1 0 00-1 1v12a1 1 0 001 1h12a1 1 0 001-1v-1" />
                    </svg>
                </a>
            </div>
        </div>

        <div class="mb-4 rounded-lg border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800">
            Perubahan disimpan otomatis oleh Google Sheets. Jika editor tidak tampil atau meminta akses, buka dokumen melalui tombol
            <span class="font-semibold">Buka di Google Sheets</span>.
        </div>

        <div class="w-full overflow-hidden border-t border-gray-200 bg-white">
            <iframe
                src="{{ $sheetUrl }}"
                title="Editor Google Sheets: {{ $spreadsheet->title }}"
                class="block h-[calc(100vh-115px)] w-full border-0"
                style="min-height: 600px;"
                loading="lazy"
                allowfullscreen>
            </iframe>
        </div>

    </div>
@endsection
