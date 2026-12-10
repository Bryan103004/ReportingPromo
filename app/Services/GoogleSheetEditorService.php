<?php

namespace App\Services;

use Google\Client;
use Google\Service\Drive;
use Google\Service\Drive\DriveFile;
use Google\Service\Drive\Permission;
use Illuminate\Http\UploadedFile;

class GoogleSheetEditorService
{
    protected Drive $driveService;

    // public function __construct()
    // {
    //     $client = new Client();
    //     $client->setAuthConfig(storage_path(env('GOOGLE_APPLICATION_CREDENTIALS')));
    //     $client->addScope(Drive::DRIVE);

    //     $this->driveService = new Drive($client);
    // }

    public function __construct()
    {
        $client = new Client();
        $client->setClientId(config('services.google.client_id'));
        $client->setClientSecret(config('services.google.client_secret'));
        $client->refreshToken(config('services.google.refresh_token'));

        $this->driveService = new Drive($client);
    }

    /**
     * 1. Buat spreadsheet kosong baru
     */
    public function createBlankSheet(string $title): string
    {
        $fileMetadata = new DriveFile([
            'name' => $title,
            'mimeType' => 'application/vnd.google-apps.spreadsheet',
            'parents' => [config('services.google.folder_id')],
        ]);

        $createdFile = $this->driveService->files->create($fileMetadata, [
            'fields' => 'id',
        ]);

        $this->makeEditableByLink($createdFile->id);

        return $createdFile->id;
    }

    /**
     * 2. Upload file Excel (.xlsx/.xls/.csv) dan konversi ke Google Sheets
     */
    public function uploadAndConvertToSheet(UploadedFile $file, ?string $customTitle = null): string
    {
        $title = $customTitle ?: pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);

        $fileMetadata = new DriveFile([
            'name' => $title,
            'mimeType' => 'application/vnd.google-apps.spreadsheet',
            'parents' => [config('services.google.folder_id')],
        ]);

        $createdFile = $this->driveService->files->create($fileMetadata, [
            'data' => file_get_contents($file->getRealPath()),
            'mimeType' => $file->getMimeType(),
            'uploadType' => 'multipart',
            'fields' => 'id',
        ]);

        $this->makeEditableByLink($createdFile->id);

        return $createdFile->id;
    }

    /**
     * 3. Ekstrak Spreadsheet ID dari URL Google Sheets
     */
    public function extractIdFromUrl(string $url): ?string
    {
        preg_match('/\/spreadsheets\/d\/([a-zA-Z0-9-_]+)/', $url, $matches);
        return $matches[1] ?? null;
    }

    /**
     * Atur izin agar bisa diedit lewat iframe tanpa login Google
     */
    protected function makeEditableByLink(string $fileId): void
    {
        $permission = new Permission([
            'type' => 'anyone',
            'role' => 'writer',
        ]);

        $this->driveService->permissions->create($fileId, $permission);
    }

    /**
     * 4. Download ulang sebagai file Excel (.xlsx)
     */
    public function downloadAsExcel(string $spreadsheetId): string
    {
        $response = $this->driveService->files->export(
            $spreadsheetId,
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ['alt' => 'media']
        );

        return $response->getBody()->getContents();
    }

    /**
     * 5. Hapus file di Google Drive
     */
    public function deleteSheet(string $spreadsheetId): void
    {
        $this->driveService->files->delete($spreadsheetId);
    }
}
