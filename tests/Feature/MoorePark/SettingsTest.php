<?php

namespace Tests\Feature\MoorePark;

use App\Models\MoorePark\EtransferEmail;
use App\Models\MoorePark\Setting;
use App\Models\MoorePark\Utility;
use Tests\IntegrationTestCase;
use Tests\Support\ActsAsAdmin;

class SettingsTest extends IntegrationTestCase
{
    use ActsAsAdmin;

    public function test_admin_can_view_settings(): void
    {
        $this->actingAsAdmin()
            ->get(route('admin.moore-park.settings.index'))
            ->assertOk()
            ->assertSee('Partner Split Percentages')
            ->assertSee('Whitney')
            ->assertSee('Jonas')
            ->assertSee('eTransfer Emails')
            ->assertSee('Recurring Utilities')
            ->assertSee('Rent activity');
    }

    public function test_admin_can_update_split_percentages_that_sum_to_100(): void
    {
        $this->actingAsAdmin()->put(route('admin.moore-park.settings.update'), [
            'landlord_split_percentage' => 60,
            'manager_split_percentage' => 40,
        ])->assertRedirect(route('admin.moore-park.settings.index'));

        $this->assertEquals(60.0, (float) Setting::current()->landlord_split_percentage);
        $this->assertEquals(40.0, (float) Setting::current()->manager_split_percentage);
    }

    public function test_split_percentages_must_sum_to_100(): void
    {
        $this->actingAsAdmin()->put(route('admin.moore-park.settings.update'), [
            'landlord_split_percentage' => 60,
            'manager_split_percentage' => 50,
        ])->assertSessionHasErrors('manager_split_percentage');

        $this->assertEquals(55.0, (float) Setting::current()->landlord_split_percentage);
    }

    public function test_admin_can_manage_etransfer_emails(): void
    {
        $this->actingAsAdmin()->post(route('admin.moore-park.etransfer-emails.store'), [
            'label' => 'Main',
            'email' => 'main@example.com',
            'is_active' => '1',
        ])->assertRedirect(route('admin.moore-park.settings.index'));

        $email = EtransferEmail::where('email', 'main@example.com')->first();
        $this->assertNotNull($email);

        $this->actingAsAdmin()->delete(route('admin.moore-park.etransfer-emails.destroy', $email))
            ->assertRedirect(route('admin.moore-park.settings.index'));

        $this->assertDatabaseMissing('MoorePark_EtransferEmails', ['id' => $email->id]);
    }

    public function test_admin_can_manage_utilities(): void
    {
        $this->actingAsAdmin()->post(route('admin.moore-park.utilities.store'), [
            'name' => 'Hydro',
            'amount' => 120.50,
            'is_active' => '1',
        ])->assertRedirect(route('admin.moore-park.settings.index'));

        $utility = Utility::where('name', 'Hydro')->first();
        $this->assertNotNull($utility);

        $this->actingAsAdmin()->put(route('admin.moore-park.utilities.update', $utility), [
            'name' => 'Hydro',
            'amount' => 135,
            'is_active' => '1',
        ])->assertRedirect(route('admin.moore-park.settings.index'));

        $this->assertDatabaseHas('MoorePark_Utilities', ['id' => $utility->id, 'amount' => 135]);
    }

    public function test_admin_can_create_a_variable_amount_utility(): void
    {
        $this->actingAsAdmin()->post(route('admin.moore-park.utilities.store'), [
            'name' => 'Hydro',
            'is_variable_amount' => '1',
            'amount' => '0.00',
            'is_active' => '1',
        ])->assertRedirect(route('admin.moore-park.settings.index'));

        $this->assertDatabaseHas('MoorePark_Utilities', [
            'name' => 'Hydro',
            'is_variable_amount' => 1,
            'amount' => 0,
            'is_active' => 1,
        ]);
    }
}
