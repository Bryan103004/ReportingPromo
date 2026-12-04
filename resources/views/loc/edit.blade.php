@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-7xl px-4 py-8">
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <!-- Header -->
        <div class="bg-blue-600 px-6 py-4 flex justify-between items-center">
            <h5 class="text-lg font-bold text-white m-0">Edit Data Loc</h5>
            <a href="{{ route('loc.index') }}" class="bg-white text-blue-600 px-4 py-2 rounded-lg text-sm font-semibold hover:bg-gray-50 transition-colors shadow-sm">
                Kembali
            </a>
        </div>

        <div class="p-6 md:p-8">
            <!-- Tampilkan Error Validasi Global (Jika Ada) -->
            @if ($errors->any())
                <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-6 rounded-md">
                    <ul class="text-sm text-red-700 list-disc list-inside m-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

        <form id="locEditForm" action="{{route('loc.update', ['loc' => $loc->id, 'page' => request('page')])}}" method="POST" class="p-6" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            
            {{-- Grid 2 Kolom --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                
                {{-- Kode Supplier --}}
                <div class="space-y-2">
                    <label for="choices-supplier" class="block text-sm font-medium text-gray-700 tracking-wide">
                        Kode Supplier <span class="text-rose-500 font-bold" title="Wajib diisi">*</span>
                    </label>
                    
                    <div class="flex items-center gap-3">
                        <div class="relative flex-1">
                            <select name="supplier_code" id="choices-supplier" 
                                class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 shadow-sm transition-all placeholder:text-gray-400 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20 disabled:cursor-not-allowed disabled:bg-gray-50 disabled:text-gray-500" 
                                required>
                                <option value="" disabled class="text-gray-400">Pilih atau cari supplier...</option>
                                @foreach ($supplierRafaksi as $supplier)
                                    <option value="{{ $supplier->kode_supplier }}" {{ old('supplier_code', $loc->supplier_code) == $supplier->kode_supplier ? 'selected' : '' }} class="text-gray-900">
                                        {{ $supplier->kode_supplier }} - {{ $supplier->nama_supplier }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        
                        <button type="button" onclick="openModal()" 
                            class="inline-flex h-[42px] shrink-0 items-center justify-center gap-1.5 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-all hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 active:bg-blue-800" 
                            title="Tambah Supplier Baru">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://w3.org">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path>
                            </svg>
                            <span>Baru</span>
                        </button>
                    </div>
                </div>

                {{-- Nama Supplier --}}
                <div>
                    <label for="supplier_name" class="block text-sm font-semibold text-gray-700 mb-1.5">Nama Supplier <span class="text-red-500">*</span></label>
                    <input type="text" name="supplier_name" id="supplier_name" value="{{ old('supplier_name', $loc->supplier_name) }}" class="w-full rounded-md border border-gray-300 px-4 py-2.5 text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none transition-colors" placeholder="Otomatis Terisi Saat Anda Memilih Kode Supplier" readonly required>
                </div>    
                
                {{-- Business Partner ID (Biltu) --}}
                <div>
                    <label for="choices-bp" class="block text-sm font-semibold text-gray-700 mb-1.5">
                        Business Partner ID (Biltu) <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <select name="bill_to_code" id="choices-bp" data-old-value="{{ old('bill_to_code', $loc->bill_to_code) }}"
                            class="w-full rounded-md border border-gray-300 bg-white px-4 py-2.5 text-sm text-gray-900 shadow-sm transition-all focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
                            <option value="" disabled selected class="text-gray-400">Pilih Supplier terlebih dahulu...</option>
                        </select>
                        <input type="hidden" name="bill_to_name" id="bill_to_name" value="{{ old('bill_to_name', $loc->bill_to_name) }}">
                    </div>
                    <p id="bp_status_text" class="text-xs text-gray-500 mt-1"></p>
                </div>    
                
                {{-- Category --}}
                <div>
                    <label for="category_id" class="block text-sm font-semibold text-gray-700 mb-1.5">
                        Category <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <select name="category_id" id="category_id" 
                            class="w-full rounded-md border border-gray-300 bg-white px-4 py-2.5 text-sm text-gray-900 shadow-sm transition-all focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500 appearance-none" 
                            required>
                            <option value="" disabled class="text-gray-400">-- Pilih Category --</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" {{ old('category_id', $loc->category_id) == $category->id ? 'selected' : '' }} class="text-gray-900">
                                    {{ $category->nama_kategori }}
                                </option>
                            @endforeach
                        </select>
                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-4 text-gray-500">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </div>
                    </div>
                </div>    
                
                {{-- Periode Awal --}}
                <div>
                    <label for="periode_awal" class="block text-sm font-semibold text-gray-700 mb-1.5">Periode Awal Loc<span class="text-red-500">*</span></label>
                    <input type="text" name="periode_awal" id="periode_awal" value="{{ old('periode_awal', $loc->periode_awal ? date('Y-m-d', strtotime($loc->periode_awal)) : '') }}" class="date-dmy w-full rounded-md border border-gray-300 px-4 py-2.5 text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none transition-colors" required>
                </div>

                {{-- Periode Akhir --}}
                <div>
                    <label for="periode_akhir" class="block text-sm font-semibold text-gray-700 mb-1.5">Periode Akhir Loc<span class="text-red-500">*</span></label>
                    <input type="text" name="periode_akhir" id="periode_akhir" value="{{ old('periode_akhir', $loc->periode_akhir ? date('Y-m-d', strtotime($loc->periode_akhir)) : '') }}" class="date-dmy w-full rounded-md border border-gray-300 px-4 py-2.5 text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none transition-colors" required>
                </div> 

                {{-- No. RAF --}}
                <div>
                    <label for="no_raf" class="block text-sm font-semibold text-gray-700 mb-1.5">No. RAF <span class="text-red-500">*</span></label>
                    <input type="text" name="no_raf" id="no_raf" value="{{ old('no_raf', $loc->no_raf) }}" class="w-full rounded-md border border-gray-300 px-4 py-2.5 text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none transition-colors" placeholder="Contoh: RAF/2026/001" required>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Status Email<span class="font-bold text-red-600">*</span></label>
                    <select name="status_email" class="w-full rounded-md border border-gray-300 px-4 py-2.5 text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none transition-colors" required>
                        <option value="aktif" {{ old('status_email', $loc->status_email) == 'aktif' ? 'selected' : '' }}>Aktif</option>
                        <option value="tidak_aktif" {{ old('status_email', $loc->status_email) == 'tidak_aktif' ? 'selected' : '' }}>Tidak Aktif</option>
                    </select>
                </div>

                {{-- Periode Bulan --}}
                <div>
                    <label for="periode_bulan" class="block text-sm font-semibold text-gray-700 mb-1.5">Periode Rekap<span class="text-red-500">*</span></label>
                    <input type="text" name="periode_bulan" id="periode_bulan" value="{{ old('periode_bulan', $loc->periode_bulan ? date('Y-m-d', strtotime($loc->periode_bulan)) : '') }}" class="date-dmy w-full rounded-md border border-gray-300 px-4 py-2.5 text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none transition-colors" required>
                </div>

                {{-- Bisa Diperpanjang --}}
                <div>
                    <label for="bisa_diperpanjang" class="block text-sm font-semibold text-gray-700 mb-1.5">
                        Bisa Perpanjang <span class="text-red-500">*</span>
                    </label>
                    
                    <div class="flex items-center mt-2">
                        {{-- Input hidden agar nilai 0 terkirim saat checkbox tidak dicentang --}}
                        <input type="hidden" name="bisa_diperpanjang" value="0">
                        
                        <input 
                            type="checkbox" 
                            name="bisa_diperpanjang" 
                            id="bisa_diperpanjang" 
                            value="1"
                            {{ old('bisa_diperpanjang', $loc->bisa_diperpanjang ?? false) ? 'checked' : '' }}
                            class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500 cursor-pointer"
                        >
                        <label for="bisa_diperpanjang" class="ml-2 text-sm text-gray-700 cursor-pointer select-none">
                            Ya, LOC ini dapat diperpanjang
                        </label>
                    </div>

                    @error('bisa_diperpanjang')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="md:col-span-2 text-lg font-semibold text-gray-700 border-b pb-2 mt-4">Pemilihan Toko (Store)</div>

                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Filter Berdasarkan Region</label>
                    <div class="flex items-center gap-4">
                    <select id="region_filter" onchange="fetchTokos(this.value)" class="block w-full md:w-1/2 rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                        <option value="">-- Pilih Region untuk memunculkan Toko --</option>
                        @foreach($regions as $region)
                            <option value="{{ $region->id }}">{{ $region->nama_region }}</option>
                        @endforeach
                    </select>
                    <label class="flex items-center text-sm text-slate-500">
                        <input type="checkbox" id="local_pt_filter" class="h-4 w-4 mr-2" /> Hanya PT. MITRA BELANJA ANDA
                    </label>
                    </div>
                </div>

                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Pilih Toko <span class="text-red-500">*</span></label>
                    
                    <div id="toko_container" class="grid grid-cols-2 md:grid-cols-4 gap-4 p-4 border rounded-md bg-gray-50 min-h-[100px]">
                        <div class="col-span-full text-center text-gray-400 text-sm py-4">
                            Silakan pilih region terlebih dahulu.
                        </div>
                    </div>
                </div>
                
                <input type="hidden" name="store" id="hidden_store_name" value="{{ old('store', $loc->store) }}">
                <input type="hidden" name="raf_sequence" id="raf_sequence" value="{{ old('raf_sequence', $loc->raf_sequence) }}">
            </div>

            {{-- Nominal (Full Width di bawah) --}}
            <div class="mb-8 mx-6">
                <label for="nominal_display" class="block text-sm font-semibold text-gray-700 mb-1.5">Nominal <span class="text-red-500">*</span></label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 flex items-center pl-4 pointer-events-none">
                        <span class="text-gray-500 text-sm font-medium">Rp</span>
                    </div>
                    <input type="text" id="nominal_display" value="{{ number_format((float) old('nominal', $loc->nominal), 0, ',', '.') }}" class="w-full rounded-md border border-gray-300 pl-10 pr-4 py-2.5 text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none transition-colors" placeholder="0" required>
                    <input type="hidden" name="nominal" id="nominal" value="{{ old('nominal', (float) $loc->nominal) }}">
                </div>
            </div> 

            <!-- Remark -->
            <div class="mb-8 mx-6">
                <label for="remarks" class="block text-sm font-semibold text-gray-700 mb-1.5">Remarks</label>  
                <textarea name="remarks" id="remarks" rows="3" class="w-full rounded-md border border-gray-300 px-4 py-2.5 text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none transition-colors @error('remarks') border-red-500 focus:ring-red-500 focus:border-red-500 @enderror" placeholder="Masukkan catatan di sini...">{{ old('remarks', $loc->remarks) }}</textarea>
            </div> 

            <div class="mb-8 mx-6">
                <label class="block text-sm font-semibold text-gray-700 mb-1.5">Dokumen Terlampir (PDF)</label>

                @if ($loc->documents->isNotEmpty() || $loc->document_path)
                    <div class="mb-4">
                        <ul class="divide-y divide-gray-200 rounded-lg border border-gray-200 bg-gray-50/50">
                            @foreach ($loc->documents as $doc)
                                <li class="flex items-center justify-between gap-3 px-4 py-2.5 text-sm hover:bg-white transition-colors">
                                    <div class="flex items-center gap-2 truncate">
                                        <span class="text-rose-500 font-bold text-xs uppercase px-1.5 py-0.5 rounded bg-rose-50 border border-rose-200">PDF</span>
                                        <a href="{{ route('loc.documents.download', $doc->id) }}" class="text-blue-600 hover:text-blue-800 hover:underline font-medium truncate" target="_blank" title="Klik untuk membuka/mengunduh">
                                            {{ $doc->filename }}
                                        </a>
                                    </div>
                                    <button type="button" onclick="submitDocumentDelete('{{ route('loc.documents.destroy', $doc->id) }}')" class="text-red-500 hover:text-red-700 hover:bg-red-50 px-2.5 py-1 rounded-md text-xs font-semibold shrink-0 transition border border-transparent hover:border-red-200">
                                        🗑️ Hapus
                                    </button>
                                </li>
                            @endforeach
                            @if($loc->document_path)
                                <li class="flex items-center justify-between gap-3 px-4 py-2.5 text-sm bg-yellow-50/40">
                                    <div class="flex items-center gap-2 truncate">
                                        <span class="text-amber-600 font-bold text-xs uppercase px-1.5 py-0.5 rounded bg-amber-50 border border-amber-200">UTAMA</span>
                                        <a href="{{ route('loc.download', $loc->id) }}" class="text-blue-600 hover:underline font-medium truncate" target="_blank">
                                            {{ $loc->document_original_name ?? basename($loc->document_path) }}
                                        </a>
                                    </div>
                                    <span class="text-[11px] text-gray-400 italic">Dokumen Utama</span>
                                </li>
                            @endif
                        </ul>
                    </div>
                @else
                    <div class="mb-4 flex items-center gap-2 p-3 text-xs text-amber-700 bg-amber-50 rounded-lg border border-amber-200">
                        <span>ℹ️</span> Belum ada dokumen PDF yang terlampir pada LOC ini.
                    </div>
                @endif

                <div class="rounded-lg border border-dashed border-gray-300 p-4 bg-gray-50/30">
                    <label for="document_file" class="block text-xs font-bold text-gray-700 mb-1">
                        + Unggah Dokumen Tambahan
                    </label>
                    <input type="file" name="document_file[]" id="document_file" accept="application/pdf" multiple class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm bg-white focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none transition-colors @error('document_file.*') border-red-500 @enderror">
                    <p class="text-xs text-gray-500 mt-1.5">Format PDF, maksimal 10MB per file. Bisa memilih lebih dari satu file sekaligus.</p>
                    @error('document_file.*')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- approve button moved below to avoid nested form --}}

            {{-- Action Buttons --}}
            <div class="m-4 flex items-center justify-end gap-3 pt-5 border-t border-gray-100">
                <a href="{{ route('loc.show_month', ['year' => $year, 'month' => $month, 'page' => request('page')]) }}" class="px-5 py-2 text-sm font-semibold text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">Batal</a>
                
                <button type="submit" class="px-5 py-2 text-sm font-semibold text-white bg-blue-600 rounded-lg hover:bg-blue-700 transition-colors">
                    Simpan Data
                </button>
            </div>
        </form>

        <!-- @if(!$loc->approved_at)
            <div class="mb-6 mx-6">
                <form action="{{ route('loc.approve', $loc->id) }}" method="POST">
                    @csrf
                    <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded">Approve &amp; Tampilkan Tanda Tangan</button>
                </form>
            </div>
        @else
            <div class="mb-6 mx-6 text-sm text-gray-600">Approved by: {{ $loc->approvedBy->name ?? '-' }} at {{ $loc->approved_at }}</div>
        @endif -->

        </div>
    </div>
</div>

<script>
    // Form dokumen dibuat lewat JS (bukan <form> bersarang di dalam form utama --
    // <form> nested tidak valid HTML dan browser akan "menaikkan" field-nya ke
    // form terluar, yang bisa bikin update dokumen malah men-trigger delete data utama).
    function submitDocumentDelete(url) {
        if (!confirm('Hapus dokumen ini?')) return;
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = url;
        form.style.display = 'none';
        form.innerHTML = `@csrf @method('DELETE')`;
        document.body.appendChild(form);
        form.submit();
    }

    let supplierList = @json($supplierRafaksi);
    window.allTokos = @json($tokos ?? []);
    window.tokoMetaMap = new Map();
    if (Array.isArray(window.allTokos)) {
        window.allTokos.forEach(t => window.tokoMetaMap.set(String(t.id), t));
    }

    function getSelectedTokoPtStatus() {
        let checkedIds = Array.from(document.querySelectorAll('#toko_container input[type=checkbox]:checked')).map(cb => cb.value);
        if (checkedIds.length === 0) {
            checkedIds = (window.selectedTokos || []).map(String);
        }
        if (checkedIds.length === 0) {
            return 'none';
        }

        let hasMba = false;
        let hasNonMba = false;
        checkedIds.forEach(id => {
            const meta = (window.tokoMetaMap && window.tokoMetaMap.get(String(id))) || {};
            const namaPt = (meta.nama_pt || '').toUpperCase();
            if (namaPt.includes('MITRA BELANJA ANDA') || namaPt.includes('MBA')) {
                hasMba = true;
            } else {
                hasNonMba = true;
            }
        });

        if (hasMba && !hasNonMba) return 'mba';
        if (!hasMba && hasNonMba) return 'non_mba';
        if (hasMba && hasNonMba) return 'mixed';
        return 'none';
    }

    function updateBillToName() {
        const bpSelect = document.getElementById('choices-bp');
        const nameInput = document.getElementById('bill_to_name');
        if (!bpSelect || !nameInput) return;
        const opt = bpSelect.options[bpSelect.selectedIndex];
        if (opt && opt.dataset && opt.dataset.name) {
            nameInput.value = opt.dataset.name;
        }
    }

    async function loadBiltuOptions(savedBpValue = null) {
        const supplierSelect = document.getElementById('choices-supplier');
        const bpSelect = document.getElementById('choices-bp');
        const bpHint = document.getElementById('bp_status_text');
        if (!bpSelect) return;

        const supplierCode = supplierSelect ? supplierSelect.value : '';
        if (!supplierCode) {
            bpSelect.disabled = true;
            bpSelect.innerHTML = '<option value="" disabled selected class="text-gray-400">Pilih Supplier terlebih dahulu...</option>';
            if (bpHint) bpHint.textContent = '';
            return;
        }

        const ptStatus = getSelectedTokoPtStatus();
        let url = '{{ url('/supplier_rafaksi') }}/' + encodeURIComponent(supplierCode) + '/biltus';
        if (ptStatus === 'mba') {
            url += '?is_mba=1';
        } else if (ptStatus === 'non_mba') {
            url += '?is_mba=0';
        }

        bpSelect.disabled = true;
        bpSelect.innerHTML = '<option value="" disabled selected class="text-gray-400">Memuat data BP...</option>';
        if (bpHint) bpHint.textContent = 'Memuat C_BPartner_ID...';

        try {
            const res = await fetch(url);
            const json = await res.json();
            const list = (json && json.data) ? json.data : [];

            bpSelect.disabled = false;
            bpSelect.innerHTML = '';

            if (list.length === 0) {
                let msg = 'Tidak ada C_BPartner_ID untuk supplier ini';
                if (ptStatus === 'mba') msg += ' (PT MBA)';
                else if (ptStatus === 'non_mba') msg += ' (Non-MBA)';
                bpSelect.innerHTML = `<option value="" disabled selected class="text-gray-400">${msg}</option>`;
                if (bpHint) bpHint.innerHTML = `<span class="text-amber-600 font-medium">${msg}. Silakan cek Master Biltu.</span>`;
                return;
            }

            const defaultOpt = document.createElement('option');
            defaultOpt.value = '';
            defaultOpt.disabled = true;
            defaultOpt.className = 'text-gray-400';
            defaultOpt.textContent = '-- Pilih Business Partner ID --';
            bpSelect.appendChild(defaultOpt);

            let preselected = false;
            const targetVal = savedBpValue || bpSelect.dataset.oldValue || bpSelect.value || '{{ old('bill_to_code', $loc->bill_to_code) }}';

            list.forEach(item => {
                const opt = document.createElement('option');
                opt.value = item.C_BPartner_ID;
                opt.textContent = item.label || `${item.C_BPartner_ID} - ${item.value} (${item.name})`;
                opt.className = 'text-gray-900';
                opt.dataset.value = item.value || '';
                opt.dataset.name = item.name || '';
                opt.dataset.isMba = item.is_mba ? '1' : '0';

                if (targetVal && (String(item.C_BPartner_ID) === String(targetVal) || String(item.value) === String(targetVal))) {
                    opt.selected = true;
                    preselected = true;
                }
                bpSelect.appendChild(opt);
            });

            if (!preselected && list.length === 1) {
                bpSelect.options[1].selected = true;
                preselected = true;
            }

            if (!preselected) {
                defaultOpt.selected = true;
            }

            updateBillToName();

            if (bpHint) {
                let info = `Ditemukan ${list.length} BPartner untuk supplier ini`;
                if (ptStatus === 'mba') info += ' (Filter: PT MBA)';
                else if (ptStatus === 'non_mba') info += ' (Filter: Non-MBA)';
                bpHint.textContent = info;
            }
        } catch (e) {
            console.error('Error loadBiltuOptions:', e);
            bpSelect.disabled = false;
            bpSelect.innerHTML = '<option value="" disabled selected class="text-red-500">Gagal memuat BPartner</option>';
            if (bpHint) bpHint.textContent = 'Gagal memuat data BP';
        }
    }

    const bpSelectEl = document.getElementById('choices-bp');
    if (bpSelectEl) {
        bpSelectEl.addEventListener('change', updateBillToName);
    }
    // Selected toko ids for edit
    window.selectedTokos = @json($loc->tokos->pluck('id'));

    document.getElementById('choices-supplier').addEventListener('change', function() {
        var selectedSupplierCode = this.value;
        var supplierNameInput = document.getElementById('supplier_name');

        // Cari nama supplier berdasarkan kode yang dipilih
        var selectedSupplier = supplierList.find(supplier => supplier.kode_supplier === selectedSupplierCode);

        // Jika ditemukan, isi input nama supplier dengan nama yang sesuai
        if (selectedSupplier) {
            supplierNameInput.value = selectedSupplier.nama_supplier;
        } else {
            supplierNameInput.value = '';
        }

        loadBiltuOptions();
    });

    function openModal() {
        document.getElementById('supplierModal').classList.remove('hidden');
    }
    
    function closeModal() {
        // 1. Sembunyikan modal
        document.getElementById('supplierModal').classList.add('hidden');
        
        // 2. Cari form-nya
        let formModal = document.getElementById('addSupplierForm');
        
        // 3. Hanya lakukan reset JIKA form-nya benar-benar ditemukan
        if (formModal) {
            formModal.reset(); 
        } else {
            // Alternatif jika form.reset() tetap gagal: kosongkan input manual
            document.getElementById('new_kode_supplier').value = '';
            document.getElementById('new_nama_supplier').value = '';
        }
    }

    function saveNewSupplier(){
        var kodeSupplier = document.getElementById('new_kode_supplier').value.trim();
        var namaSupplier = document.getElementById('new_nama_supplier').value.trim();
        var btn = document.getElementById('btnSaveSupplier');

        if(kodeSupplier === '' || namaSupplier === ''){
            alert('Kode Supplier dan Nama Supplier harus di-isi.');
            return;
        }

        else if(supplierList.some(supplier => supplier.kode_supplier === kodeSupplier)){
            alert('Kode Supplier sudah ada. Silakan gunakan kode lain.');
            return;
        }

        else if(supplierList.some(supplier => supplier.nama_supplier.toLowerCase() === namaSupplier.toLowerCase())){
            alert('Nama Supplier sudah ada. Silakan gunakan nama lain.');
            return;
        }

        btn.innerHTML = 'Menyimpan...';
        btn.disabled= true;

        fetch('{{ route("supplier_rafaksi.store") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({
                kode_supplier: kodeSupplier,
                nama_supplier: namaSupplier,
            })
        })
        .then(async response => {
            // Cek apakah HTTP statusnya sukses (200-299)
            if (!response.ok) {
                const err = await response.json();
                throw new Error(err.message || 'Kesalahan dari sisi server.');
            }
            
            // Cek apakah balasannya benar-benar JSON untuk mencegah crash
            const contentType = response.headers.get("content-type");
            if (contentType && contentType.indexOf("application/json") !== -1) {
                return response.json();
            } else {
                throw new Error('Server merespon, tetapi bukan dengan format JSON.');
            }
        })
        .then(data => {
            // A. Masukkan data baru ke dalam Array JavaScript
            supplierList.push({ kode_supplier: kodeSupplier, nama_supplier: namaSupplier });

            // B & C. Tambahkan ke Choices.js dan langsung pilih
            supplierSelect.setChoices([
                {
                    value: kodeSupplier,
                    label: kodeSupplier,
                    selected: true,
                },
            ], 'value', 'label', false);

            // D. Trigger update input nama supplier
            document.getElementById('supplier_name').value = namaSupplier;

            // Tutup modal & kembalikan tombol
            closeModal();
            btn.innerHTML = 'Simpan';
            btn.disabled = false;

            alert('Data supplier baru berhasil ditambahkan.');
        })
        .catch((error) => {
            console.error('Error:', error);
            // Alert sekarang akan menunjukkan secara spesifik apa yang salah
            alert('Gagal: ' + error.message);
            btn.innerHTML = 'Simpan';
            btn.disabled = false;
        });
    }

    function fetchTokos(regionId) {
        const container = document.getElementById('toko_container');
        const hiddenStore = document.getElementById('hidden_store_name');
        const selectRegion = document.getElementById('region_filter');
        
        // Set input hidden 'store' sesuai nama region (opsional, jika controllermu masih meminta validasi 'store')
        hiddenStore.value = regionId ? selectRegion.options[selectRegion.selectedIndex].text : '-';

        // Jika region di-reset
        if (!regionId) {
            container.innerHTML = '<div class="col-span-full text-center text-gray-400 text-sm py-4">Silakan pilih region terlebih dahulu.</div>';
            return;
        }

        // Tampilkan loading state
        container.innerHTML = '<div class="col-span-full text-center text-blue-500 text-sm py-4">Memuat data toko...</div>';

        // Build URL with optional PT filter
        let url = "{{ url('/get-tokos') }}/" + regionId;
        const ptChecked = document.getElementById('local_pt_filter') && document.getElementById('local_pt_filter').checked;
        if (ptChecked) {
            url += '?name_pt=' + encodeURIComponent('PT. MITRA BELANJA ANDA');
        }

        // Fetch data dari endpoint yang sudah kita buat
        fetch(url)
            .then(response => response.json())
            .then(data => {
                container.innerHTML = ''; // Bersihkan container

                if (data.length === 0) {
                    container.innerHTML = '<div class="col-span-full text-center text-red-500 text-sm py-4">Tidak ada toko di region ini.</div>';
                    return;
                }

                // Loop data dan buat elemen checkbox, pre-check jika sudah dipilih
                const selected = window.selectedTokos || [];
                data.forEach(toko => {
                    const div = document.createElement('div');
                    div.className = 'flex items-center';
                    const checked = selected.includes(toko.id) ? 'checked' : '';
                    div.innerHTML = `
                    <input type="checkbox" id="toko_${toko.id}" name="toko_id[]" value="${toko.id}" ${checked}
                        class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                    <label for="toko_${toko.id}" class="ml-2 block text-sm text-gray-900 cursor-pointer">
                        ${toko.nama_toko}
                    </label>
                    `;
                    container.appendChild(div);
                });

                loadBiltuOptions();
            })
            .catch(error => {
                console.error('Error fetching tokos:', error);
                container.innerHTML = '<div class="col-span-full text-center text-red-500 text-sm py-4">Gagal memuat data.</div>';
            });
    }

    document.getElementById('toko_container').addEventListener('change', function(e){
        if (e.target.matches('input[type=checkbox]')) {
            loadBiltuOptions();
        }
    });

    const localPtFilter = document.getElementById('local_pt_filter');
    if (localPtFilter) {
        localPtFilter.addEventListener('change', function() {
            const regVal = document.getElementById('region_filter').value;
            fetchTokos(regVal);
        });
    }
</script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const nominalDisplay = document.getElementById('nominal_display');
        const nominalHidden = document.getElementById('nominal');
        if (nominalDisplay && nominalHidden) {
            nominalDisplay.addEventListener('input', function () {
                let rawValue = this.value.replace(/\D/g, '');
                nominalHidden.value = rawValue ? rawValue : 0;
                this.value = rawValue ? new Intl.NumberFormat('id-ID').format(rawValue) : '';
            });
        }

        const initialRegion = @json(optional($loc->tokos->first())->region_id);
        if (initialRegion) {
            const regionSelect = document.getElementById('region_filter');
            if (regionSelect) {
                regionSelect.value = initialRegion;
            }
            fetchTokos(initialRegion);
        }

        loadBiltuOptions('{{ old('bill_to_code', $loc->bill_to_code) }}');

        const locForm = document.getElementById('locEditForm');
        if (locForm) {
            locForm.addEventListener('submit', function(e) {
                const bpSelect = document.getElementById('choices-bp');
                // if (!bpSelect || !bpSelect.value) {
                //     e.preventDefault();
                //     alert('Silakan pilih Business Partner ID (Biltu) terlebih dahulu!');
                //     return false;
                // }
            });
        }
    });
</script>
@endsection