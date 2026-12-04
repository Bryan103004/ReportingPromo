<?php

namespace App\Services;

use App\Models\ArStatusLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ArStatusService
{
    /**
     * Tandai dokumen sudah siap ke AR (status_email = 'tidak_aktif') dan catat log/counter-nya.
     */
    public static function markReady(Model $document, string $documentType): void
    {
        $user = auth()->user();
        $userName = $user ? $user->name : 'System';
        $userId = $user ? $user->id : null;
        $now = now();

        $document->update([
            'status_email'            => 'tidak_aktif',
            'status_email_updated_by' => $userId,
            'status_email_updated_at' => $now,
            'ar_ready_count'          => DB::raw('COALESCE(ar_ready_count, 0) + 1'),
            'ar_ready_at'             => $now,
            'ar_ready_by'             => $userName,
        ]);

        ArStatusLog::create([
            'document_type' => $documentType,
            'document_id'   => $document->id,
            'no_raf'        => $document->no_raf ?? null,
            'status'        => 'siap',
            'user_id'       => $userId,
            'user_name'     => $userName,
            'action_at'     => $now,
        ]);

        $label = strtoupper($documentType);
        ActivityLogger::logUpdate(
            $document,
            $document->id,
            ['status_email' => 'tidak_aktif', 'by' => $userName],
            "{$label} #{$document->id} ditandai Sudah Siap ke AR oleh {$userName}"
        );
    }

    /**
     * Kembalikan status dokumen menjadi belum siap ke AR (status_email = 'aktif') dan catat log/counter-nya.
     */
    public static function markNotReady(Model $document, string $documentType): void
    {
        $user = auth()->user();
        $userName = $user ? $user->name : 'System';
        $userId = $user ? $user->id : null;
        $now = now();

        $document->update([
            'status_email'            => 'aktif',
            'status_email_updated_by' => $userId,
            'status_email_updated_at' => $now,
            'ar_cancel_count'         => DB::raw('COALESCE(ar_cancel_count, 0) + 1'),
            'ar_cancel_at'            => $now,
            'ar_cancel_by'            => $userName,
        ]);

        ArStatusLog::create([
            'document_type' => $documentType,
            'document_id'   => $document->id,
            'no_raf'        => $document->no_raf ?? null,
            'status'        => 'belum_siap',
            'user_id'       => $userId,
            'user_name'     => $userName,
            'action_at'     => $now,
        ]);

        $label = strtoupper($documentType);
        ActivityLogger::logUpdate(
            $document,
            $document->id,
            ['status_email' => 'aktif', 'by' => $userName],
            "{$label} #{$document->id} diubah kembali menjadi Belum Siap ke AR oleh {$userName}"
        );
    }
}
