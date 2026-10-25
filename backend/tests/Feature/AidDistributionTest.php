<?php

namespace Tests\Feature;

use App\Enums\AidType;
use App\Enums\EligibilityStatus;
use App\Enums\Program;
use App\Models\AidDistribution;
use App\Models\AidDistributionItem;
use App\Models\Family;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AidDistributionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $operator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->operator = User::factory()->create();
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_replace_recursive([
            'title' => 'عطاء الشتاء',
            'aid_type' => AidType::InKind->value,
            'item_name' => 'كيس سكر',
            'unit' => 'كيس',
            'distribution_date' => '2027-01-15',
            'default_quantity' => 1,
        ], $overrides);
    }

    public function test_a_distribution_can_be_created_with_a_manual_selection(): void
    {
        $eligibleA = Family::factory()->create(['status' => EligibilityStatus::Eligible, 'mother_name' => 'آمال']);
        $eligibleB = Family::factory()->create(['status' => EligibilityStatus::Eligible, 'mother_name' => 'بركة']);

        $response = $this->actingAs($this->operator)->postJson('/api/aid-distributions', $this->payload([
            'family_ids' => [$eligibleA->id, $eligibleB->id],
        ]));

        $response->assertCreated()
            ->assertJsonPath('distribution.status', 'draft')
            ->assertJsonCount(2, 'distribution.items');

        $items = collect($response->json('distribution.items'));

        $this->assertSame([1, 2], $items->pluck('serial')->all());
        $this->assertSame(['1.00', '1.00'], $items->pluck('quantity')->all());
        $this->assertSame(
            ['آمال', 'بركة'],
            $items->sortBy('guardian_name')->values()->pluck('guardian_name')->all(),
        );
    }

    public function test_a_distribution_can_be_created_for_all_eligible_families_with_a_program_filter(): void
    {
        Family::factory()->orphanSponsorship()->count(2)->create(['status' => EligibilityStatus::Eligible]);
        Family::factory()->orphanSponsorship()->ineligible()->create();
        Family::factory()->familyAid()->create(['status' => EligibilityStatus::Eligible]);

        $response = $this->actingAs($this->operator)->postJson('/api/aid-distributions', $this->payload([
            'select_all_eligible' => true,
            'program' => Program::OrphanSponsorship->value,
        ]));

        $response->assertCreated()->assertJsonCount(2, 'distribution.items');
    }

    public function test_ineligible_families_are_rejected_unless_explicitly_allowed(): void
    {
        $ineligible = Family::factory()->ineligible()->create();

        $this->actingAs($this->operator)->postJson('/api/aid-distributions', $this->payload([
            'family_ids' => [$ineligible->id],
        ]))->assertUnprocessable()
            ->assertJsonValidationErrors(['family_ids']);

        $this->actingAs($this->operator)->postJson('/api/aid-distributions', $this->payload([
            'family_ids' => [$ineligible->id],
            'allow_ineligible' => true,
        ]))->assertCreated()->assertJsonCount(1, 'distribution.items');
    }

    public function test_a_family_selection_is_required(): void
    {
        $this->actingAs($this->operator)
            ->postJson('/api/aid-distributions', $this->payload())
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['family_ids']);
    }

    public function test_an_in_kind_aid_requires_an_item_name(): void
    {
        $family = Family::factory()->create();

        $this->actingAs($this->operator)->postJson('/api/aid-distributions', $this->payload([
            'item_name' => null,
            'family_ids' => [$family->id],
        ]))->assertUnprocessable()->assertJsonValidationErrors(['item_name']);
    }

    public function test_quantities_can_be_edited_and_families_added_or_removed_while_draft(): void
    {
        $family = Family::factory()->create(['status' => EligibilityStatus::Eligible]);
        $another = Family::factory()->create(['status' => EligibilityStatus::Eligible]);

        $distributionId = $this->actingAs($this->operator)
            ->postJson('/api/aid-distributions', $this->payload(['family_ids' => [$family->id]]))
            ->json('distribution.id');

        $itemId = AidDistributionItem::query()->where('distribution_id', $distributionId)->max('id');

        $this->actingAs($this->operator)
            ->patchJson("/api/aid-distributions/{$distributionId}/items/{$itemId}", ['quantity' => 3])
            ->assertOk()
            ->assertJsonPath('data.quantity', '3.00');

        $this->actingAs($this->operator)
            ->postJson("/api/aid-distributions/{$distributionId}/items", ['family_id' => $another->id])
            ->assertCreated();

        $this->actingAs($this->operator)
            ->postJson("/api/aid-distributions/{$distributionId}/items", ['family_id' => $another->id])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'الأسرة مضافة بالفعل إلى هذا الكشف.');

        $this->actingAs($this->operator)
            ->deleteJson("/api/aid-distributions/{$distributionId}/items/{$itemId}")
            ->assertNoContent();

        $this->assertSame(
            [1],
            AidDistributionItem::query()->where('distribution_id', $distributionId)->pluck('serial')->all(),
        );
    }

    public function test_an_ineligible_family_cannot_be_added_to_an_existing_sheet(): void
    {
        $family = Family::factory()->create(['status' => EligibilityStatus::Eligible]);
        $ineligible = Family::factory()->ineligible()->create();

        $distributionId = $this->actingAs($this->operator)
            ->postJson('/api/aid-distributions', $this->payload(['family_ids' => [$family->id]]))
            ->json('distribution.id');

        $this->actingAs($this->operator)
            ->postJson("/api/aid-distributions/{$distributionId}/items", ['family_id' => $ineligible->id])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'لا يمكن إضافة أسرة غير مؤهلة إلى كشف العطاء.');
    }

    public function test_a_finalized_distribution_is_read_only(): void
    {
        $family = Family::factory()->create(['status' => EligibilityStatus::Eligible]);

        $distributionId = $this->actingAs($this->operator)
            ->postJson('/api/aid-distributions', $this->payload(['family_ids' => [$family->id]]))
            ->json('distribution.id');

        $this->actingAs($this->admin)
            ->postJson("/api/aid-distributions/{$distributionId}/finalize")
            ->assertOk()
            ->assertJsonPath('data.status', 'finalized');

        $itemId = AidDistributionItem::query()->where('distribution_id', $distributionId)->max('id');

        $this->actingAs($this->operator)
            ->patchJson("/api/aid-distributions/{$distributionId}/items/{$itemId}", ['quantity' => 5])
            ->assertForbidden()
            ->assertJsonPath('message', 'توزيع العطاء معتمد ولا يمكن تعديله.');

        $this->actingAs($this->operator)
            ->postJson("/api/aid-distributions/{$distributionId}/items", ['family_id' => $family->id])
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->deleteJson("/api/aid-distributions/{$distributionId}")
            ->assertForbidden()
            ->assertJsonPath('message', 'لا يمكن حذف توزيع عطاء معتمد.');

        $this->assertSame(1, AidDistributionItem::query()->where('distribution_id', $distributionId)->count());
    }

    public function test_an_admin_can_delete_a_draft_distribution(): void
    {
        $family = Family::factory()->create();

        $distributionId = $this->actingAs($this->operator)
            ->postJson('/api/aid-distributions', $this->payload(['family_ids' => [$family->id]]))
            ->json('distribution.id');

        $this->actingAs($this->admin)
            ->deleteJson("/api/aid-distributions/{$distributionId}")
            ->assertNoContent();

        $this->assertDatabaseMissing('aid_distributions', ['id' => $distributionId]);
    }

    public function test_distributions_can_be_listed_and_fetched_with_items(): void
    {
        $family = Family::factory()->create();

        $this->actingAs($this->operator)
            ->postJson('/api/aid-distributions', $this->payload([
                'family_ids' => [$family->id],
            ]));

        $distributionId = AidDistribution::query()->firstOrFail()->id;

        $this->actingAs($this->operator)
            ->getJson('/api/aid-distributions?status=draft')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->actingAs($this->operator)
            ->getJson("/api/aid-distributions/{$distributionId}")
            ->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.guardian_name', $family->guardian_display_name);
    }
}
