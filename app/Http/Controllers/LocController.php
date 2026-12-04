<?php

namespace App\Http\Controllers;
use App\Exports\DetailLocReport;
use App\Models\Category;
use App\Models\ImportLocLog;
use App\Models\InvoiceGoodwill;
use App\Models\InvoiceLog;
use App\Models\Loc;
use App\Models\LocDocument;
use App\Models\PaymentGoodwill;
use App\Models\Region;
use App\Models\SupplierRafaksi;
use App\Models\Toko;
use App\Services\ActivityLogger;
use App\Services\ArStatusService;
use App\Services\CategorySpvService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class LocController extends Controller
{
    //
    // public function index()
    // {
    //     $locGroups = Loc::selectRaw('
    //             store,  
    //             MAX(YEAR(periode_akhir)) as year, -- Mengambil tahun terbaru dalam grup
    //             MAX(MONTH(periode_akhir)) as month, -- Mengambil bulan terbaru dalam grup
    //             YEAR(periode_bulan) as year_kerja, 
    //             MONTH(periode_bulan) as month_kerja, 
    //             COUNT(*) as total_data, 
    //             SUM(nominal) as total_nominal
    //         ')
    //         ->groupBy('store', 'year_kerja', 'month_kerja')
    //         ->orderBy('year_kerja', 'asc')
    //         ->orderBy('month_kerja', 'asc')
    //         ->customPaginate();

    //     return view('loc.index', compact('locGroups'));
    // }

    public function index(Request $request)
    {
        // 1. Ambil data supplier & category untuk dikirim ke komponen filter dropdown
        $suppliers = SupplierRafaksi::all();
        $categories = Category::all();

        // Daftar toko yang boleh dilihat user (dibatasi kalau bukan admin/superadmin)
        $tokoQuery = Toko::whereNotIn('status', ['nonaktif']);
        if (! auth()->user()->hasGlobalCompanyAccess()) {
            $allowedTokoIds = auth()->user()->accessibleTokoIds()->toArray();
            $tokos = empty($allowedTokoIds) ? collect() : $tokoQuery->whereIn('id', $allowedTokoIds)->get(['id', 'nama_toko']);
        } else {
            $tokos = $tokoQuery->get(['id', 'nama_toko']);
        }

        // 2. Siapkan Query Dasar
        $query = Loc::selectRaw('
                MAX(YEAR(periode_akhir)) as year,
                MAX(MONTH(periode_akhir)) as month,
                YEAR(periode_bulan) as year_kerja, 
                MONTH(periode_bulan) as month_kerja, 
                COUNT(*) as total_data, 
                SUM(nominal) as total_nominal
            ');

        // 3. Terapkan Filter Jika Ada
        if ($request->filled('supplier_code')) {
            $query->where('supplier_code', $request->supplier_code);
        }
        
        if ($request->filled('start_date')) {
            $query->where('periode_awal', '>=', $request->start_date);
        }
        
        if ($request->filled('end_date')) {
            $query->where('periode_akhir', '<=', $request->end_date);
        }

        // If user has limited toko access, restrict query
        if (! auth()->user()->hasGlobalCompanyAccess()) {
            $ids = auth()->user()->accessibleTokoIds()->toArray();
            if (empty($ids)) {
                $query->whereRaw('0 = 1');
            } else {
                $query->whereHas('tokos', function($q) use ($ids) {
                    $q->whereIn('tokos.id', $ids);
                });
            }
        }

        // 4. Eksekusi Query menggunakan fungsi SQL asli di dalam groupBy dan orderBy
        $locGroups = $query->groupByRaw('YEAR(periode_bulan), MONTH(periode_bulan)') 
                        ->orderByRaw('YEAR(periode_bulan) ASC, MONTH(periode_bulan) ASC')
                        ->customPaginate();

        // 5. Appends Request (SANGAT PENTING!)
        // Ini agar saat kamu pindah ke Halaman 2, filter tidak hilang/reset
        $locGroups->appends($request->all());

        return view('loc.index', compact('locGroups', 'suppliers', 'tokos', 'categories'));
    }

    // Quick-jump: cari No RAF langsung dari index, tanpa perlu buka show_month per bulan
    // dulu buat nyari manual. Begitu ketemu, langsung diarahkan ke show_month bulan yang
    // bersangkutan dengan filter no_raf yang sudah otomatis ke-apply.
    public function searchNoRaf(Request $request)
    {
        $request->validate(['no_raf' => 'required|string']);

        $query = Loc::where('no_raf', 'like', '%' . $request->no_raf . '%');

        if (! auth()->user()->hasGlobalCompanyAccess()) {
            $ids = auth()->user()->accessibleTokoIds()->toArray();
            if (empty($ids)) {
                $query->whereRaw('0 = 1');
            } else {
                $query->whereHas('tokos', function ($q) use ($ids) {
                    $q->whereIn('tokos.id', $ids);
                });
            }
        }

        $loc = $query->orderBy('periode_bulan', 'desc')->first();

        if (! $loc) {
            return redirect()->route('loc.index')->with('error', "No RAF \"{$request->no_raf}\" tidak ditemukan.");
        }

        $periode = Carbon::parse($loc->periode_bulan);

        return redirect()->route('loc.show_month', [
            'year'    => $periode->year,
            'month'   => $periode->month,
            'no_raf'  => $loc->no_raf,
        ]);
    }

    // public function showMonth($year, $month)
    // {
    //     $locs = Loc::with(['tokos'])
    //         ->whereYear('periode_bulan', $year)
    //         ->whereMonth('periode_bulan', $month)
    //         ->orderBy('periode_akhir', 'desc') // Urutkan dari tanggal terbaru di bulan tersebut
    //         ->customPaginate(); 

    //     $periodeTitle = Carbon::createFromDate($year, $month, 1)->translatedFormat('F Y');

    //     return view('loc.show_month', compact('locs', 'periodeTitle', 'year', 'month'));
    // }

    public function showMonth(Request $request, $year, $month)
    {
        // 1. Ambil data supplier & category untuk dikirim ke komponen filter dropdown
        $suppliers = SupplierRafaksi::all();
        $categories = Category::all();

        // Daftar toko yang boleh dilihat user (dibatasi kalau bukan admin/superadmin)
        $tokoQuery = Toko::whereNotIn('status', ['nonaktif']);
        if (! auth()->user()->hasGlobalCompanyAccess()) {
            $allowedTokoIds = auth()->user()->accessibleTokoIds()->toArray();
            
            if (empty($allowedTokoIds)) {
                $tokos = collect();
                $pts = collect(); // Menjamin variabel $pts tetap ada meskipun kosong
            } else {
                $tokos = $tokoQuery->whereIn('id', $allowedTokoIds)->get(['id', 'nama_toko', 'nama_pt']);
                
                // Mengambil list PT unik langsung lewat database SQL
                $pts = Toko::whereNotIn('status', ['nonaktif'])
                        ->whereIn('id', $allowedTokoIds)
                        ->distinct()
                        ->pluck('nama_pt');
            }
        } else {
            $tokos = $tokoQuery->get(['id', 'nama_toko', 'nama_pt']);
            
            // Mengambil list PT unik untuk akses global
            $pts = Toko::whereNotIn('status', ['nonaktif'])
                    ->distinct()
                    ->pluck('nama_pt');
        }

        // 2. Siapkan Query Builder Dasar (JANGAN panggil customPaginate di sini)
        // Pakai range tanggal (bukan whereYear/whereMonth) supaya index periode_bulan kepakai
        $periodeStart = Carbon::createFromDate($year, $month, 1)->startOfDay();
        $periodeEnd = (clone $periodeStart)->addMonth();

        $query = Loc::with(['tokos', 'documents', 'categories', 'invoiceGoodwills.payments'])
            ->where('periode_bulan', '>=', $periodeStart)
            ->where('periode_bulan', '<', $periodeEnd)
            ->orderBy('periode_akhir', 'desc');

        $periodeTitle = $periodeStart->translatedFormat('F Y');

        // 3. Terapkan Filter Jika Ada
        if ($request->filled('supplier_code')) {
            $query->where('supplier_code', $request->supplier_code);
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('toko_id') || $request->filled('filter_pt')) {
            $query->applyStoreAndPtFilter($request->toko_id, $request->filter_pt);
        }

        $query->when($request->filled('invoice_status'), function ($q) use ($request) {
            if ($request->invoice_status == '1') {
                return $q->where('invoice_status', true);
            }

            return $q->where(function ($qq) {
                $qq->whereNull('invoice_status')->orWhere('invoice_status', false);
            });
        });

        if ($request->filled('status_email')) {
            $query->where('status_email', $request->status_email);
        }

        if ($request->filled('start_date')) {
            $query->where('periode_awal', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->where('periode_akhir', '<=', $request->end_date);
        }

        if ($request->filled('no_raf')) {
            $query->where('no_raf', $request->no_raf);
        }

        if ($request->filled('no_invoice')) {
            $query->whereHas('invoiceGoodwills', function ($q) use ($request) {
                $q->where('inv_no', 'like', '%' . $request->no_invoice . '%');
            });
        }

        // If user has limited toko access, restrict query
        if (! auth()->user()->hasGlobalCompanyAccess()) {
            $ids = auth()->user()->accessibleTokoIds()->toArray();
            if (empty($ids)) {
                $query->whereRaw('0 = 1');
            } else {
                $query->whereHas('tokos', function($q) use ($ids) {
                    $q->whereIn('tokos.id', $ids);
                });
            }
        }

        // 4. Eksekusi Query dengan memanggil Pagination di bagian akhir
        $locs = $query->customPaginate();

        // 5. Appends Request (SANGAT PENTING!)
        // Ini agar saat kamu pindah ke Halaman 2, filter tidak hilang/reset
        $locs->appends($request->all());

        return view('loc.show_month', compact('locs', 'periodeTitle', 'year', 'month', 'suppliers', 'tokos', 'categories', 'pts'));
    }

    public function create(){
        $supplierRafaksi = SupplierRafaksi::all();
        $regions = Region::whereNotIn('status',['nonaktif'])->get();
        $categories = Category::all();
        return view('loc.create', compact('supplierRafaksi', 'regions', 'categories'));
    }

    public function store(Request $request){
        $request->validate([
            'supplier_code' => 'string|required',
            'supplier_name' => 'string|required',
            'bill_to_code' => 'nullable|string',
            'bill_to_name' => 'nullable|string',
            'bp' => 'nullable|string',
            'periode_awal' => 'date|required',
            'periode_akhir' => 'date|required|after_or_equal:periode_awal',
            'no_raf' => 'string|required',
            'status_email' => 'aktif',
            'periode_bulan' => 'string|required',
            'store' => 'string|required',
            'nominal' => 'numeric|min:0|required',
            'remarks' => 'string|nullable',
            // 'toko_id' => 'array|required',
            'toko_id' => 'exists:tokos,id',
            'category_id' => 'exists:categories,id',
            'document_file.*' => 'nullable|file|mimes:pdf|max:10240',
        ], [
            'periode_akhir.after_or_equal' => 'Periode Akhir tidak boleh lebih awal dari Periode Awal.',
            'periode_awal.required' => 'Periode Awal wajib diisi.',
            'periode_akhir.required' => 'Periode Akhir wajib diisi.',
            'periode_bulan.required' => 'Periode Rekap wajib diisi.',
            'supplier_code.required' => 'Kode Supplier wajib dipilih.',
            'supplier_name.required' => 'Nama Supplier wajib diisi.',
            'store.required' => 'Toko wajib dipilih.',
            'category_id.required' => 'Category wajib dipilih.',
            'no_raf.required' => 'No. Dokumen wajib diisi.',
            'nominal.required' => 'Nominal wajib diisi.',
        ]);

        $data = $request->except(['toko_id', 'document_file']);
        if ($request->filled('bp') && empty($data['bill_to_code'])) {
            $data['bill_to_code'] = $request->input('bp');
        }
        $loc = Loc::create($data);
        $this->storeDocuments($loc, $request);
        $tokoIds = is_array($request->input('toko_id')) ? $request->input('toko_id') : [$request->input('toko_id')];
        if (! auth()->user()->hasGlobalCompanyAccess()) {
            $allowed = auth()->user()->accessibleTokoIds()->toArray();
            $tokoIds = array_values(array_intersect($tokoIds, $allowed));
        }
        $loc->tokos()->sync($tokoIds);

        ActivityLogger::logCreate(
            $loc,
            $loc->id,
            $request->only(['supplier_code', 'supplier_name', 'periode_awal', 'periode_akhir', 'no_raf', 'nominal', 'toko_id']),
            "Created Loc #{$loc->id}: {$loc->supplier_name} with Nominal {$loc->nominal}"
        );

        return redirect()->route('loc.index')->with('success', 'Data Loc berhasil disimpan.');
    }

    public function edit(Request $request, Loc $loc){
        if ($loc->invoice_status == 1 && !auth()->user()->hasAnyRole(['superadmin', 'admin'])) {
            return redirect()->route('loc.show_month', [
                'year'  => Carbon::parse($loc->periode_bulan)->year,
                'month' => Carbon::parse($loc->periode_bulan)->month,
            ])->with('error', 'Data LOC tidak dapat diedit karena sudah berstatus Invoice (Done).');
        }

        $year = Carbon::parse($loc->periode_bulan)->year;
        $month = Carbon::parse($loc->periode_bulan)->month;
        $supplierRafaksi = SupplierRafaksi::all();
        $regions = Region::whereNotIn('status',['nonaktif'])->get();
        $categories = Category::all();
        $tokos = Toko::all();
        $loc->load('documents');

        return view('loc.edit', compact('loc', 'supplierRafaksi', 'regions', 'categories', 'tokos', 'year', 'month'));
    }

    public function update(Request $request, Loc $loc){
        if ($loc->invoice_status == 1 && !auth()->user()->hasAnyRole(['superadmin', 'admin'])) {
            return redirect()->route('loc.show_month', [
                'year'  => Carbon::parse($loc->periode_bulan)->year,
                'month' => Carbon::parse($loc->periode_bulan)->month,
            ])->with('error', 'Data LOC tidak dapat diedit karena sudah berstatus Invoice (Done).');
        }
        $request->validate([
            'supplier_code' => 'string|required',
            'supplier_name' => 'string|required',
            'bill_to_code' => 'nullable|string',
            'bill_to_name' => 'nullable|string',
            'bp' => 'nullable|string',
            'periode_awal' => 'date|required',
            'periode_akhir' => 'date|required|after_or_equal:periode_awal',
            'no_raf' => 'string|required',
            'status_email' => 'in:aktif,tidak_aktif|required',
            'periode_bulan' => 'string|required',
            'store' => 'string|required',
            'nominal' => 'numeric|min:0|required',
            'remarks' => 'string|nullable',
            // 'toko_id' => 'array|required',
            'toko_id' => 'exists:tokos,id',
            'category_id' => 'exists:categories,id',
            'document_file.*' => 'nullable|file|mimes:pdf|max:10240',
            'bisa_diperpanjang' => 'required|boolean'
        ]);

        $year = Carbon::parse($loc->periode_bulan)->year;
        $month = Carbon::parse($loc->periode_bulan)->month;

        $data = $request->except(['toko_id', 'document_file']);
        if ($request->filled('bp') && empty($data['bill_to_code'])) {
            $data['bill_to_code'] = $request->input('bp');
        }
        $loc->update($data);
        $this->storeDocuments($loc, $request);
        $tokoIds = is_array($request->input('toko_id')) ? $request->input('toko_id') : [$request->input('toko_id')];
        if (! auth()->user()->hasGlobalCompanyAccess()) {
            $allowed = auth()->user()->accessibleTokoIds()->toArray();
            $tokoIds = array_values(array_intersect($tokoIds, $allowed));
        }
        $loc->tokos()->sync($tokoIds);
        
        ActivityLogger::logUpdate(
            $loc,
            $loc->id,
            $request->only(['supplier_code', 'supplier_name', 'periode_awal', 'periode_akhir', 'no_raf', 'nominal', 'toko_id']),
            "Updated Loc #{$loc->id}: {$loc->supplier_name} with Nominal {$loc->nominal}"
        );

        return redirect()->route('loc.show_month',['year' => $year, 'month' => $month, 'page' => $request->input('page')])->with('success', 'Data Loc berhasil diperbarui.');
    }

    public function destroy(Loc $loc){
        $loc->delete();

        ActivityLogger::logDelete(
            $loc,
            $loc->id,
            ['supplier_name' => $loc->supplier_name, 'nominal' => $loc->nominal],
            "Deleted Master Loc #{$loc->id}: {$loc->supplier_name} with Nominal {$loc->nominal}"
        );

        return redirect()->route('loc.index')->with('success', 'Data Loc berhasil dihapus.');
    }

    public function show(Loc $loc){
        return view('loc.show', compact('loc'));
    }

    public function exportCsv(Request $request)
    {
        $fileName = 'export_loc.csv';
        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$fileName",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $columns = [];
        $data = [];

        // MODE 1: Jika request memiliki parameter tahun & bulan (Export Detail dari show_month)
        if ($request->has('year') && $request->has('month')) {
            $year = $request->year;
            $month = $request->month;
            $fileName = "detail_loc_{$year}_{$month}.csv";
            
            $columns = ['No', 'No. RAF', 'Kode Supplier', 'Nama Supplier', 'Region', 'Store', 'Periode Awal', 'Periode Akhir', 'Nominal'];
            
            $periodeStart = Carbon::createFromDate($year, $month, 1)->startOfDay();
            $periodeEnd = (clone $periodeStart)->addMonth();

            $query = Loc::with(['tokos'])
                ->where('periode_bulan', '>=', $periodeStart)
                ->where('periode_bulan', '<', $periodeEnd)
                ->orderBy('periode_awal', 'asc')
                ->orderBy('periode_akhir', 'asc');

            if ($request->filled('category_id')) {
                $query->where('category_id', $request->category_id);
            }

            if ($request->filled('toko_id') || $request->filled('filter_pt')) {
                $query->applyStoreAndPtFilter($request->toko_id, $request->filter_pt);
            }

            if (! auth()->user()->hasGlobalCompanyAccess()) {
                $ids = auth()->user()->accessibleTokoIds()->toArray();
                if (empty($ids)) {
                    $query->whereRaw('0 = 1');
                } else {
                    $query->whereHas('tokos', function($q) use ($ids) {
                        $q->whereIn('tokos.id', $ids);
                    });
                }
            }

            $locs = $query->get();

            foreach ($locs as $index => $row) {
                $data[] = [
                    $index + 1,
                    $row->no_raf,
                    $row->supplier_code,
                    $row->supplier_name,
                    $row->store,
                    $row->daftar_toko_formatted,
                    $row->periode_awal,
                    $row->periode_akhir,
                    $row->nominal
                ];
            }
        } 
        // MODE 2: Jika tidak ada parameter (Export Summary dari Index)
        else {
            $year = $this->year ?? date('Y');
            $isDetail = false;
            $allStores = Toko::all();
            $allCategories = Category::all();

            // 1. Bangun Subquery Bulan Statis
            $bulanSubquery = "(SELECT 1 AS id_bulan, 'JANUARI' AS nama_bulan 
                                UNION ALL SELECT 2, 'FEBRUARI' UNION ALL SELECT 3, 'MARET' 
                                UNION ALL SELECT 4, 'APRIL' UNION ALL SELECT 5, 'MEI' 
                                UNION ALL SELECT 6, 'JUNI' UNION ALL SELECT 7, 'JULI' 
                                UNION ALL SELECT 8, 'AGUSTUS' UNION ALL SELECT 9, 'SEPTEMBER' 
                                UNION ALL SELECT 10, 'OKTOBER' UNION ALL SELECT 11, 'NOVEMBER' 
                                UNION ALL SELECT 12, 'DESEMBER') AS m_bulan";

            $finalData = collect();

            // 2. Loop per Kategori
            foreach ($allCategories as $category) {
            // 1. Bangun SELECT Fields
            $selectFields = [
                "'{$category->nama_kategori}' AS Kategori",
                "m_bulan.id_bulan AS urutan_bulan",
                "m_tahun.tahun AS Tahun",
                "m_bulan.nama_bulan AS Periode"
            ];

            foreach ($allStores as $store) {
                $aliasToko = str_replace('GL ', '', $store->nama_toko);
                // Tambahkan filter category_id langsung di dalam CASE
                $selectFields[] = "SUM(CASE WHEN tk.nama_toko = '{$store->nama_toko}' AND l.category_id = {$category->id} THEN l.nominal ELSE 0 END) AS `{$aliasToko}`";
            }
            // Filter total juga harus spesifik kategori
            $selectFields[] = "SUM(CASE WHEN l.category_id = {$category->id} THEN IFNULL(l.nominal, 0) ELSE 0 END) AS TOTAL";

            // 2. Query Utama
            $categoryData = DB::table(DB::raw($bulanSubquery))
                ->crossJoin(DB::raw("(SELECT DISTINCT YEAR(periode_bulan) AS tahun FROM locs WHERE periode_bulan IS NOT NULL) AS m_tahun"))
                // JOIN transaksi (l) dengan kondisi filter kategori sudah dilakukan di sini
                ->leftJoin('locs as l', function($join) use ($category) {
                    $join->on(DB::raw('MONTH(l.periode_bulan)'), '=', 'm_bulan.id_bulan')
                        ->on(DB::raw('YEAR(l.periode_bulan)'), '=', 'm_tahun.tahun')
                        ->where('l.category_id', '=', $category->id); // <--- FILTER KATEGORI HARUS DI SINI
                })
                ->leftJoin('locs_toko as lt', 'l.id', '=', 'lt.loc_id')
                ->leftJoin('tokos as tk', 'lt.toko_id', '=', 'tk.id')
                ->selectRaw(implode(', ', $selectFields))
                ->where('m_tahun.tahun', $year) 
                ->groupBy('m_tahun.tahun', 'm_bulan.id_bulan', 'm_bulan.nama_bulan')
                ->orderBy('m_bulan.id_bulan', 'ASC')
                ->get();

            $finalData = $finalData->concat($categoryData);

                // Baris Pembatas (Sekat 99)
                $pembatasArray = [
                    'Kategori'     => '',
                    'urutan_bulan' => 99,
                    'Tahun'        => null,
                    'Periode'      => "--- AKHIR REKAP {$category->nama_kategori} --- \n",
                    'TOTAL'        => ''
                ];
                
                foreach ($allStores as $store) {
                    $aliasToko = str_replace('GL ', '', $store->nama_toko);
                    $pembatasArray[$aliasToko] = '';
                }
                $finalData->push((object) $pembatasArray);
            }

            // 3. Menghitung GRAND TOTAL
            $grandTotalArray = [
                'Kategori'     => 'GRAND TOTAL',
                'urutan_bulan' => 100,
                'Tahun'        => null,
                'Periode'      => 'TOTAL KESELURUHAN'
            ];

            foreach ($allStores as $store) {
                $aliasToko = str_replace('GL ', '', $store->nama_toko);
                // Menjumlahkan kolom toko dari data yang bukan baris sekat (urutan_bulan < 99)
                $grandTotalArray[$aliasToko] = $finalData->where('urutan_bulan', '<', 99)->sum($aliasToko);
            }
            $grandTotalArray['TOTAL'] = $finalData->where('urutan_bulan', '<', 99)->sum('TOTAL');

            $finalData->push((object) $grandTotalArray);

            $stores = $allStores;
            $data = $finalData;
        }

        // Proses Generate File CSV
        $headers["Content-Disposition"] = "attachment; filename=$fileName";
        
        $callback = function() use($columns, $data) {
            $file = fopen('php://output', 'w');
            
            // Opsional: Tambahkan separator untuk mengenali format Excel Indonesia (titik koma)
            // fputs($file, $bom =(chr(0xEF) . chr(0xBB) . chr(0xBF))); 
            
            fputcsv($file, $columns);

            foreach ($data as $item) {
                fputcsv($file, $item);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportExcel(Request $request)
    {
        // Tangkap parameter dari URL (bisa ada isinya, bisa juga kosong)
        $year = $request->year;
        $month = $request->month;
        $categoryId = $request->category_id;
        $tokoId = $request->toko_id;

        // Toko yang boleh dipakai untuk export dibatasi sesuai akses user
        $tokoQuery = Toko::whereNotIn('status', ['nonaktif']);
        if (! auth()->user()->hasGlobalCompanyAccess()) {
            $allowedTokoIds = auth()->user()->accessibleTokoIds()->toArray();
            $stores = empty($allowedTokoIds) ? collect() : $tokoQuery->whereIn('id', $allowedTokoIds)->get();
        } else {
            $stores = $tokoQuery->get();
        }

        // Tentukan nama file secara dinamis berdasarkan parameter
        if ($year && $month) {
            $fileName = 'Detail_Loc_Report_'. $year . '_' . $month . '.xlsx';
        } elseif ($year) {
            $fileName = 'Rekap_Loc_Report_'. $year . '.xlsx';
        } else {
            $fileName = 'Rekap_Loc_Report_All.xlsx';
        }

        // PENTING: Masukkan $year dan $month ke dalam kurung kelas export-nya
        return Excel::download(new DetailLocReport($year, $month, $stores, $categoryId, $tokoId), $fileName);
    }

    public function printPdf(Request $request){
        $stores = Toko::all();
        $year = $request->year;
        $month = $request->month;

        if($year && $month){
            $periodeStart = Carbon::createFromDate($year, $month, 1)->startOfDay();
            $periodeEnd = (clone $periodeStart)->addMonth();

            $query = Loc::with(['tokos','categories'])
                    ->where('periode_bulan', '>=', $periodeStart)
                    ->where('periode_bulan', '<', $periodeEnd)
                    ->orderBy('category_id')
                    ->orderBy('periode_awal', 'asc')
                    ->orderBy('periode_akhir', 'asc');

            if ($request->filled('category_id')) {
                $query->where('category_id', $request->category_id);
            }

            if ($request->filled('toko_id') || $request->filled('filter_pt')) {
                $query->applyStoreAndPtFilter($request->toko_id, $request->filter_pt);
            }

            if (! auth()->user()->hasGlobalCompanyAccess()) {
                $ids = auth()->user()->accessibleTokoIds()->toArray();
                if (empty($ids)) {
                    $query->whereRaw('0 = 1');
                } else {
                    $query->whereHas('tokos', function($q) use ($ids) {
                        $q->whereIn('tokos.id', $ids);
                    });
                }
            }

            $data = $query->get();
                    $isDetail = true;
                    $stores = null;
        }
        else {
            $year = $this->year ?? date('Y');
            $isDetail = false;
            $allStores = Toko::all();
            $allCategories = Category::all();

            // 1. Bangun Subquery Bulan Statis
            $bulanSubquery = "(SELECT 1 AS id_bulan, 'JANUARI' AS nama_bulan 
                                UNION ALL SELECT 2, 'FEBRUARI' UNION ALL SELECT 3, 'MARET' 
                                UNION ALL SELECT 4, 'APRIL' UNION ALL SELECT 5, 'MEI' 
                                UNION ALL SELECT 6, 'JUNI' UNION ALL SELECT 7, 'JULI' 
                                UNION ALL SELECT 8, 'AGUSTUS' UNION ALL SELECT 9, 'SEPTEMBER' 
                                UNION ALL SELECT 10, 'OKTOBER' UNION ALL SELECT 11, 'NOVEMBER' 
                                UNION ALL SELECT 12, 'DESEMBER') AS m_bulan";

            $finalData = collect();

            // 2. Loop per Kategori
            foreach ($allCategories as $category) {
                $selectFields = [
                    "'{$category->nama_kategori}' AS Kategori",
                    "m_bulan.id_bulan AS urutan_bulan",
                    "m_tahun.tahun AS Tahun",
                    "m_bulan.nama_bulan AS Periode"
                ];

                foreach ($allStores as $store) {
                    $aliasToko = str_replace('GL ', '', $store->nama_toko);
                    $selectFields[] = "SUM(CASE WHEN tk.nama_toko = '{$store->nama_toko}' THEN l.nominal ELSE 0 END) AS `{$aliasToko}`";
                }
                $selectFields[] = "SUM(IFNULL(l.nominal, 0)) AS TOTAL";

                $categoryData = DB::table(DB::raw($bulanSubquery))
                    ->crossJoin(DB::raw("(SELECT DISTINCT YEAR(periode_bulan) AS tahun FROM locs WHERE periode_bulan IS NOT NULL) AS m_tahun"))
                    ->leftJoin('locs as l', function($join) {
                        $join->on(DB::raw('MONTH(l.periode_bulan)'), '=', 'm_bulan.id_bulan')
                            ->on(DB::raw('YEAR(l.periode_bulan)'), '=', 'm_tahun.tahun');
                    })
                    ->leftJoin('locs_toko as lt', 'l.id', '=', 'lt.loc_id')
                    ->leftJoin('tokos as tk', 'lt.toko_id', '=', 'tk.id')
                    ->leftJoin('categories as ct', function($join) use ($category) {
                        $join->on('l.category_id', '=', 'ct.id')
                            ->where('ct.nama_kategori', '=', $category->nama_kategori);
                    })
                    ->selectRaw(implode(', ', $selectFields))
                    ->where('m_tahun.tahun', $year) 
                    ->groupBy('m_tahun.tahun', 'm_bulan.id_bulan', 'm_bulan.nama_bulan')
                    ->orderBy('m_bulan.id_bulan', 'ASC')
                    ->get();

                $finalData = $finalData->concat($categoryData);

                // Baris Pembatas (Sekat 99)
                $pembatasArray = [
                    'Kategori'     => $category->nama_kategori,
                    'urutan_bulan' => 99,
                    'Tahun'        => null,
                    'Periode'      => "--- AKHIR REKAP {$category->nama_kategori} ---",
                    'TOTAL'        => 0
                ];
                
                foreach ($allStores as $store) {
                    $aliasToko = str_replace('GL ', '', $store->nama_toko);
                    $pembatasArray[$aliasToko] = 0;
                }
                $finalData->push((object) $pembatasArray);
            }

            // 3. Menghitung GRAND TOTAL
            $grandTotalArray = [
                'Kategori'     => 'GRAND TOTAL',
                'urutan_bulan' => 100,
                'Tahun'        => null,
                'Periode'      => 'TOTAL KESELURUHAN'
            ];

            foreach ($allStores as $store) {
                $aliasToko = str_replace('GL ', '', $store->nama_toko);
                // Menjumlahkan kolom toko dari data yang bukan baris sekat (urutan_bulan < 99)
                $grandTotalArray[$aliasToko] = $finalData->where('urutan_bulan', '<', 99)->sum($aliasToko);
            }
            $grandTotalArray['TOTAL'] = $finalData->where('urutan_bulan', '<', 99)->sum('TOTAL');

            $finalData->push((object) $grandTotalArray);

            $stores = $allStores;
            $data = $finalData;
        }

        // Load view
        $pdf = Pdf::loadView('loc.exports_excel', compact('data', 'isDetail', 'year', 'month', 'stores'));

        if($year && $month){
            return $pdf->setPaper('A4', 'landscape')->stream('loc-report' . $year . '-' . $month .'.pdf');
        } else{
            return $pdf->setPaper('A4', 'landscape')->stream('loc-report-all.pdf');
        }
    }

    public function renew(Request $request, Loc $loc)
    {
        // 1. Validasi dinamis dengan membandingkan langsung ke data awal di database
        $request->validate([
            'periode_akhir' => 'required|date',
            'periode_bulan' => 'required|date'
        ]);

        // 2. Lakukan update data terlebih dahulu ke database
        $loc->update($request->all());

        // 3. AMBIL DATA SETELAH UPDATE (Agar mendapatkan tahun & bulan yang baru diinput)
        // Gunakan ->format('m') agar bulan tetap bernilai 2 digit (01-12) sesuai rute Laravel umum
        $year = Carbon::parse($loc->periode_bulan)->format('Y');
        $month = Carbon::parse($loc->periode_bulan)->format('m');

        ActivityLogger::logUpdate(
            $loc,
            $loc->id,
            [
                'periode_akhir' => $loc->periode_akhir,
                'periode_bulan' => $loc->periode_bulan,
            ],
            "Perpanjang promo Loc #{$loc->id}: {$loc->supplier_name} hingga {$loc->periode_akhir}"
        );

        // 4. Redirect aman ke halaman indeks bulan baru
        return redirect()
            ->route('loc.show_month', ['year' => $year, 'month' => $month])
            ->with('success', 'Loc dengan NO: ' . $loc->no_raf . ' berhasil diupdate.');
    }

    public function renewIndex(Request $request)
    {
        $loc = Loc::findOrFail($request->id);

        return view('loc.renew_index', compact('loc'));
    }


    public function approve(Request $request, Loc $loc)
    {
        $user = auth()->user();
        $loc->approved_by = $user->id;
        $loc->approved_at = now();

        // Try to stamp signature PDF onto the last page of the document if possible
        try {
            if ($loc->document_path && $user->signature_path && class_exists('\Setasign\Fpdi\Fpdi')) {
                $origPath = Storage::disk('public')->path($loc->document_path);
                $sigPath = Storage::disk('public')->path($user->signature_path);

                if (file_exists($origPath) && file_exists($sigPath)) {
                    $outputRel = 'loc_documents/stamped_' . $loc->id . '.pdf';
                    $outputPath = Storage::disk('public')->path($outputRel);

                    $pdf = new \Setasign\Fpdi\Fpdi();
                    $pageCount = $pdf->setSourceFile($origPath);

                    for ($i = 1; $i <= $pageCount; $i++) {
                        $tplId = $pdf->importPage($i);
                        $size = $pdf->getTemplateSize($tplId);
                        $orientation = ($size['width'] > $size['height']) ? 'L' : 'P';
                        $pdf->AddPage($orientation, [$size['width'], $size['height']]);
                        $pdf->useTemplate($tplId);

                        // On the last page, overlay the signature (first page of signature pdf)
                        if ($i === $pageCount) {
                            $sigCount = $pdf->setSourceFile($sigPath);
                            if ($sigCount >= 1) {
                                $sigTpl = $pdf->importPage(1);
                                $sigSize = $pdf->getTemplateSize($sigTpl);
                                // place signature at bottom-right with margin
                                $margin = 20;
                                $sigWidth = $sigSize['width'] * 0.6;
                                $sigHeight = $sigSize['height'] * 0.6;
                                $x = $size['width'] - $sigWidth - $margin;
                                $y = $size['height'] - $sigHeight - $margin;
                                $pdf->useTemplate($sigTpl, $x, $y, $sigWidth, $sigHeight);
                            }
                        }
                    }

                    // Output stamped PDF
                    $pdf->Output('F', $outputPath);

                    // update document_path to stamped version
                    $loc->document_path = $outputRel;
                    $loc->document_original_name = pathinfo($loc->document_original_name ?? $loc->document_path, PATHINFO_FILENAME) . '-stamped.pdf';
                }
            }
        } catch (\Throwable $e) {
            // If stamping fails, continue but log exception to activity log
            ActivityLogger::logUpdate($loc, $loc->id, ['stamp_error' => $e->getMessage()], "Stamp signature failed for Loc #{$loc->id}");
        }

        $loc->save();

        ActivityLogger::logUpdate(
            $loc,
            $loc->id,
            ['approved_by' => $loc->approved_by],
            "Approved Loc #{$loc->id} by user: {$loc->approved_by}"
        );

        return redirect()->back()->with('success', 'Loc berhasil di-approve.');
    }

    public function downloadDocument(Loc $loc)
    {
        if (! $loc->document_path || ! Storage::disk('public')->exists($loc->document_path)) {
            abort(404, 'Document not found.');
        }

        return Storage::disk('public')->download($loc->document_path, $loc->document_original_name ?? basename($loc->document_path));
    }

    /**
     * Simpan file dokumen tambahan (nambah, bukan mengganti/menghapus dokumen
     * yang sudah ada -- hapus dokumen dilakukan lewat tombol hapus per-file
     * di halaman edit, bukan otomatis pas submit form). Terpisah dari field
     * "document" lama yang dipakai fitur approve/stamp tanda tangan.
     */
    private function storeDocuments(Loc $loc, Request $request): void
    {
        if (! $request->hasFile('document_file')) {
            return;
        }

        $dir = 'loc_documents/' . $loc->id;

        foreach ($request->file('document_file') as $file) {
            if (! $file->isValid()) {
                continue;
            }

            $originalName = $file->getClientOriginalName();
            $storedName = $originalName;
            if (Storage::exists($dir . '/' . $storedName)) {
                $storedName = pathinfo($originalName, PATHINFO_FILENAME) . '_' . Str::random(6) . '.' . $file->getClientOriginalExtension();
            }
            $path = $file->storeAs($dir, $storedName);

            $loc->documents()->create([
                'filename' => $originalName,
                'filepath' => $path,
            ]);
        }
    }

    public function downloadDocumentFile(LocDocument $document)
    {
        if (! Storage::exists($document->filepath)) {
            abort(404, 'Dokumen tidak ditemukan.');
        }

        return Storage::download($document->filepath, $document->filename);
    }

    public function deleteDocumentFile(LocDocument $document)
    {
        Storage::delete($document->filepath);
        $document->delete();

        return redirect()->back()->with('success', 'Dokumen berhasil dihapus.');
    }

    public function deleteDocument(LocDocument $document)
    {
        return $this->deleteDocumentFile($document);
    }

    public function statusAktif(Loc $loc)
    {
        if (! CategorySpvService::userCanToggleReadiness(auth()->user(), Category::find($loc->category_id))) {
            return redirect()->back()->with('error', 'Anda tidak memiliki hak akses untuk mengubah status kesiapan dokumen ke AR.');
        }

        ArStatusService::markNotReady($loc, 'loc');

        return redirect()->back()->with('success', 'Status dokumen berhasil diubah menjadi Belum Siap ke AR.');
    }

    public function statusTidakAktif(Loc $loc)
    {
        if (! CategorySpvService::userCanToggleReadiness(auth()->user(), Category::find($loc->category_id))) {
            return redirect()->back()->with('error', 'Anda tidak memiliki hak akses untuk mengubah status kesiapan dokumen ke AR.');
        }

        ArStatusService::markReady($loc, 'loc');

        return redirect()->back()->with('success', 'Status dokumen berhasil ditandai Sudah Siap ke AR.');
    }

    public function updateStatusInvoice(Loc $loc)
    {
        $user = auth()->user();
        $userName = $user ? $user->name : 'System';
        $userId = $user ? $user->id : null;
        $now = now();
        $isDone = (bool) $loc->invoice_status;

        if ($isDone) {
            // Transisi: Selesai -> Batal
            $loc->update([
                'invoice_status'       => 0,
                'invoice_cancel_count' => DB::raw('COALESCE(invoice_cancel_count, 0) + 1'),
                'invoice_cancel_at'    => $now,
                'invoice_cancel_by'    => $userName,
            ]);

            InvoiceLog::create([
                'document_type' => 'loc',
                'document_id'   => $loc->id,
                'no_raf'        => $loc->no_raf,
                'status'        => 'cancel',
                'user_id'       => $userId,
                'user_name'     => $userName,
                'action_at'     => $now,
            ]);

            ActivityLogger::logUpdate(
                $loc,
                $loc->id,
                ['invoice_status' => false, 'by' => $userName],
                "Invoice LOC #{$loc->id} dibatalkan (cancel) oleh {$userName}"
            );
        } else {
            // Transisi: Batal/Pending -> Selesai
            $loc->update([
                'invoice_status'     => 1,
                'invoice_done_count' => DB::raw('COALESCE(invoice_done_count, 0) + 1'),
                'invoice_done_at'    => $now,
                'invoice_done_by'    => $userName,
            ]);

            InvoiceLog::create([
                'document_type' => 'loc',
                'document_id'   => $loc->id,
                'no_raf'        => $loc->no_raf,
                'status'        => 'done',
                'user_id'       => $userId,
                'user_name'     => $userName,
                'action_at'     => $now,
            ]);

            ActivityLogger::logUpdate(
                $loc,
                $loc->id,
                ['invoice_status' => true, 'by' => $userName],
                "Invoice LOC #{$loc->id} ditandai selesai (done) oleh {$userName}"
            );
        }

        return redirect()->back()->with('success', 'Status invoice berhasil diperbarui');
    }

    public function importLogs(Request $request)
    {
        if (! auth()->user() || ! auth()->user()->hasRole('superadmin')) {
            abort(403, 'Akses ditolak. Riwayat log penarikan LOC hanya dapat diakses oleh Superadmin.');
        }

        $logs = ImportLocLog::orderBy('started_at', 'desc')->paginate(20);
        return view('loc.import_logs', compact('logs'));
    }

    /**
     * Mengambil detail invoice dan daftar alokasi payment Goodwill untuk ditampilkan di modal.
     */
    public function getGoodwillPayments(Request $request)
    {
        $invNo = $request->query('inv_no');
        $soNo  = $request->query('so_no');

        if (!$invNo && !$soNo) {
            return response()->json([
                'success' => false,
                'message' => 'Parameter inv_no atau so_no harus disertakan.',
            ], 400);
        }

        $invoiceQuery = InvoiceGoodwill::with('payments');
        if ($invNo) {
            $invoiceQuery->where('inv_no', $invNo);
        } else {
            $invoiceQuery->where('so_no', $soNo);
        }

        $invoice = $invoiceQuery->first();
        $actualSoNo = $invoice ? $invoice->so_no : $soNo;

        // Ambil semua invoice lain yang memiliki No. RAF (SO) yang sama
        $siblingInvoices = [];
        if ($actualSoNo) {
            $siblingInvoices = InvoiceGoodwill::where('so_no', $actualSoNo)
                ->orderBy('inv_date', 'asc')
                ->get()
                ->map(function ($item) {
                    return [
                        'inv_no'          => $item->inv_no,
                        'grand_total'     => (float) $item->grand_total,
                        'grand_total_fmt' => 'Rp ' . number_format($item->grand_total, 2, ',', '.'),
                        'paid'            => $item->paid,
                        'inv_date'        => $item->inv_date ? $item->inv_date->format('d/m/Y') : '-',
                    ];
                });
        }

        // Cari payment yang mungkin ada
        $payments = [];
        if ($invoice && $invoice->payments->isNotEmpty()) {
            $payments = $invoice->payments;
        } else {
            $payQuery = PaymentGoodwill::query();
            if ($invNo) {
                $payQuery->where('inv_no', $invNo);
            } elseif ($soNo) {
                $payQuery->where('so_no', $soNo);
            }
            $payments = $payQuery->orderBy('allocation_date', 'asc')->get();
        }

        return response()->json([
            'success' => true,
            'invoice' => $invoice ? [
                'client'            => $invoice->client ?? '-',
                'inv_no'            => $invoice->inv_no,
                'inv_date'          => $invoice->inv_date ? $invoice->inv_date->format('d/m/Y') : '-',
                'inv_time'          => $invoice->inv_time ?? '-',
                'grand_total'       => (float) $invoice->grand_total,
                'grand_total_fmt'   => 'Rp ' . number_format($invoice->grand_total, 2, ',', '.'),
                'last_updated_date' => $invoice->last_updated_date ? $invoice->last_updated_date->format('d/m/Y') : '-',
                'last_updated_time' => $invoice->last_updated_time ?? '-',
                'status'            => $invoice->status ?? '-',
                'so_no'             => $invoice->so_no ?? '-',
                'bill_date'         => $invoice->bill_date ? $invoice->bill_date->format('d/m/Y') : '-',
                'bill_time'         => $invoice->bill_time ?? '-',
                'paid'              => $invoice->paid ?? '-',
            ] : null,
            'payments' => collect($payments)->map(function ($p) {
                return [
                    'id'                 => $p->id,
                    'client'             => $p->client,
                    'inv_no'             => $p->inv_no,
                    'so_no'              => $p->so_no,
                    'allocation_no'      => $p->allocation_no,
                    'allocation_date'    => $p->allocation_date ? \Carbon\Carbon::parse($p->allocation_date)->format('d/m/Y') : '-',
                    'allocation_time'    => $p->allocation_time ?? '-',
                    'allocation_amt'     => (float) $p->allocation_amt,
                    'allocation_amt_fmt' => 'Rp ' . number_format($p->allocation_amt, 2, ',', '.'),
                    'payment_no'         => $p->payment_no ?: '-',
                    'payment_date'       => $p->payment_date ? \Carbon\Carbon::parse($p->payment_date)->format('d/m/Y') : '-',
                    'payment_time'       => $p->payment_time ?: '-',
                    'paid'               => $p->paid ?? '-',
                    'status'             => $p->status ?? '-',

                ];
            }),
            'sibling_invoices'   => $siblingInvoices,
        ]);
    }

    public function viewPerpanjangPromo(Loc $loc){
        return view('loc.perpanjang', compact('loc'));
    }


    public function perpanjangPromo(Loc $loc, Request $request){

        $validatedData = $request->validate([
            'periode_akhir' => 'required|date'
        ]);

        $loc->update([
            'periode_akhir' => $validatedData['periode_akhir']
        ]);

        ActivityLogger::logUpdate(
            $loc,
            $loc->id,
            ['periode_akhir' => $loc->periode_akhir],
            "Perpanjang promo Loc #{$loc->id}: {$loc->supplier_name} hingga {$loc->periode_akhir}"
        );
    }
}
