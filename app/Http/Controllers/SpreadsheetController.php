<?php

namespace App\Http\Controllers;

use App\Models\UserSpreadsheet;
use App\Services\ActivityLogger;
use App\Services\GoogleSheetEditorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SpreadsheetController extends Controller
{
    public function index()
    {
        $spreadsheets = UserSpreadsheet::where('user_id', Auth::id())
            ->latest()
            ->get();

        return view('spreadsheets.index', compact('spreadsheets'));
    }

    public function storeBlank(Request $request, GoogleSheetEditorService $sheetService)
    {
        $request->validate(['title' => 'required|string|max:255']);

        $spreadsheetId = $sheetService->createBlankSheet($request->title);

        $doc = UserSpreadsheet::create([
            'user_id' => Auth::id(),
            'title' => $request->title,
            'spreadsheet_id' => $spreadsheetId,
            'source_type' => 'blank',
        ]);

        return redirect()->route('spreadsheets.edit', $doc->id);
    }

    public function storeUpload(Request $request, GoogleSheetEditorService $sheetService)
    {
        $request->validate([
            'title' => 'nullable|string|max:255',
            'excel_file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
        ]);

        $file = $request->file('excel_file');
        $title = $request->title ?: pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);

        $spreadsheetId = $sheetService->uploadAndConvertToSheet($file, $title);

        $doc = UserSpreadsheet::create([
            'user_id' => Auth::id(),
            'title' => $title,
            'spreadsheet_id' => $spreadsheetId,
            'source_type' => 'upload',
        ]);

        return redirect()->route('spreadsheets.edit', $doc->id);
    }

    public function storeLink(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'sheet_url' => 'required|url',
        ]);

        $spreadsheetId = GoogleSheetEditorService::extractIdFromUrl($request->sheet_url);

        if (!$spreadsheetId) {
            return back()->withErrors(['sheet_url' => 'URL Google Sheets tidak valid.']);
        }

        if (UserSpreadsheet::where('spreadsheet_id', $spreadsheetId)->exists()) {
            return back()->withErrors(['sheet_url' => 'Spreadsheet ini sudah terhubung di sistem.']);
        }

        $doc = UserSpreadsheet::create([
            'user_id' => Auth::id(),
            'title' => $request->title,
            'spreadsheet_id' => $spreadsheetId,
            'source_type' => 'link',
        ]);

        return redirect()->route('spreadsheets.edit', $doc->id);
    }

    public function edit(UserSpreadsheet $spreadsheet)
    {
        abort_if($spreadsheet->user_id !== Auth::id(), 403);

        return view('spreadsheets.edit', compact('spreadsheet'));
    }

    public function download(UserSpreadsheet $spreadsheet, GoogleSheetEditorService $sheetService)
    {
        abort_if($spreadsheet->user_id !== Auth::id(), 403);

        $binary = $sheetService->downloadAsExcel($spreadsheet->spreadsheet_id);
        $filename = str($spreadsheet->title)->slug() . '.xlsx';

        return response($binary)
            ->header('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->header('Content-Disposition', "attachment; filename=\"{$filename}\"");
    }

    public function destroy(UserSpreadsheet $spreadsheet, GoogleSheetEditorService $sheetService)
    {
        abort_if($spreadsheet->user_id !== Auth::id(), 403);

        // Hanya hapus di Google Drive jika file dibuat oleh sistem (bukan link eksternal)
        if (in_array($spreadsheet->source_type, ['blank', 'upload'])) {
            try {
                $sheetService->deleteSheet($spreadsheet->spreadsheet_id);
            } catch (\Exception $e) {
                // Abaikan jika file sudah terhapus manual di Drive
            }
        }

        $spreadsheet->delete();

        return redirect()->route('spreadsheets.index')->with('success', 'Dokumen berhasil dihapus.');
    }

    public function disconnectFile($id){
        $spreadsheet = UserSpreadsheet::find($id);

       if($spreadsheet){
            ActivityLogger::logDelete(
                $spreadsheet,
                $spreadsheet->id,
                ['title' => $spreadsheet->title],
                "Deleted Spreadsheet #{$spreadsheet->title}"
            );

            $spreadsheet->delete();

            return redirect()->back()->with('success', "Spreadsheet: {$spreadsheet->title}, berhasil di disconnect dari sistem");
       }else{
            return redirect()->back()->with('error', "Spreadsheet: {$spreadsheet->title}, tidak ditemukan");
       }

    }
}
