@extends('layouts.app')

@section('content')
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <div class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-sm font-semibold uppercase tracking-wide text-blue-600">Workspace</p>
                <h1 class="mt-1 text-3xl font-bold text-gray-900">Spreadsheet</h1>
                <p class="mt-2 text-sm text-gray-600">Kelola spreadsheet dan file Excel Anda di satu tempat.</p>
                <p class="mt-1 text-sm text-gray-600">Atur user yang dapat mengakses setiap dokumen melalui daftar dokumen.</p>
            </div>
            <div class="rounded-lg border border-gray-200 bg-white px-4 py-3 shadow-sm">
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Total dokumen</p>
                <p class="mt-1 text-2xl font-bold text-gray-900">{{ $spreadsheets->count() }}</p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
            <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <div class="mb-4">
                    <span class="text-xs font-semibold uppercase tracking-wide text-blue-600">Opsi 1</span>
                    <h2 class="mt-1 text-lg font-semibold text-gray-900">Buat spreadsheet kosong</h2>
                    <p class="mt-1 text-sm text-gray-500">Mulai dokumen baru di Google Sheets.</p>
                </div>
                <form action="{{ route('spreadsheets.store.blank') }}" method="POST" class="space-y-3">
                    @csrf
                    <div>
                        <label for="blank-title" class="mb-1 block text-sm font-medium text-gray-700">Nama dokumen</label>
                        <input id="blank-title" type="text" name="title" value="{{ old('title') }}"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                            placeholder="Contoh: Laporan penjualan" maxlength="255" required>
                    </div>
                    <button type="submit"
                        class="w-full rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                        Buat spreadsheet
                    </button>
                </form>
            </section>

            <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <div class="mb-4">
                    <span class="text-xs font-semibold uppercase tracking-wide text-emerald-600">Opsi 2</span>
                    <h2 class="mt-1 text-lg font-semibold text-gray-900">Upload file Excel</h2>
                    <p class="mt-1 text-sm text-gray-500">File akan dikonversi agar dapat dibuka di editor.</p>
                </div>
                <form action="{{ route('spreadsheets.store.upload') }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <div>
                        <label for="excel-file" class="mb-1 block text-sm font-medium text-gray-700">Pilih file</label>
                        <input id="excel-file" type="file" name="excel_file" accept=".xlsx,.xls,.csv" required
                            class="block w-full rounded-lg border border-gray-300 text-sm text-gray-700 file:mr-3 file:border-0 file:bg-gray-100 file:px-3 file:py-2 file:text-sm file:font-medium hover:file:bg-gray-200">
                        <p class="mt-1 text-xs text-gray-500">Format XLSX, XLS, atau CSV; maksimum 10 MB.</p>
                    </div>
                    <button type="submit"
                        class="w-full rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2">
                        Upload dan buka
                    </button>
                </form>
            </section>

            <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <div class="mb-4">
                    <span class="text-xs font-semibold uppercase tracking-wide text-violet-600">Opsi 3</span>
                    <h2 class="mt-1 text-lg font-semibold text-gray-900">Tautkan Google Sheets</h2>
                    <p class="mt-1 text-sm text-gray-500">Tambahkan spreadsheet yang sudah ada.</p>
                </div>
                <form action="{{ route('spreadsheets.store.link') }}" method="POST" class="space-y-3">
                    @csrf
                    <div>
                        <label for="link-title" class="mb-1 block text-sm font-medium text-gray-700">Nama dokumen</label>
                        <input id="link-title" type="text" name="title" value="{{ old('title') }}"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm shadow-sm focus:border-violet-500 focus:outline-none focus:ring-2 focus:ring-violet-500/20"
                            placeholder="Nama dokumen" maxlength="255" required>
                    </div>
                    <div>
                        <label for="sheet-url" class="mb-1 block text-sm font-medium text-gray-700">URL Google Sheets</label>
                        <input id="sheet-url" type="url" name="sheet_url" value="{{ old('sheet_url') }}"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm shadow-sm focus:border-violet-500 focus:outline-none focus:ring-2 focus:ring-violet-500/20"
                            placeholder="https://docs.google.com/spreadsheets/..." required>
                    </div>
                    <button type="submit"
                        class="w-full rounded-lg bg-violet-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-violet-700 focus:outline-none focus:ring-2 focus:ring-violet-500 focus:ring-offset-2">
                        Simpan tautan
                    </button>
                </form>
            </section>
        </div>

        <section class="mt-8 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="border-b border-gray-200 px-5 py-4 sm:px-6">
                <h2 class="text-lg font-semibold text-gray-900">Dokumen saya</h2>
                <p class="mt-1 text-sm text-gray-500">Spreadsheet yang Anda buat, upload, tautkan, atau dibagikan kepada Anda.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th scope="col" class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 sm:px-6">Nama dokumen</th>
                            <th scope="col" class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Sumber</th>
                            <th scope="col" class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Terakhir diubah</th>
                            <th scope="col" class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500 sm:px-6">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white">
                        @forelse ($spreadsheets as $item)
                            <tr class="hover:bg-gray-50">
                                <td class="whitespace-nowrap px-5 py-4 sm:px-6">
                                    <a href="{{ route('spreadsheets.edit', $item->id) }}" class="font-medium text-gray-900 hover:text-blue-700">
                                        {{ $item->title }}
                                    </a>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    @php
                                        $sourceLabels = ['blank' => 'Dibuat', 'upload' => 'Upload', 'link' => 'Tautan'];
                                    @endphp
                                    <span class="inline-flex rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-700">
                                        {{ $sourceLabels[$item->source_type] ?? ucfirst($item->source_type) }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-500">
                                    {{ optional($item->updated_at)->diffForHumans() ?? '-' }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-right text-sm sm:px-6">
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('spreadsheets.edit', $item->id) }}"
                                            class="rounded-md bg-blue-50 px-3 py-1.5 font-medium text-blue-700 hover:bg-blue-100">
                                            Buka / edit
                                        </a>
                                        <a href="{{ route('spreadsheets.download', $item->id) }}"
                                            class="rounded-md bg-emerald-50 px-3 py-1.5 font-medium text-emerald-700 hover:bg-emerald-100">
                                            Download
                                        </a>
                                        @include('spreadsheets._share-users', [
                                            'item' => $item,
                                            'users' => $users,
                                            'sharedUserIds' => $sharedUserIdsBySpreadsheet[$item->spreadsheet_id] ?? [],
                                        ])
                                        <form action="{{ route('spreadsheets.destroy', $item->id) }}" method="POST"
                                            onsubmit="return confirm('Hapus dokumen dari daftar Anda? File di Drive hanya dihapus jika tidak dibagikan ke user lain.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="rounded-md bg-red-50 px-3 py-1.5 font-medium text-red-700 hover:bg-red-100">
                                                Hapus akses / dokumen
                                            </button>
                                        </form>

                                        <form action="{{ route('spreadsheets.disconnect', $item->id) }}" method="POST"
                                            onsubmit="return confirm('Disconnect dokumen ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="rounded-md bg-orange-50 px-3 py-1.5 font-medium text-red-700 hover:bg-orange-100">
                                                Disconnect dari Sistem
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-12 text-center sm:px-6">
                                    <p class="font-medium text-gray-900">Belum ada spreadsheet</p>
                                    <p class="mt-1 text-sm text-gray-500">Buat dokumen baru, upload file Excel, atau tautkan Google Sheets.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
