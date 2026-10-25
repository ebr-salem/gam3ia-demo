<?php

namespace Tests\Unit;

use App\Enums\FamilyCondition;
use App\Models\Family;
use App\Models\Setting;
use App\Services\DisbursementCalculator;
use Database\Factories\ChildFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DisbursementCalculatorTest extends TestCase
{
    use RefreshDatabase;

    private DisbursementCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->calculator = app(DisbursementCalculator::class);

        Setting::setValues([
            'child_sponsorship_amount' => '350',
            'family_aid_amount_a' => '1500',
            'family_aid_amount_b' => '1000',
            'family_aid_amount_c' => '700',
        ]);
    }

    public function test_counts_only_eligible_children_and_adds_the_condition_amount(): void
    {
        $family = Family::factory()->create(['family_condition' => FamilyCondition::Critical]);
        $family->children()->saveMany([
            ChildFactory::new()->for($family)->make(),
            ChildFactory::new()->for($family)->make(),
            ChildFactory::new()->for($family)->ineligible()->make(),
        ]);

        $result = $this->calculator->calculate($family);

        $this->assertSame(2, $result['children_count']);
        $this->assertSame('2200.00', $result['amount']);
    }

    public function test_returns_only_the_condition_amount_when_there_are_no_children(): void
    {
        $family = Family::factory()->create(['family_condition' => FamilyCondition::Medium]);

        $result = $this->calculator->calculate($family);

        $this->assertSame(0, $result['children_count']);
        $this->assertSame('1000.00', $result['amount']);
    }

    public function test_uses_the_normal_condition_amount(): void
    {
        $family = Family::factory()->create(['family_condition' => FamilyCondition::Normal]);
        $family->children()->save(ChildFactory::new()->for($family)->make());

        $result = $this->calculator->calculate($family);

        $this->assertSame(1, $result['children_count']);
        $this->assertSame('1050.00', $result['amount']);
    }
}
