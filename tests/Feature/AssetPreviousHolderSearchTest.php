<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetLog;
use App\Models\Category;
use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssetPreviousHolderSearchTest extends TestCase
{
    use RefreshDatabase;

    private function asset(?int $assignedTo = null): Asset
    {
        return Asset::create([
            'asset_code' => 'LAI-HO-0001',
            'name' => 'Lenovo 83GU',
            'category_id' => Category::create(['name' => 'Laptop', 'code' => 'LAI'])->id,
            'location_id' => Location::create(['name' => 'Head Office', 'code' => 'HO'])->id,
            'status' => 'in_use',
            'serial_number' => 'SN-1',
            'assigned_to' => $assignedTo,
        ]);
    }

    public function test_cari_aset_lewat_nama_pemegang_sebelumnya(): void
    {
        $staff = User::factory()->create(['role' => 'it_staff']);
        $dasep = User::factory()->create(['name' => 'Dasep Firmansyah']);
        $ahmad = User::factory()->create(['name' => 'Ahmad Alfiansyah']);

        // Dasep pemegang lama -> diganti ke Ahmad (riwayat assignment_change).
        $asset = $this->asset($ahmad->id);
        AssetLog::create([
            'asset_id' => $asset->id,
            'action' => 'assignment_change',
            'from_user_id' => $dasep->id,
            'to_user_id' => $ahmad->id,
            'status_after' => 'in_use',
            'handled_by' => $staff->id,
        ]);

        // Cari "Dasep" (bukan pemegang sekarang) harus tetap memunculkan asetnya + badge "Ex".
        $this->actingAs($staff)
            ->get(route('assets.index', ['search' => 'Dasep']))
            ->assertOk()
            ->assertSee('LAI-HO-0001')
            ->assertSee('data-ex-badge', false)
            ->assertSee('Dasep Firmansyah');
    }

    public function test_cari_pemegang_sekarang_tidak_munculkan_badge_ex(): void
    {
        $staff = User::factory()->create(['role' => 'it_staff']);
        $dasep = User::factory()->create(['name' => 'Dasep Firmansyah']);
        $ahmad = User::factory()->create(['name' => 'Ahmad Alfiansyah']);

        $asset = $this->asset($ahmad->id);
        AssetLog::create([
            'asset_id' => $asset->id,
            'action' => 'assignment_change',
            'from_user_id' => $dasep->id,
            'to_user_id' => $ahmad->id,
            'status_after' => 'in_use',
            'handled_by' => $staff->id,
        ]);

        // Cari pemegang SEKARANG (Ahmad) -> aset muncul tapi tanpa badge "Ex" (dia bukan ex).
        $this->actingAs($staff)
            ->get(route('assets.index', ['search' => 'Ahmad']))
            ->assertOk()
            ->assertSee('LAI-HO-0001')
            ->assertDontSee('data-ex-badge', false);
    }

    public function test_aset_tanpa_pemegang_itu_tidak_muncul(): void
    {
        $staff = User::factory()->create(['role' => 'it_staff']);
        User::factory()->create(['name' => 'Dasep Firmansyah']);

        $this->asset(); // tak pernah dipegang Dasep, tak ada log

        $this->actingAs($staff)
            ->get(route('assets.index', ['search' => 'Dasep']))
            ->assertOk()
            ->assertDontSee('LAI-HO-0001');
    }
}
