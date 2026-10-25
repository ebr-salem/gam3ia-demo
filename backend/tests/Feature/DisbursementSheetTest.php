<?php

namespace Tests\Feature;

use App\Enums\EligibilityStatus;
use App\Enums\FamilyCondition;
use App\Enums\Program;
use App\Models\DisbursementSheet;
use App\Models\DisbursementSheetItem;
use App\Models\Family;
use App\Models\Setting;
use App\Models\User;
use App\Services\ArabicNumberToWords;
use Database\Factories\ChildFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DisbursementSheetTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();

        Setting::setValues([
            'child_sponsorship_amount' => '350',
            'family_aid_amount_a' => '1500',
            'family_aid_amount_b' => '1000',
            'family_aid_amount_c' => '700',
        ]);
    }

    /**
     * @return array<string, Family>
     */
    private function seedOrphanFamilies(): array
    {
        $withChildren = Family::factory()->orphanSponsorship()->create([
            'mother_name' => 'آمنة سعيد',
            'family_condition' => FamilyCondition::Critical,
            'status' => EligibilityStatus::Eligible,
        ]);
        $withChildren->children()->saveMany([
            ChildFactory::new()->for($withChildren)->make(),
            ChildFactory::new()->for($withChildren)->make(),
            ChildFactory::new()->for($withChildren)->ineligible()->make(),
        ]);

        $withoutChildren = Family::factory()->orphanSponsorship()->create([
            'mother_name' => 'بشيرة علي',
            'family_condition' => FamilyCondition::Normal,
            'status' => EligibilityStatus::Eligible,
        ]);

        $ineligibleFamily = Family::factory()->orphanSponsorship()->ineligible()->create([
            'mother_name' => 'حليمة رمضان',
        ]);

        $otherProgram = Family::factory()->familyAid()->create([
            'mother_name' => 'دلال محمود',
            'status' => EligibilityStatus::Eligible,
        ]);

        return [
            'withChildren' => $withChildren,
            'withoutChildren' => $withoutChildren,
            'ineligible' => $ineligibleFamily,
            'otherProgram' => $otherProgram,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function sheetPayload(array $overrides = []): array
    {
        return array_replace([
            'program' => Program::OrphanSponsorship->value,
            'month' => 3,
            'year' => 2027,
        ], $overrides);
    }

    public function test_a_sheet_is_generated_for_eligible_families_of_the_program_only(): void
    {
        $families = $this->seedOrphanFamilies();

        $response = $this->actingAs($this->admin)
            ->postJson('/api/disbursement-sheets', $this->sheetPayload());

        $response->assertCreated()
            ->assertJsonPath('sheet.month', 3)
            ->assertJsonPath('sheet.year', 2027)
            ->assertJsonPath('sheet.disbursement_date', '2027-03-31')
            ->assertJsonPath('sheet.status', 'draft')
            ->assertJsonPath('skipped', 0)
            ->assertJsonCount(2, 'sheet.items');

        $items = collect($response->json('sheet.items'));

        $this->assertSame([1, 2], $items->pluck('serial')->all());
        $this->assertSame(
            ['700.00', '2200.00'],
            $items->sortBy('amount', SORT_NUMERIC)->values()->pluck('amount')->all(),
        );

        $withChildren = $items->firstWhere('family_id', $families['withChildren']->id);
        $this->assertSame(2, $withChildren['children_count']);
        $this->assertSame('2200.00', $withChildren['amount']);
        $this->assertSame(
            ArabicNumberToWords::convert('2200.00'),
            $withChildren['amount_in_words'],
        );

        $withoutChildren = $items->firstWhere('family_id', $families['withoutChildren']->id);
        $this->assertSame(0, $withoutChildren['children_count']);
        $this->assertSame('700.00', $withoutChildren['amount']);

        $this->assertNull($items->firstWhere('family_id', $families['ineligible']->id));
        $this->assertNull($items->firstWhere('family_id', $families['otherProgram']->id));
    }

    public function test_families_with_a_zero_amount_are_skipped(): void
    {
        Family::factory()->orphanSponsorship()->create([
            'mother_name' => 'زهرة نبيل',
            'family_condition' => FamilyCondition::Normal,
            'status' => EligibilityStatus::Eligible,
        ]);
        Family::factory()->orphanSponsorship()->create([
            'mother_name' => 'سحر توفيق',
            'family_condition' => FamilyCondition::Normal,
            'status' => EligibilityStatus::Eligible,
        ]);

        Setting::setValue('family_aid_amount_c', '0');

        $response = $this->actingAs($this->admin)
            ->postJson('/api/disbursement-sheets', $this->sheetPayload());

        $response->assertCreated()
            ->assertJsonPath('skipped', 2)
            ->assertJsonCount(0, 'sheet.items');

        $this->assertStringContainsString('تم استبعاد 2 أسرة', $response->json('message'));
    }

    public function test_only_one_sheet_exists_per_program_and_month(): void
    {
        $this->seedOrphanFamilies();

        $this->actingAs($this->admin)
            ->postJson('/api/disbursement-sheets', $this->sheetPayload())
            ->assertCreated();

        $this->actingAs($this->admin)
            ->postJson('/api/disbursement-sheets', $this->sheetPayload())
            ->assertUnprocessable()
            ->assertJsonPath('message', 'يوجد كشف صرف بالفعل لبرنامج "كفالة الأيتام" عن شهر مارس 2027.');
    }

    public function test_month_and_year_are_validated(): void
    {
        $this->actingAs($this->admin)
            ->postJson('/api/disbursement-sheets', $this->sheetPayload(['month' => 13]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['month']);

        $this->actingAs($this->admin)
            ->postJson('/api/disbursement-sheets', $this->sheetPayload(['year' => 1999]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['year']);
    }

    public function test_draft_items_can_be_edited_and_excluded(): void
    {
        $this->seedOrphanFamilies();

        $sheetId = $this->actingAs($this->admin)
            ->postJson('/api/disbursement-sheets', $this->sheetPayload())
            ->json('sheet.id');

        $itemId = DisbursementSheetItem::query()->where('sheet_id', $sheetId)->max('id');

        $this->actingAs($this->admin)
            ->patchJson("/api/disbursement-sheets/{$sheetId}/items/{$itemId}", ['amount' => 1500])
            ->assertOk()
            ->assertJsonPath('data.amount', '1500.00')
            ->assertJsonPath('data.amount_in_words', ArabicNumberToWords::convert('1500'));

        $this->actingAs($this->admin)
            ->deleteJson("/api/disbursement-sheets/{$sheetId}/items/{$itemId}")
            ->assertNoContent();

        $this->assertSame(
            [1],
            DisbursementSheetItem::query()->where('sheet_id', $sheetId)->pluck('serial')->all(),
        );
    }

    public function test_a_finalized_sheet_is_read_only(): void
    {
        $this->seedOrphanFamilies();

        $sheetId = $this->actingAs($this->admin)
            ->postJson('/api/disbursement-sheets', $this->sheetPayload())
            ->json('sheet.id');

        $finalized = $this->actingAs($this->admin)
            ->postJson("/api/disbursement-sheets/{$sheetId}/finalize")
            ->assertOk()
            ->assertJsonPath('data.status', 'finalized');

        $this->assertNotNull($finalized->json('data.finalized_at'));

        $this->actingAs($this->admin)
            ->patchJson("/api/disbursement-sheets/{$sheetId}", ['notes' => 'محاولة تعديل'])
            ->assertForbidden()
            ->assertJsonPath('message', 'لا يمكن تعديل كشف صرف معتمد.');

        $itemId = DisbursementSheetItem::query()->where('sheet_id', $sheetId)->max('id');

        $this->actingAs($this->admin)
            ->patchJson("/api/disbursement-sheets/{$sheetId}/items/{$itemId}", ['amount' => 1])
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->deleteJson("/api/disbursement-sheets/{$sheetId}/items/{$itemId}")
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->deleteJson("/api/disbursement-sheets/{$sheetId}")
            ->assertForbidden()
            ->assertJsonPath('message', 'لا يمكن حذف كشف صرف معتمد.');

        $this->actingAs($this->admin)
            ->postJson("/api/disbursement-sheets/{$sheetId}/finalize")
            ->assertForbidden()
            ->assertJsonPath('message', 'كشف الصرف معتمد بالفعل.');

        $this->assertSame('finalized', DisbursementSheet::query()->findOrFail($sheetId)->status->value);
        $this->assertSame(2, DisbursementSheetItem::query()->where('sheet_id', $sheetId)->count());
    }

    public function test_an_admin_can_delete_a_draft_sheet(): void
    {
        $sheet = DisbursementSheet::factory()->create(['created_by' => $this->admin->id]);

        $this->actingAs($this->admin)
            ->deleteJson("/api/disbursement-sheets/{$sheet->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('disbursement_sheets', ['id' => $sheet->id]);
    }

    public function test_sheets_can_be_listed_and_fetched_with_their_items(): void
    {
        $this->seedOrphanFamilies();
        $this->actingAs($this->admin)->postJson('/api/disbursement-sheets', $this->sheetPayload());

        $this->actingAs($this->admin)
            ->getJson('/api/disbursement-sheets?program=orphan_sponsorship')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $sheetId = DisbursementSheet::query()->firstOrFail()->id;

        $this->actingAs($this->admin)
            ->getJson("/api/disbursement-sheets/{$sheetId}")
            ->assertOk()
            ->assertJsonCount(2, 'data.items')
            ->assertJsonPath('data.total_amount', '2900.00')
            ->assertJsonPath('data.total_children', 2);
    }
}
