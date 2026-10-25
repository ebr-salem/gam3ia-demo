<?php

namespace Tests\Feature;

use App\Enums\EligibilityStatus;
use App\Enums\FamilyCondition;
use App\Enums\Program;
use App\Models\Child;
use App\Models\DeathCertificate;
use App\Models\Family;
use App\Models\User;
use App\Services\NationalIdParser;
use Database\Factories\ChildFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsTestNationalIds;
use Tests\TestCase;

class FamilyCrudTest extends TestCase
{
    use BuildsTestNationalIds;
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_replace_recursive([
            'program' => Program::OrphanSponsorship->value,
            'mother_name' => 'فاطمة أحمد',
            'national_id' => $this->nationalIdFor('1992-04-11'),
            'pension_amount' => '450',
            'family_condition' => FamilyCondition::Critical->value,
            'phone' => '01012345678',
            'is_guardian' => true,
            'status' => EligibilityStatus::Eligible->value,
            'children' => [],
            'death_certificates' => [],
        ], $overrides);
    }

    public function test_a_family_can_be_created_with_nested_children_and_certificates(): void
    {
        $user = User::factory()->create();
        $nationalId = $this->nationalIdFor('1992-04-11');

        $response = $this->actingAs($user)->postJson('/api/families', $this->payload([
            'national_id' => $nationalId,
            'children' => [[
                'name' => 'محمد',
                'national_id' => $this->nationalIdFor('2015-06-01', 1),
                'gender' => 'male',
                'education_stage' => 'primary',
                'status' => EligibilityStatus::Eligible->value,
                'birth_date' => '2015-06-01',
            ]],
            'death_certificates' => [[
                'father_name' => 'أحمد محمود',
                'death_date' => '2020-02-10',
                'certificate_number' => '12345',
            ]],
        ]));

        $response->assertCreated();

        $family = Family::query()->where('national_id', $nationalId)->firstOrFail();

        $this->assertSame(1, $family->children()->count());
        $this->assertSame(1, $family->deathCertificates()->count());
        $this->assertSame('1992-04-11', NationalIdParser::parse($family->national_id)['birth_date']);
    }

    public function test_arabic_digits_are_normalized_before_storing(): void
    {
        $user = User::factory()->create();
        $nationalId = $this->nationalIdFor('1990-01-05');

        $this->actingAs($user)->postJson('/api/families', $this->payload([
            'national_id' => $this->toArabicDigits($nationalId),
            'phone' => $this->toArabicDigits('01122334455'),
            'pension_amount' => $this->toArabicDigits('750'),
        ]))->assertCreated();

        $family = Family::query()->where('national_id', $nationalId)->firstOrFail();

        $this->assertSame('01122334455', $family->phone);
        $this->assertSame('750.00', (string) $family->pension_amount);
    }

    public function test_a_national_id_must_be_unique_across_families(): void
    {
        $user = User::factory()->create();
        Family::factory()->create(['national_id' => '29505141112325']);

        $response = $this->actingAs($user)->postJson('/api/families', $this->payload([
            'national_id' => '29505141112325',
        ]));

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['national_id']);
    }

    public function test_a_national_id_is_required_and_must_be_valid(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/api/families', $this->payload(['national_id' => null]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['national_id']);

        $this->actingAs($user)->postJson('/api/families', $this->payload(['national_id' => '12345']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['national_id']);
    }

    public function test_family_details_are_returned_with_children_and_certificates(): void
    {
        $user = User::factory()->create();
        $family = Family::factory()->create();
        $family->children()->save(ChildFactory::new()->for($family)->make());

        $this->actingAs($user)
            ->getJson("/api/families/{$family->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $family->id)
            ->assertJsonCount(1, 'data.children')
            ->assertJsonCount(0, 'data.death_certificates');
    }

    public function test_a_family_can_be_updated(): void
    {
        $user = User::factory()->create();
        $family = Family::factory()->create();

        $this->actingAs($user)->putJson("/api/families/{$family->id}", $this->payload([
            'national_id' => $family->national_id,
            'mother_name' => 'سارة عبدالله',
            'family_condition' => FamilyCondition::Normal->value,
        ]))->assertOk()->assertJsonPath('data.mother_name', 'سارة عبدالله');

        $this->assertSame(FamilyCondition::Normal, $family->fresh()->family_condition);
    }

    public function test_families_can_be_searched_with_arabic_digits(): void
    {
        $user = User::factory()->create();
        $nationalId = '29602101145678';
        Family::factory()->create(['national_id' => $nationalId, 'mother_name' => 'نادية سمير']);

        $this->actingAs($user)
            ->getJson('/api/families?search='.$this->toArabicDigits($nationalId))
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->actingAs($user)
            ->getJson('/api/families?search=نادية')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_families_can_be_filtered_by_program_status_and_condition(): void
    {
        $user = User::factory()->create();
        Family::factory()->orphanSponsorship()->count(2)->create([
            'status' => EligibilityStatus::Eligible,
            'family_condition' => FamilyCondition::Critical,
        ]);
        Family::factory()->familyAid()->create([
            'status' => EligibilityStatus::Ineligible,
            'family_condition' => FamilyCondition::Medium,
        ]);
        Family::factory()->familyAid()->create([
            'family_condition' => FamilyCondition::Normal,
            'status' => EligibilityStatus::Ineligible,
        ]);

        $this->actingAs($user)
            ->getJson('/api/families?program=orphan_sponsorship')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->actingAs($user)
            ->getJson('/api/families?status=ineligible')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->actingAs($user)
            ->getJson('/api/families?family_condition=C')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_only_an_admin_can_delete_a_family(): void
    {
        $operator = User::factory()->create();
        $family = Family::factory()->create();

        $this->actingAs($operator)->deleteJson("/api/families/{$family->id}")->assertForbidden();
        $this->assertNotSoftDeleted('families', ['id' => $family->id]);

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->deleteJson("/api/families/{$family->id}")->assertNoContent();
        $this->assertSoftDeleted('families', ['id' => $family->id]);
    }

    public function test_a_child_and_a_certificate_can_be_attached_to_a_family(): void
    {
        $user = User::factory()->create();
        $family = Family::factory()->create();

        $this->actingAs($user)->postJson("/api/families/{$family->id}/children", [
            'name' => 'خديجة',
            'national_id' => $this->nationalIdFor('2012-09-09', 2),
            'gender' => 'female',
            'education_stage' => 'preparatory',
            'status' => EligibilityStatus::Eligible->value,
            'birth_date' => '2012-09-09',
        ])->assertCreated();

        $this->actingAs($user)->postJson("/api/families/{$family->id}/death-certificates", [
            'father_name' => 'محمود عبده',
            'death_date' => '2019-07-01',
            'certificate_number' => '998877',
        ])->assertCreated();

        $this->assertSame(1, $family->children()->count());
        $this->assertSame(1, DeathCertificate::query()->where('family_id', $family->id)->count());
    }

    public function test_child_certificate_numbers_must_be_unique(): void
    {
        $user = User::factory()->create();
        $family = Family::factory()->create();
        $family->deathCertificates()->create([
            'father_name' => 'علي حسن',
            'death_date' => '2018-03-03',
            'certificate_number' => '555',
        ]);

        $this->actingAs($user)->postJson('/api/families', $this->payload([
            'death_certificates' => [[
                'father_name' => 'حسن علي',
                'death_date' => '2017-01-01',
                'certificate_number' => '555',
            ]],
        ]))->assertUnprocessable()->assertJsonValidationErrors(['death_certificates.0.certificate_number']);
    }

    public function test_a_child_belongs_to_its_family_when_deleted(): void
    {
        $user = User::factory()->create();
        $family = Family::factory()->create();
        Child::factory()->for($family)->create();

        $child = $family->children()->firstOrFail();

        $this->actingAs($user)->deleteJson("/api/children/{$child->id}")->assertNoContent();
        $this->assertNull(Child::query()->find($child->id));
    }
}
