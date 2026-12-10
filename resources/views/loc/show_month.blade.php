@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-7xl px-4 py-8">
    
    {{-- Bagian Header & Tombol Kembali --}}
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <a href="{{ route('loc.index') }}" class="text-gray-400 hover:text-blue-600 transition-colors" title="Kembali ke Index">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                </a>
                <h1 class="text-2xl font-bold text-gray-900">Detail Loc</h1>
            </div>
            <p class="text-md text-black font-medium">Daftar seluruh transaksi loc pada periode <span class="font-bold text-gray-700">{{ $periodeTitle }}</span>.</p>
        </div>
    </div>
    <div class="flex ms-auto m-4 gap-2">
        <!-- <a href="{{ route('loc.export', ['year' => $year, 'month' => $month]) }}" class="bg-green-600 text-white px-4 py-2 rounded-lg font-semibold hover:bg-green-700 transition">
            Export Rekap CSV
        </a> -->
        <button type="button" onclick="openExportModal()" class="bg-blue-600 text-white px-4 py-2 rounded-lg font-semibold hover:bg-blue-700 transition">
            Export Rekap XLS
        </button>
        <a href="{{ route('loc.print', array_merge(['year' => $year, 'month' => $month], request()->only(['category_id', 'toko_id']))) }}" class="bg-red-600 text-white px-4 py-2 rounded-lg font-semibold hover:bg-blue-700 transition">
            Print
        </a>
    </div>

    {{-- Modal Export --}}
    <div id="exportModal" class="fixed inset-0 z-50 hidden bg-gray-100 bg-opacity-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-xl shadow-lg w-full max-w-sm p-6">
            <h3 class="text-lg font-bold mb-4">Export Rekap Detail</h3>
            <form action="{{ route('loc.export.excel') }}" method="GET">
                <input type="hidden" name="year" value="{{ $year }}">
                <input type="hidden" name="month" value="{{ $month }}">

                <label class="block text-xs font-semibold text-gray-500 mb-1">Category (kosongkan untuk semua)</label>
                <select name="category_id" class="w-full border-gray-300 rounded-md mb-4">
                    <option value="">Semua Category</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" {{ request('category_id') == $category->id ? 'selected' : '' }}>{{ $category->nama_kategori }}</option>
                    @endforeach
                </select>

                <label class="block text-xs font-semibold text-gray-500 mb-1">Store (kosongkan untuk semua)</label>
                <select name="toko_id" class="w-full border-gray-300 rounded-md mb-4">
                    <option value="">Semua Store</option>
                    @foreach ($tokos as $toko)
                        <option value="{{ $toko->id }}" {{ request('toko_id') == $toko->id ? 'selected' : '' }}>{{ $toko->nama_toko }}</option>
                    @endforeach
                </select>

                <div class="flex justify-end gap-2">
                    <button type="button" onclick="closeExportModal()" class="px-4 py-2 text-gray-600">Batal</button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg">Download</button>
                </div>
            </form>
        </div>
    </div>

    {{--  KOMPONEN FILTER --}}
    <x-filter-bar :suppliers="$suppliers" :tokos="$tokos" :categories="$categories" :pts="$pts" />

    <x-search-bar 
        placeholder="Masukkan user atau aksi..." 
        tableId="locDetail" 
    />

    <x-per-page/>

    {{-- Tabel Container (Card) --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table id="locDetail" class="w-full text-left text-sm text-gray-600">
                
                {{-- Head Tabel --}}
                <thead class="bg-gray-50 border-b border-gray-200 text-xs uppercase font-bold text-gray-500 tracking-wider">
                    <tr>
                        <th class="px-6 py-4 w-16 text-center">No</th>
                        <th class="px-6 py-4">Billed To Code</th>
                        <th class="px-6 py-4">Billed To Name</th>
                        <th class="px-6 py-4">Supplier Code</th>
                        <th class="px-6 py-4">Supplier Name</th>
                        <th class="px-6 py-4">Category</th>                        
                        <th class="px-6 py-4">Periode Promo</th>
                        <th class="px-6 py-4">Bisa Diperpanjang</th>
                        <th class="px-6 py-4">No. RAF</th>
                        <th class="px-6 py-4">No. Invoice</th>
                        <!-- <th class="px-6 py-4">Region</th> -->
                        <th class="px-6 py-4">Claim By</th>
                        <th class="px-6 py-4 text-right">Remarks</th>
                        @can('see_nominal')
                        <th class="px-6 py-4 text-right">Nominal</th>
                        @endcan
                        @if(auth()->user()->can('ready_to_buyer'))
                            <th class="px-6 py-4 text-right">Status</th>
                            <th class="px-6 py-4 text-right">AR Siap Count</th>
                            <th class="px-6 py-4 text-right">Latest Siap By</th>
                            <th class="px-6 py-4 text-right">Latest Siap At</th>
                            <th class="px-6 py-4 text-right">AR Cancel Count</th>
                            <th class="px-6 py-4 text-right">Latest AR Cancel By</th>
                            <th class="px-6 py-4 text-right">Latest AR Cancel At</th>
                        @endif

                        <th class="px-6 py-4 text-right">Status Invoice</th>

                        @if(auth()->user()->can('can_invoice') || auth()->user()->hasAnyRole(['superadmin', 'admin']))
                            <th class="px-6 py-4 text-right">Invoice Done Count</th>
                            <th class="px-6 py-4 text-right">Latest Done By</th>
                            <th class="px-6 py-4 text-right">Latest Done At</th>
                            <th class="px-6 py-4 text-right">Invoice Cancel Count</th>
                            <th class="px-6 py-4 text-right">Latest Cancel By</th>
                            <th class="px-6 py-4 text-right">Latest Cancel At</th>
                        @endif
                        @canany(['can_edit', 'can_renew', 'can_delete', 'can_update', 'can_print', 'can_invoice'])
                            <th class="px-6 py-4 text-right">Aksi</th>
                        @endcanany
                    </tr>
                </thead>
                
                {{-- Body Tabel --}}
                <tbody class="divide-y divide-gray-100">
                    @forelse($locs as $loc)
                        <tr class="hover:bg-gray-50 transition-colors" data-nominal="{{ $loc->nominal }}">
                            {{-- Nomor Urut --}}
                            <td class="px-6 py-4 text-center font-medium text-gray-500">
                                {{ $loop->iteration }}
                            </td>
            
                            <td class="px-6 py-4">
                                <div class="font-semibold text-gray-800">{{ $loc->bill_to_code }}</div>
                            </td>

                            <td class="px-6 py-4">
                                <div class="font-semibold text-gray-800">{{ $loc->bill_to_name }}</div>
                            </td>
                            
                            <td class="px-6 py-4">
                                <div class="font-semibold text-gray-800">{{ $loc->supplier_code }}</div>
                            </td>

                            {{-- Supplier (Kode & Nama) --}}
                            <td class="px-6 py-4">
                                <div class="font-semibold text-gray-800">{{ $loc->supplier_name }}</div>
                            </td>

                            <td class="px-6 py-4">
                                <div class="font-semibold text-gray-800">{{ $loc->categories->nama_kategori }}</div>
                            </td>
                            
                            {{-- Periode (Awal - Akhir) --}}
                            <td class="px-6 py-4">
                                <div class="text-xs font-semibold text-gray-700">
                                    {{ \Carbon\Carbon::parse($loc->periode_awal)->format('d M Y') }} 
                                    <span class="text-gray-400 mx-1">-</span> 
                                    {{ \Carbon\Carbon::parse($loc->periode_akhir)->format('d M Y') }}
                                </div>
                            </td>

                            <td class="px-6 py-4">
                                <div class="font-semibold text-gray-800">{{ $loc->bisa_diperpanjang ? 'Bisa' : "Tidak Bisa"  }}</div>
                            </td>                            
                        
                            {{-- No RAF --}}
                            <td class="px-6 py-4 font-bold text-gray-800">
                                <div>{{ $loc->no_raf ?? '-' }}</div>
                                @if($loc->documents->isNotEmpty() || $loc->document_path)
                                    <div class="mt-1 flex flex-wrap gap-1">
                                        @foreach($loc->documents as $doc)
                                            <a href="{{ route('loc.documents.download', $doc->id) }}" 
                                               target="_blank"
                                               title="Download Dokumen: {{ $doc->filename }}"
                                               class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 hover:bg-blue-100 border border-blue-200 text-[10px] font-medium transition">
                                                <span>📎</span> {{ Str::limit($doc->filename, 15) }}
                                            </a>
                                        @endforeach
                                        @if($loc->document_path)
                                            <a href="{{ route('loc.download', $loc->id) }}" 
                                               target="_blank"
                                               title="Download Dokumen Utama"
                                               class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-amber-50 text-amber-700 hover:bg-amber-100 border border-amber-200 text-[10px] font-medium transition">
                                                <span>📎</span> Dokumen Utama
                                            </a>
                                        @endif
                                    </div>
                                @endif
                            </td>

                            {{-- No. Invoice Goodwill --}}
                            <td class="px-6 py-4">
                                @if($loc->invoiceGoodwills->isNotEmpty())
                                    <div class="flex flex-col gap-1.5">
                                        @foreach($loc->invoiceGoodwills as $inv)
                                            <button type="button" 
                                                    onclick="showGoodwillPayments('{{ addslashes($inv->inv_no) }}', '{{ addslashes($loc->no_raf ?? '') }}')" 
                                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-semibold bg-indigo-50 text-indigo-700 hover:bg-indigo-100 hover:text-indigo-900 border border-indigo-200 transition text-left cursor-pointer shadow-xs group"
                                                    title="Klik untuk melihat detail payment Goodwill: {{ $inv->inv_no }}">
                                                <svg class="w-3.5 h-3.5 text-indigo-500 group-hover:scale-110 transition-transform flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                                </svg>
                                                <span>{{ $inv->inv_no }}</span>
                                            </button>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="text-xs text-gray-400 font-medium italic">-</span>
                                @endif
                            </td>

                            {{-- Store --}}
                            <td class="px-6 py-4">
                                <span class="bg-gray-100 text-gray-700 border border-gray-200 font-semibold px-2 py-1 rounded text-xs">
                                    {{ $loc->daftar_toko_formatted }}
                                </span>
                            </td>
                            
                            {{-- Remarks --}}
                            <td class="px-6 py-4">
                                <span class="bg-gray-100 text-gray-700 border border-gray-200 font-semibold px-2 py-1 rounded text-xs">
                                    {{ $loc->remarks }}
                                </span>
                            </td>
                            
                            @can('see_nominal')
                            {{-- Nominal --}}
                            <td class="px-6 py-4 text-right font-bold text-green-600">
                                Rp {{ number_format($loc->nominal, 0, ',', '.') }}
                            </td>
                            @endcan

                            @if(auth()->user()->can('ready_to_buyer'))
                            <td class="px-6 py-4">
                                <button type="button" onclick="showArStatusLogs('loc', {{ $loc->id }}, '{{ addslashes($loc->no_raf ?? '-') }}')" class="hover:opacity-80 transition cursor-pointer" title="Klik untuk Melihat Riwayat Log Status AR">
                                    <span class="bg-gray-100 {{ $loc->status_email === 'aktif' ? 'text-gray-700' : 'text-emerald-700' }} border border-gray-200 font-semibold px-2 py-1 rounded text-xs inline-flex items-center gap-1">
                                        {{ $loc->status_email === 'aktif' ? 'Belum Siap' : 'Siap' }} 📋
                                    </span>
                                </button>
                            </td>
                            <td class="px-6 py-4">
                                <span class="bg-gray-100 text-emerald-700 border border-gray-200 font-semibold px-2 py-1 rounded text-xs">
                                    {{ $loc->ar_ready_count ?? 0 }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="bg-gray-100 text-emerald-700 border border-gray-200 font-semibold px-2 py-1 rounded text-xs">
                                    {{ $loc->ar_ready_by ?? '-' }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="bg-gray-100 text-emerald-700 border border-gray-200 font-semibold px-2 py-1 rounded text-xs">
                                    {{ $loc->ar_ready_at ?? '-' }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="bg-gray-100 text-rose-600 border border-gray-200 font-semibold px-2 py-1 rounded text-xs">
                                    {{ $loc->ar_cancel_count ?? 0 }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="bg-gray-100 text-rose-600 border border-gray-200 font-semibold px-2 py-1 rounded text-xs">
                                    {{ $loc->ar_cancel_by ?? '-' }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="bg-gray-100 text-rose-600 border border-gray-200 font-semibold px-2 py-1 rounded text-xs">
                                    {{ $loc->ar_cancel_at ?? '-' }}
                                </span>
                            </td>
                            @endif

                            <td class="px-6 py-4">
                                <button type="button" onclick="showInvoiceLogs('loc', {{ $loc->id }}, '{{ addslashes($loc->no_raf ?? '-') }}')" class="hover:opacity-80 transition cursor-pointer" title="Klik untuk Melihat Riwayat Log Invoice">
                                    <span class="bg-gray-100 {{ $loc->invoice_status === true ? 'text-green-700' : 'text-gray-700' }} border border-gray-200 font-bold px-2 py-1 rounded text-xs inline-flex items-center gap-1">
                                        {{ $loc->invoice_status === true ? 'Done' : 'Not Done' }} 📋
                                    </span>
                                </button>
                            </td>


                            @if(auth()->user()->can('can_invoice') || auth()->user()->hasAnyRole(['superadmin', 'admin']))
                                <td class="px-6 py-4">
                                    <span class="bg-gray-100 text-green-600 border border-gray-200 font-semibold px-2 py-1 rounded text-xs">
                                        {{ $loc->invoice_done_count ?? 0 }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="bg-gray-100 text-green-600 border border-gray-200 font-semibold px-2 py-1 rounded text-xs">
                                        {{ $loc->invoice_done_by ?? '-' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="bg-gray-100 text-green-600 border border-gray-200 font-semibold px-2 py-1 rounded text-xs">
                                        {{ $loc->invoice_done_at ?? '-' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="bg-gray-100 text-red-600 border border-gray-200 font-semibold px-2 py-1 rounded text-xs">
                                        {{ $loc->invoice_cancel_count ?? 0 }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="bg-gray-100 text-red-600 border border-gray-200 font-semibold px-2 py-1 rounded text-xs">
                                        {{ $loc->invoice_cancel_by ?? '-' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="bg-gray-100 text-red-600 border border-gray-200 font-semibold px-2 py-1 rounded text-xs">
                                        {{ $loc->invoice_cancel_at ?? '-' }}
                                    </span>
                                </td>
                            @endif

                            {{-- Aksi --}}
                            <td class="px-6 py-4 text-center">
                                <div class="flex flex-row justify-center items-center gap-x-2">
                                    {{-- Tombol Edit --}}
                                    @if ($loc->invoice_status == 0)
                                        @can('can_edit')
                                        <a href="{{ route('loc.edit', ['loc' => $loc->id, 'page' => request('page')]) }}" title="Edit Data">
                                            ✎
                                        </a>
                                        @endcan
                                    @elseif ($loc->invoice_status == 1 && auth()->user()->hasAnyRole(['superadmin', 'admin']))
                                        @can('can_edit')
                                        <a href="{{ route('loc.edit', ['loc' => $loc->id, 'page' => request('page')]) }}" title="Edit Data">
                                            ✎
                                        </a>
                                        @endcan
                                    @endif

                                    @php
                                        // Ubah periode_akhir menjadi instance Carbon agar bisa dibandingkan
                                        $periodeAkhir = \Carbon\Carbon::parse($loc->periode_akhir);
                                    @endphp

                                    {{-- Muncul jika periode_akhir sudah kurang dari hari ini (sudah lewat/kadaluarsa) --}}
                                    @if (!is_null($loc->periode_akhir) && now()->gte(\Carbon\Carbon::parse($loc->periode_akhir)->subMonths(3)) && $loc->bisa_diperpanjang != 0)
                                        @can('can_renew')
                                        <a href="{{ route('loc.renew.index', ['id' => $loc->id]) }}" title="Perpanjang Loc">🆕</a>
                                        @endcan
                                    @endif

                                    @can('can_print')
                                        <a href="{{ route('document.select-stores', ['type' => 'loc', 'id' => $loc->id]) }}" title="Print Dokumen">
                                            🖨️
                                        </a>
                                    @endcan

                                    @can('can_update')
                                        @if(\App\Services\CategorySpvService::userCanToggleReadiness(auth()->user(), $loc->categories))
                                            @if($loc->status_email == 'aktif' && $loc->invoice_status == 0)
                                                <a href="{{ route('loc.status-tidak-aktif', $loc->id) }}" title="Tandai Sudah Siap ke AR">
                                                    ✅
                                                </a>
                                            @else
                                                @if ($loc->invoice_status == 0)
                                                    <a href="{{ route('loc.status-aktif', $loc->id) }}" title="Tandai Belum Siap ke AR">
                                                        ❌
                                                    </a>
                                                @endif
                                            @endif
                                        @endif
                                    @endcan

                                    @can('can_invoice')
                                        @if($loc->invoice_status == 1)
                                            <a href="{{ route('loc.invoice-status', $loc->id) }}" title="Tandai Belum Invoicing">
                                                📑
                                            </a>
                                        @else
                                            <a href="{{ route('loc.invoice-status', $loc->id) }}" title="Tandai Sudah Invoicing">
                                                📑
                                            </a>
                                        @endif
                                    @endcan

                                    {{-- Tombol Lihat Riwayat Log Invoice --}}
                                    <button type="button" onclick="showInvoiceLogs('loc', {{ $loc->id }}, '{{ addslashes($loc->no_raf ?? '-') }}')" title="Lihat Riwayat Log Invoice (Done / Cancel Oleh & Tanggal/Jam)" class="hover:opacity-80 transition cursor-pointer">
                                        📋
                                    </button>

                                    @can('can_delete')
                                    {{-- Tombol Hapus --}}
                                    <form action="{{ route('loc.destroy', $loc->id) }}" method="POST" class="inline">
                                        @csrf 
                                        @method('DELETE')
                                        <button type="submit" class="cursor-pointer text-red-500 hover:text-red-700 transition-colors duration-200" onclick="return confirm('Yakin hapus data ini?')" title="Hapus Data">
                                            🗑
                                        </button>
                                    </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="25" class="px-6 py-12 text-center">
                                <div class="flex flex-col items-center justify-center text-gray-400">
                                    <svg class="w-12 h-12 mb-3 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path></svg>
                                    <span class="font-medium text-gray-500">Tidak ada data transaksi di bulan ini.</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>

                @if($locs->count() > 0)
                <tfoot class="bg-gray-50 border-t border-gray-200">
                    <tr>
                        <td colspan="9" class="px-6 py-4 text-right font-bold text-gray-800 uppercase tracking-wider text-xs">
                            Grand Total:
                        </td>
                        <td class="px-6 py-4 text-right font-bold text-blue-700 text-base">
                            Rp <span id="locGrandTotal">{{ number_format($locs->sum('nominal'), 0, ',', '.') }}</span>
                        </td>
                        <td colspan="10"></td>
                    </tr>
                </tfoot>
                @endif
                
            </table>
        </div>
    </div>

    <div class="my-2">
        {{ $locs->links() }}
    </div>

</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const searchInput = document.querySelector('.dynamic-search-bar[data-target="locDetail"]');
        const totalEl = document.getElementById('locGrandTotal');
        if (!searchInput || !totalEl) return;

        function recalcGrandTotal() {
            let total = 0;
            document.querySelectorAll('#locDetail tbody tr').forEach(function (row) {
                if (row.style.display === 'none') return;
                total += parseFloat(row.dataset.nominal || 0);
            });
            totalEl.textContent = total.toLocaleString('id-ID');
        }

        searchInput.addEventListener('input', recalcGrandTotal);
    });

    function openExportModal() { document.getElementById('exportModal').classList.remove('hidden'); }
    function closeExportModal() { document.getElementById('exportModal').classList.add('hidden'); }
</script>
@endsection