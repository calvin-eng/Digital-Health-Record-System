<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Child;
use App\Models\ChildGrowthRecord;
use App\Models\ChildVitaminRecord;
use App\Models\ChildDewormingRecord;
use App\Models\Patient;
use App\Models\User;
use App\Models\Vaccination;
use App\Services\ChildHealthSummaryService;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ChildHealthSummaryTest extends TestCase
{
    use RefreshDatabase;

    // ─── Service Tests ────────────────────────────────────

    public function test_vaccination_completion_percent_is_0_when_no_doses_given(): void
    {
        $child = $this->makeChild(['dob' => now()->subMonths(24)]);
        $child->load(['vaccinations', 'childGrowthRecords', 'childVitaminRecords', 'childDewormingRecords']);

        $result = $this->service()->forChild($child);

        $this->assertSame(0, $result['vaccinations']['completion_percent']);
        $this->assertSame(0, $result['vaccinations']['total_doses_given']);
        $this->assertGreaterThan(0, $result['vaccinations']['total_doses_expected']);
    }

    public function test_vaccination_completion_percent_is_correct_for_partial_doses(): void
    {
        $child = $this->makeChild(['dob' => now()->subMonths(24)]);
        Vaccination::factory()->create(['child_id' => $child->id, 'vaccine_name' => 'BCG']);
        Vaccination::factory()->create(['child_id' => $child->id, 'vaccine_name' => 'OPV1']);
        Vaccination::factory()->create(['child_id' => $child->id, 'vaccine_name' => 'OPV2']);
        $child->load(['vaccinations', 'childGrowthRecords', 'childVitaminRecords', 'childDewormingRecords']);

        $result = $this->service()->forChild($child);

        $this->assertSame(3, $result['vaccinations']['total_doses_given']);
        $this->assertSame(16, $result['vaccinations']['total_doses_expected']);
        $this->assertSame((int) round(3 / 16 * 100), $result['vaccinations']['completion_percent']);
    }

    public function test_vaccination_completion_percent_is_100_when_all_doses_given(): void
    {
        $child = $this->makeChild(['dob' => now()->subMonths(24)]);
        $vaccines = ['BCG', 'OPV1', 'OPV2', 'OPV3', 'OPV4', 'IPV',
                      'DTP-HepB-Hib 1', 'DTP-HepB-Hib 2', 'DTP-HepB-Hib 3',
                      'PCV13 1', 'PCV13 2', 'PCV13 3',
                      'Rotarix 1', 'Rotarix 2',
                      'MR 1', 'MR 2'];
        foreach ($vaccines as $v) {
            Vaccination::factory()->create(['child_id' => $child->id, 'vaccine_name' => $v]);
        }
        $child->load(['vaccinations', 'childGrowthRecords', 'childVitaminRecords', 'childDewormingRecords']);

        $result = $this->service()->forChild($child);

        $this->assertSame(100, $result['vaccinations']['completion_percent']);
        $this->assertSame(16, $result['vaccinations']['total_doses_given']);
    }

    public function test_vitamin_A_milestones_only_count_milestones_child_has_reached(): void
    {
        $child = $this->makeChild(['dob' => now()->subMonths(10)]);
        $child->load(['vaccinations', 'childGrowthRecords', 'childVitaminRecords', 'childDewormingRecords']);

        $result = $this->service()->forChild($child);

        $this->assertSame(1, $result['vitamin_a']['milestones_due']);
        $this->assertSame(0, $result['vitamin_a']['milestones_completed']);
        $this->assertSame(0, $result['vitamin_a']['completion_percent']);

        ChildVitaminRecord::factory()->create([
            'child_id' => $child->id,
            'month_milestone' => 6,
        ]);
        $child->load(['vaccinations', 'childGrowthRecords', 'childVitaminRecords', 'childDewormingRecords']);
        $result = $this->service()->forChild($child);

        $this->assertSame(1, $result['vitamin_a']['milestones_completed']);
        $this->assertSame(100, $result['vitamin_a']['completion_percent']);
    }

    public function test_deworming_completion_ignores_future_milestones(): void
    {
        $child = $this->makeChild(['dob' => now()->subMonths(15)]);
        $child->load(['vaccinations', 'childGrowthRecords', 'childVitaminRecords', 'childDewormingRecords']);

        $result = $this->service()->forChild($child);

        $this->assertSame(1, $result['deworming']['milestones_due']);
        $this->assertSame(0, $result['deworming']['milestones_completed']);
        $this->assertSame(0, $result['deworming']['completion_percent']);

        ChildDewormingRecord::factory()->create([
            'child_id' => $child->id,
            'month_milestone' => 12,
        ]);
        $child->load(['vaccinations', 'childGrowthRecords', 'childVitaminRecords', 'childDewormingRecords']);
        $result = $this->service()->forChild($child);

        $this->assertSame(1, $result['deworming']['milestones_completed']);
        $this->assertSame(100, $result['deworming']['completion_percent']);
    }

    public function test_growth_status_returns_latest_visit_status(): void
    {
        $child = $this->makeChild();
        ChildGrowthRecord::factory()->create([
            'child_id' => $child->id,
            'visit_date' => now()->subMonths(3)->format('Y-m-d'),
            'growth_status' => 'mbaya',
        ]);
        ChildGrowthRecord::factory()->create([
            'child_id' => $child->id,
            'visit_date' => now()->subMonth()->format('Y-m-d'),
            'growth_status' => 'nzuri',
        ]);
        $child->load(['vaccinations', 'childGrowthRecords', 'childVitaminRecords', 'childDewormingRecords']);

        $result = $this->service()->forChild($child);

        $this->assertSame('nzuri', $result['growth']['current_status']);
        $this->assertSame('nzuri', $result['growth']['latest_visit']['status']);
        $this->assertSame(2, $result['growth']['total_visits']);
    }

    public function test_growth_returns_weight_and_return_date(): void
    {
        $child = $this->makeChild();
        ChildGrowthRecord::factory()->create([
            'child_id'    => $child->id,
            'visit_date'  => now()->subMonth()->format('Y-m-d'),
            'weight_kg'   => 8.75,
            'return_date' => now()->addMonth()->format('Y-m-d'),
            'growth_status' => 'nzuri',
        ]);
        $child->load(['vaccinations', 'childGrowthRecords', 'childVitaminRecords', 'childDewormingRecords']);

        $result = $this->service()->forChild($child);

        $this->assertSame(8.75, $result['growth']['latest_visit']['weight']);
        $this->assertSame(8.75, $result['growth']['latest_visit']['weight_kg']);
        $this->assertNotNull($result['growth']['latest_visit']['return_date']);
        $this->assertSame(8.75, $result['growth']['weight_trend'][0]['weight_kg']);
        $this->assertNotNull($result['growth']['weight_trend'][0]['return_date']);
    }

    public function test_overall_percent_is_weighted_average(): void
    {
        $child = $this->makeChild(['dob' => now()->subMonths(54)]);

        $vaccines = ['BCG', 'OPV1', 'OPV2', 'OPV3', 'OPV4', 'IPV',
                      'DTP-HepB-Hib 1', 'DTP-HepB-Hib 2', 'DTP-HepB-Hib 3',
                      'PCV13 1', 'PCV13 2', 'PCV13 3',
                      'Rotarix 1', 'Rotarix 2',
                      'MR 1', 'MR 2'];
        foreach ($vaccines as $v) {
            Vaccination::factory()->create(['child_id' => $child->id, 'vaccine_name' => $v]);
        }

        foreach ([6, 12, 18, 24, 30, 36, 42, 48, 54] as $m) {
            ChildVitaminRecord::factory()->create(['child_id' => $child->id, 'month_milestone' => $m]);
        }

        foreach ([12, 18, 24, 30, 36, 42, 48, 54] as $m) {
            ChildDewormingRecord::factory()->create(['child_id' => $child->id, 'month_milestone' => $m]);
        }

        ChildGrowthRecord::factory()->create(['child_id' => $child->id, 'growth_status' => 'nzuri']);

        $child->load(['vaccinations', 'childGrowthRecords', 'childVitaminRecords', 'childDewormingRecords']);
        $result = $this->service()->forChild($child);

        // All 4 categories applicable and complete → full weighted average (100).
        $this->assertSame(100, $result['vitamin_a']['completion_percent']);
        $this->assertSame(100, $result['deworming']['completion_percent']);
        $this->assertSame(100, $result['vaccinations']['completion_percent']);
        $this->assertSame(100, $result['growth']['completion_percent']);
        $this->assertSame(100, $result['overall_completion_percent']);
        $this->assertSame('green', $result['card_color']);
    }

    public function test_overall_percent_is_0_for_newborn_with_no_care_recorded(): void
    {
        $child = $this->makeChild(['dob' => now()]);
        $child->load(['vaccinations', 'childGrowthRecords', 'childVitaminRecords', 'childDewormingRecords']);

        $result = $this->service()->forChild($child);

        // Vit A / Deworming not yet due — nothing recorded, so they report 0
        // (genuine zero-of-N/A, not a fabricated 100) and are excluded from the
        // overall average. Only vaccinations + growth apply; both score 0.
        $this->assertSame(0, $result['vitamin_a']['milestones_due']);
        $this->assertSame(0, $result['deworming']['milestones_due']);
        $this->assertSame(0, $result['vitamin_a']['completion_percent']);
        $this->assertSame(0, $result['deworming']['completion_percent']);
        $this->assertSame(0, $result['vaccinations']['completion_percent']);
        $this->assertSame(0, $result['growth']['completion_percent']);
        $this->assertSame(0, $result['overall_completion_percent']);

        // A brand-new child with a clean record must NOT be treated as schedule-complete.
        $this->assertFalse($this->service()->scheduleIsComplete($child));
    }

    public function test_overall_percent_renormalizes_when_only_vax_and_growth_applicable(): void
    {
        // Age 3 months: birth (+ possibly early) vaccines and growth apply;
        // Vitamin A (from 6 mo) and Deworming (from 12 mo) do not.
        $child = $this->makeChild(['dob' => now()->subMonths(3)]);
        Vaccination::factory()->create(['child_id' => $child->id, 'vaccine_name' => 'BCG']);
        ChildGrowthRecord::factory()->create(['child_id' => $child->id, 'growth_status' => 'nzuri']);
        $child->load(['vaccinations', 'childGrowthRecords', 'childVitaminRecords', 'childDewormingRecords']);

        $result = $this->service()->forChild($child);

        $this->assertSame(0, $result['vitamin_a']['milestones_due']);
        $this->assertSame(0, $result['deworming']['milestones_due']);
        $this->assertSame(0, $result['vitamin_a']['completion_percent']);
        $this->assertSame(0, $result['deworming']['completion_percent']);

        $vaxPct = $result['vaccinations']['completion_percent'];
        $growthPct = $result['growth']['completion_percent'];
        $this->assertSame(100, $growthPct);

        // Only weights 35 (vax) + 35 (growth) → renormalize over 70.
        $expected = (int) round(($vaxPct * 35 + $growthPct * 35) / 70);
        $this->assertSame($expected, $result['overall_completion_percent']);
        // Must not include the free 15+15 from N/A vit/deworming.
        $withNaInflation = (int) round(($vaxPct * 35 + 100 * 15 + 100 * 15 + $growthPct * 35) / 100);
        $this->assertNotSame($withNaInflation, $result['overall_completion_percent']);
    }

    public function test_overall_percent_uses_all_four_weights_when_fully_applicable(): void
    {
        // Past first deworming milestone so all 4 categories apply.
        $child = $this->makeChild(['dob' => now()->subMonths(14)]);
        $child->load(['vaccinations', 'childGrowthRecords', 'childVitaminRecords', 'childDewormingRecords']);

        $result = $this->service()->forChild($child);

        $this->assertGreaterThan(0, $result['vitamin_a']['milestones_due']);
        $this->assertGreaterThan(0, $result['deworming']['milestones_due']);

        $vaxPct = $result['vaccinations']['completion_percent'];
        $vitPct = $result['vitamin_a']['completion_percent'];
        $dewPct = $result['deworming']['completion_percent'];
        $growthPct = $result['growth']['completion_percent'];

        $expected = (int) round(($vaxPct * 35 + $vitPct * 15 + $dewPct * 15 + $growthPct * 35) / 100);
        $this->assertSame($expected, $result['overall_completion_percent']);
    }

    // ─── Web Route Tests ──────────────────────────────────

    private function loginAs($user): void
    {
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
    }

    public function test_rch_can_view_child_show_page(): void
    {
        $rch = $this->createRchUser();
        $child = $this->makeChild();

        $this->loginAs($rch);
        $response = $this->call('GET', route('rch.children.show', [$child->id]));

        $this->assertSame(200, $response->getStatusCode());
    }

    public function test_parent_can_view_own_child_card(): void
    {
        $parent = $this->createParentUser();
        $child = Child::factory()->create(['patient_id' => $parent->patient->id]);

        $this->loginAs($parent);
        $response = $this->call('GET', route('parent.child.card', [$child->id]));

        $this->assertSame(200, $response->getStatusCode());
    }

    public function test_parent_gets_403_for_another_parent_child_card(): void
    {
        $parent = $this->createParentUser();
        $otherChild = $this->makeChild();

        $this->loginAs($parent);
        $response = $this->call('GET', route('parent.child.card', [$otherChild->id]));

        $this->assertSame(403, $response->getStatusCode());
    }

    public function test_parent_pdf_summary_route_removed(): void
    {
        $parent = $this->createParentUser();
        $child = Child::factory()->create(['patient_id' => $parent->patient->id]);

        $this->loginAs($parent);
        $response = $this->call('GET', "/parent/children/{$child->id}/pdf/summary");

        $this->assertSame(404, $response->getStatusCode());
    }

    public function test_parent_pdf_vaccination_route_removed(): void
    {
        $parent = $this->createParentUser();
        $child = Child::factory()->create(['patient_id' => $parent->patient->id]);

        $this->loginAs($parent);
        $response = $this->call('GET', "/parent/children/{$child->id}/pdf/vaccinations");

        $this->assertSame(404, $response->getStatusCode());
    }

    public function test_parent_pdf_growth_route_removed(): void
    {
        $parent = $this->createParentUser();
        $child = Child::factory()->create(['patient_id' => $parent->patient->id]);

        $this->loginAs($parent);
        $response = $this->call('GET', "/parent/children/{$child->id}/pdf/growth");

        $this->assertSame(404, $response->getStatusCode());
    }

    // ─── API Tests ────────────────────────────────────────

    public function test_api_health_summary_returns_correct_json(): void
    {
        $parent = $this->createParentUser();
        $child = Child::factory()->create(['patient_id' => $parent->patient->id]);

        $token = $parent->createToken('test-token')->plainTextToken;
        $response = $this->call('GET', "/api/children/{$child->id}/health-summary", [], [], [], ['HTTP_Authorization' => 'Bearer ' . $token]);

        $this->assertSame(200, $response->getStatusCode());
        $content = json_decode($response->getContent(), true);
        $this->assertArrayHasKey('child', $content);
        $this->assertArrayHasKey('summary', $content);
        $this->assertArrayHasKey('overall_completion_percent', $content['summary']);
    }

    public function test_api_pdf_summary_route_removed(): void
    {
        $parent = $this->createParentUser();
        $child = Child::factory()->create(['patient_id' => $parent->patient->id]);

        $token = $parent->createToken('test-token')->plainTextToken;
        $response = $this->call('GET', "/api/children/{$child->id}/pdf/summary", [], [], [], ['HTTP_Authorization' => 'Bearer ' . $token]);

        $this->assertSame(404, $response->getStatusCode());
    }

    public function test_api_pdf_vaccinations_route_removed(): void
    {
        $parent = $this->createParentUser();
        $child = Child::factory()->create(['patient_id' => $parent->patient->id]);

        $token = $parent->createToken('test-token')->plainTextToken;
        $response = $this->call('GET', "/api/children/{$child->id}/pdf/vaccinations", [], [], [], ['HTTP_Authorization' => 'Bearer ' . $token]);

        $this->assertSame(404, $response->getStatusCode());
    }

    public function test_api_pdf_growth_route_removed(): void
    {
        $parent = $this->createParentUser();
        $child = Child::factory()->create(['patient_id' => $parent->patient->id]);

        $token = $parent->createToken('test-token')->plainTextToken;
        $response = $this->call('GET', "/api/children/{$child->id}/pdf/growth", [], [], [], ['HTTP_Authorization' => 'Bearer ' . $token]);

        $this->assertSame(404, $response->getStatusCode());
    }

    public function test_api_health_summary_returns_403_for_unauthorized_parent(): void
    {
        $parent = $this->createParentUser();
        $otherChild = $this->makeChild();

        $token = $parent->createToken('test-token')->plainTextToken;
        $response = $this->call('GET', "/api/children/{$otherChild->id}/health-summary", [], [], [], ['HTTP_Authorization' => 'Bearer ' . $token]);

        $this->assertSame(403, $response->getStatusCode());
    }

    // ─── Helpers ──────────────────────────────────────────

    private function createRchUser(): User
    {
        return User::factory()->create(['role' => 'rch']);
    }

    private function createParentUser(): User
    {
        $user = User::factory()->create(['role' => 'parent']);
        Patient::factory()->create(['user_id' => $user->id]);
        return $user;
    }

    private function makeChild(array $attrs = []): Child
    {
        $patient = Patient::factory()->create();
        return Child::factory()->create(array_merge(['patient_id' => $patient->id], $attrs));
    }

    private function service(): ChildHealthSummaryService
    {
        return app(ChildHealthSummaryService::class);
    }

    private function actingAsSanctum($user): array
    {
        $token = $user->createToken('test-token')->plainTextToken;
        return ['HTTP_Authorization' => 'Bearer ' . $token];
    }
}
