<?php

namespace App\Http\Controllers;

use App\Models\UserSpreadsheet;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\GoogleSheetEditorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SpreadsheetController extends Controller
{
    public function index()
    {
        $spreadsheets = UserSpreadsheet::where('user_id', Auth::id())
            ->latest()
            ->get();
        $users = User::where('id', '!=', Auth::id())
            ->permission('access-spreadsheet')
            ->orderBy('name')
            ->get(['id', 'name', 'username']);
        $accessRows = UserSpreadsheet::whereIn(
            'spreadsheet_id',
            $spreadsheets->pluck('spreadsheet_id')->unique()
        )->get(['spreadsheet_id', 'user_id']);
        $sharedUserIdsBySpreadsheet = $accessRows
            ->groupBy('spreadsheet_id')
            ->map(function ($rows) {
                return $rows->pluck('user_id')->map(function ($userId) {
                    return (int) $userId;
                })->all();
            });
        $usersWithAccess = User::whereIn('id', $accessRows->pluck('user_id')->unique())
            ->get(['id', 'name', 'username'])
            ->keyBy('id');

        return view('spreadsheets.index', compact(
            'spreadsheets',
            'users',
            'sharedUserIdsBySpreadsheet',
            'usersWithAccess'
        ));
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

    public function storeLink(Request $request, GoogleSheetEditorService $sheetService)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'sheet_url' => 'required|url',
        ]);

        $spreadsheetId = $sheetService->extractIdFromUrl($request->sheet_url);

        if (!$spreadsheetId) {
            return back()->withErrors(['sheet_url' => 'URL Google Sheets tidak valid.']);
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
        abort_if((int) $spreadsheet->user_id !== (int) Auth::id(), 403);

        return view('spreadsheets.edit', compact('spreadsheet'));
    }

    public function download(UserSpreadsheet $spreadsheet, GoogleSheetEditorService $sheetService)
    {
        abort_if((int) $spreadsheet->user_id !== (int) Auth::id(), 403);

        $binary = $sheetService->downloadAsExcel($spreadsheet->spreadsheet_id);
        $filename = str($spreadsheet->title)->slug() . '.xlsx';

        return response($binary)
            ->header('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->header('Content-Disposition', "attachment; filename=\"{$filename}\"");
    }

    public function updateShares(Request $request, UserSpreadsheet $spreadsheet)
    {
        abort_if((int) $spreadsheet->user_id !== (int) Auth::id(), 403);

        $sharedUserIds = $this->validatedSharedUserIds($request);
        $eligibleUserCount = User::permission('access-spreadsheet')
            ->whereIn('id', $sharedUserIds)
            ->count();

        if ($eligibleUserCount !== count($sharedUserIds)) {
            return back()
                ->withErrors(['shared_user_ids' => 'User yang dipilih tidak memiliki akses ke menu spreadsheet.'])
                ->withInput();
        }

        DB::transaction(function () use ($spreadsheet, $sharedUserIds) {
            foreach ($sharedUserIds as $userId) {
                UserSpreadsheet::updateOrCreate(
                    [
                        'user_id' => $userId,
                        'spreadsheet_id' => $spreadsheet->spreadsheet_id,
                    ],
                    [
                        'title' => $spreadsheet->title,
                        'source_type' => $spreadsheet->source_type,
                    ]
                );
            }

            $recipients = UserSpreadsheet::where('spreadsheet_id', $spreadsheet->spreadsheet_id)
                ->where('user_id', '!=', Auth::id());

            if ($sharedUserIds) {
                $recipients->whereNotIn('user_id', $sharedUserIds);
            }

            $recipients->delete();
        });

        return redirect()->route('spreadsheets.index')->with('success', 'Akses spreadsheet berhasil diperbarui.');
    }

    public function destroy(UserSpreadsheet $spreadsheet, GoogleSheetEditorService $sheetService)
    {
        abort_if((int) $spreadsheet->user_id !== (int) Auth::id(), 403);

        $hasOtherUsers = UserSpreadsheet::where('spreadsheet_id', $spreadsheet->spreadsheet_id)
            ->where('id', '!=', $spreadsheet->id)
            ->exists();

        if (! $hasOtherUsers && in_array($spreadsheet->source_type, ['blank', 'upload'])) {
            $sheetService->deleteSheet($spreadsheet->spreadsheet_id);
        }

        $spreadsheet->delete();

        $message = $hasOtherUsers
            ? 'Akses dokumen berhasil dihapus dari daftar Anda.'
            : 'Dokumen berhasil dihapus.';

        return redirect()->route('spreadsheets.index')->with('success', $message);
    }

    public function disconnectFile($id)
    {
        $spreadsheet = UserSpreadsheet::where('user_id', Auth::id())->find($id);

        abort_if(! $spreadsheet, 404);

        ActivityLogger::logDelete(
            $spreadsheet,
            $spreadsheet->id,
            ['title' => $spreadsheet->title],
            "Deleted Spreadsheet #{$spreadsheet->title}"
        );

        $spreadsheet->delete();

        return redirect()->back()->with('success', "Spreadsheet: {$spreadsheet->title}, berhasil di disconnect dari sistem");
    }

    private function validatedSharedUserIds(Request $request): array
    {
        $validated = $request->validate([
            'shared_user_ids' => 'nullable|array',
            'shared_user_ids.*' => 'required|integer|distinct|exists:users,id|not_in:' . Auth::id(),
        ]);

        return array_map('intval', $validated['shared_user_ids'] ?? []);
    }

}
