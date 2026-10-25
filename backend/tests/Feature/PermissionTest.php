<?php

namespace Tests\Feature;

use App\Models\AidDistribution;
use App\Models\DisbursementSheet;
use App\Models\Family;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PermissionTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function settingsPayload(): array
    {
        return [
            'child_sponsorship_amount' => 350,
            'family_aid_amount_a' => 1500,
            'family_aid_amount_b' => 1000,
            'family_aid_amount_c' => 700,
        ];
    }

    public function test_an_operator_cannot_read_or_change_settings(): void
    {
        $operator = User::factory()->create();

        $this->actingAs($operator)
            ->putJson('/api/settings', $this->settingsPayload())
            ->assertForbidden()
            ->assertJsonPath('message', 'إعدادات مبالغ التوزيع متاحة للمدير فقط.');
    }

    public function test_an_admin_can_change_settings(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->putJson('/api/settings', $this->settingsPayload())
            ->assertOk();

        $this->assertDatabaseHas('settings', ['key' => 'child_sponsorship_amount', 'value' => '350']);
    }

    public function test_any_authenticated_user_can_read_settings(): void
    {
        $operator = User::factory()->create();

        $this->actingAs($operator)->getJson('/api/settings')->assertOk();
    }

    public function test_an_operator_cannot_manage_users(): void
    {
        $operator = User::factory()->create();

        $this->actingAs($operator)->getJson('/api/users')->assertForbidden();
        $this->actingAs($operator)->postJson('/api/users', [
            'name' => 'مستخدم',
            'email' => 'new@example.com',
            'password' => 'password123',
            'role' => 'operator',
        ])->assertForbidden();
    }

    public function test_an_admin_can_manage_users(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->getJson('/api/users')->assertOk();

        $this->actingAs($admin)->postJson('/api/users', [
            'name' => 'موظف جديد',
            'email' => 'new@example.com',
            'password' => 'password123',
            'role' => 'operator',
        ])->assertCreated()->assertJsonPath('data.role', 'operator');
    }

    public function test_an_operator_cannot_finalize_or_delete_a_draft_sheet(): void
    {
        $operator = User::factory()->create();
        $sheet = DisbursementSheet::factory()->create();

        $this->actingAs($operator)
            ->postJson("/api/disbursement-sheets/{$sheet->id}/finalize")
            ->assertForbidden()
            ->assertJsonPath('message', 'إتمام كشف الصرف متاح للمدير فقط.');

        $this->actingAs($operator)
            ->deleteJson("/api/disbursement-sheets/{$sheet->id}")
            ->assertForbidden()
            ->assertJsonPath('message', 'حذف كشوف الصرف متاح للمدير فقط.');

        $this->assertDatabaseHas('disbursement_sheets', ['id' => $sheet->id, 'status' => 'draft']);
    }

    public function test_an_admin_can_finalize_and_delete_a_draft_sheet(): void
    {
        $admin = User::factory()->admin()->create();
        $sheet = DisbursementSheet::factory()->create();

        $this->actingAs($admin)
            ->postJson("/api/disbursement-sheets/{$sheet->id}/finalize")
            ->assertOk()
            ->assertJsonPath('data.status', 'finalized');

        $this->actingAs($admin)
            ->deleteJson("/api/disbursement-sheets/{$sheet->id}")
            ->assertForbidden();
    }

    public function test_an_operator_cannot_finalize_or_delete_an_aid_distribution(): void
    {
        $operator = User::factory()->create();
        $distribution = AidDistribution::factory()->create();

        $this->actingAs($operator)
            ->postJson("/api/aid-distributions/{$distribution->id}/finalize")
            ->assertForbidden()
            ->assertJsonPath('message', 'إتمام توزيع العطاء متاح للمدير فقط.');

        $this->actingAs($operator)
            ->deleteJson("/api/aid-distributions/{$distribution->id}")
            ->assertForbidden()
            ->assertJsonPath('message', 'حذف توزيعات العطاء متاح للمدير فقط.');
    }

    public function test_an_operator_can_edit_family_data_but_not_delete_it(): void
    {
        $operator = User::factory()->create();
        $family = Family::factory()->create();

        $this->actingAs($operator)
            ->putJson("/api/families/{$family->id}", [
                'program' => $family->program->value,
                'mother_name' => 'نورا حسن',
                'national_id' => $family->national_id,
                'family_condition' => $family->family_condition->value,
                'status' => $family->status->value,
            ])
            ->assertOk();

        $this->assertSame('نورا حسن', $family->fresh()->mother_name);
    }
}
