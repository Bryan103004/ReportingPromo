<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\GoogleSheetEditorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class SpreadsheetSharingTest extends TestCase
{
    use RefreshDatabase;

    public function test_selected_users_see_the_same_spreadsheet_in_their_lists()
    {
        $owner = User::factory()->create();
        $firstRecipient = User::factory()->create();
        $secondRecipient = User::factory()->create();
        $permission = Permission::findOrCreate('access-spreadsheet', 'web');
        $owner->givePermissionTo($permission);
        $firstRecipient->givePermissionTo($permission);
        $secondRecipient->givePermissionTo($permission);
        $sheetUrl = 'https://docs.google.com/spreadsheets/d/shared-sheet-id/edit';

        $sheetService = $this->mock(GoogleSheetEditorService::class);
        $sheetService->shouldReceive('extractIdFromUrl')
            ->once()
            ->with($sheetUrl)
            ->andReturn('shared-sheet-id');

        $response = $this->actingAs($owner)
            ->post(route('spreadsheets.store.link'), [
                'title' => 'Shared report',
                'sheet_url' => $sheetUrl,
            ]);

        $response->assertRedirect();
        $spreadsheet = \App\Models\UserSpreadsheet::where('user_id', $owner->id)
            ->where('spreadsheet_id', 'shared-sheet-id')
            ->firstOrFail();

        $response = $this->put(route('spreadsheets.share', $spreadsheet->id), [
            'shared_user_ids' => [$firstRecipient->id, $secondRecipient->id],
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('user_spreadsheets', [
            'user_id' => $owner->id,
            'spreadsheet_id' => 'shared-sheet-id',
        ]);
        $this->assertDatabaseHas('user_spreadsheets', [
            'user_id' => $firstRecipient->id,
            'spreadsheet_id' => 'shared-sheet-id',
        ]);
        $this->assertDatabaseHas('user_spreadsheets', [
            'user_id' => $secondRecipient->id,
            'spreadsheet_id' => 'shared-sheet-id',
        ]);

        $this->actingAs($firstRecipient)
            ->get(route('spreadsheets.index'))
            ->assertOk()
            ->assertSee('Shared report')
            ->assertSee($secondRecipient->name);

        $this->actingAs($owner)
            ->put(route('spreadsheets.share', $spreadsheet->id), [
                'shared_user_ids' => [$firstRecipient->id],
            ])
            ->assertRedirect();

        $this->assertDatabaseMissing('user_spreadsheets', [
            'user_id' => $secondRecipient->id,
            'spreadsheet_id' => 'shared-sheet-id',
        ]);
    }

    public function test_users_cannot_share_a_spreadsheet_they_do_not_have_access_to()
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $spreadsheet = \App\Models\UserSpreadsheet::create([
            'user_id' => $owner->id,
            'title' => 'Private report',
            'spreadsheet_id' => 'private-sheet-id',
            'source_type' => 'link',
        ]);

        $this->actingAs($otherUser)
            ->put(route('spreadsheets.share', $spreadsheet->id), [
                'shared_user_ids' => [],
            ])
            ->assertForbidden();
    }
}
