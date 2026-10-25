<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\Family;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsTestNationalIds;
use Tests\TestCase;

class ChildManagementTest extends TestCase
{
    use BuildsTestNationalIds;
    use RefreshDatabase;

    private User $user;

    private Family $family;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->family = Family::factory()->create();
    }

    /**
     * @return array<string, mixed>
     */
    private function childPayload(array $overrides = []): array
    {
        return array_replace_recursive([
            'name' => 'مريم',
            'national_id' => $this->nationalIdFor('2014-03-15', 2),
            'gender' => 'female',
            'education_stage' => 'primary',
            'status' => 'eligible',
            'birth_date' => '2014-03-15',
        ], $overrides);
    }

    public function test_a_child_can_be_added_to_a_family(): void
    {
        $this->actingAs($this->user)
            ->postJson("/api/families/{$this->family->id}/children", $this->childPayload())
            ->assertCreated()
            ->assertJsonPath('child.name', 'مريم');

        $this->assertSame(1, $this->family->children()->count());
    }

    public function test_a_child_national_id_is_required(): void
    {
        $this->actingAs($this->user)
            ->postJson("/api/families/{$this->family->id}/children", $this->childPayload(['national_id' => null]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['national_id'])
            ->assertJsonPath('errors.national_id.0', 'رقم الطفل القومي مطلوب.');
    }

    public function test_a_child_national_id_must_be_unique(): void
    {
        $nationalId = $this->nationalIdFor('2011-07-07', 1);
        Child::factory()->for($this->family)->create(['national_id' => $nationalId]);

        $this->actingAs($this->user)
            ->postJson("/api/families/{$this->family->id}/children", $this->childPayload([
                'national_id' => $nationalId,
                'gender' => 'male',
                'birth_date' => '2011-07-07',
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['national_id']);
    }

    public function test_gender_must_match_the_national_id(): void
    {
        $this->actingAs($this->user)
            ->postJson("/api/families/{$this->family->id}/children", $this->childPayload(['gender' => 'male']))
            ->assertUnprocessable()
            ->assertJsonPath('errors.gender.0', 'النوع المحدد لا يطابق الرقم القومي.');
    }

    public function test_birth_date_must_match_the_national_id(): void
    {
        $this->actingAs($this->user)
            ->postJson("/api/families/{$this->family->id}/children", $this->childPayload(['birth_date' => '2014-03-16']))
            ->assertUnprocessable()
            ->assertJsonPath('errors.birth_date.0', 'تاريخ الميلاد المحدد لا يطابق الرقم القومي.');
    }

    public function test_marking_a_child_ineligible_requires_a_reason(): void
    {
        $this->actingAs($this->user)
            ->postJson("/api/families/{$this->family->id}/children", $this->childPayload(['status' => 'ineligible']))
            ->assertUnprocessable()
            ->assertJsonPath('errors.status_reason.0', 'سبب تغيير الحالة إلى غير مؤهل مطلوب.');

        $this->actingAs($this->user)
            ->postJson("/api/families/{$this->family->id}/children", $this->childPayload([
                'status' => 'ineligible',
                'status_reason' => 'تجاوزت سن الدراسة',
            ]))
            ->assertCreated();

        $child = $this->family->children()->latest('id')->firstOrFail();

        $this->assertSame('ineligible', $child->status->value);
        $this->assertNotNull($child->status_changed_at);
        $this->assertSame($this->user->id, $child->status_changed_by);
    }

    public function test_a_child_can_be_updated_and_marked_ineligible(): void
    {
        $child = Child::factory()->for($this->family)->create();

        $this->actingAs($this->user)->putJson("/api/children/{$child->id}", [
            'name' => 'أحمد',
            'national_id' => $child->national_id,
            'gender' => $child->gender->value,
            'education_stage' => $child->education_stage->value,
            'status' => 'ineligible',
            'status_reason' => 'ارتداد عن الدراسة',
            'birth_date' => $child->birth_date->toDateString(),
        ])->assertOk()->assertJsonPath('data.status', 'ineligible');

        $child->refresh();
        $this->assertNotNull($child->status_changed_at);
        $this->assertSame('ارتداد عن الدراسة', $child->status_reason);
    }

    public function test_a_child_update_without_a_reason_is_rejected(): void
    {
        $child = Child::factory()->for($this->family)->create();

        $this->actingAs($this->user)->putJson("/api/children/{$child->id}", [
            'name' => 'أحمد',
            'national_id' => $child->national_id,
            'gender' => $child->gender->value,
            'education_stage' => $child->education_stage->value,
            'status' => 'ineligible',
            'birth_date' => $child->birth_date->toDateString(),
        ])->assertUnprocessable()->assertJsonValidationErrors(['status_reason']);
    }

    public function test_arabic_digits_are_normalized_for_children(): void
    {
        $nationalId = $this->nationalIdFor('2013-11-20', 2);

        $this->actingAs($this->user)
            ->postJson("/api/families/{$this->family->id}/children", $this->childPayload([
                'national_id' => $this->toArabicDigits($nationalId),
                'birth_date' => '2013-11-20',
            ]))
            ->assertCreated();

        $this->assertDatabaseHas('children', ['national_id' => $nationalId]);
    }

    public function test_a_child_can_be_deleted(): void
    {
        $child = Child::factory()->for($this->family)->create();

        $this->actingAs($this->user)
            ->deleteJson("/api/children/{$child->id}")
            ->assertNoContent();

        $this->assertSoftDeleted('children', ['id' => $child->id]);
    }

    public function test_a_child_cannot_reference_another_family_certificate(): void
    {
        $otherFamily = Family::factory()->create();
        $certificate = $otherFamily->deathCertificates()->create([
            'father_name' => 'سعيد',
            'death_date' => '2020-01-01',
            'certificate_number' => '778899',
        ]);

        $this->actingAs($this->user)
            ->postJson("/api/families/{$this->family->id}/children", $this->childPayload([
                'death_certificate_id' => $certificate->id,
            ]))
            ->assertUnprocessable();
    }
}
