<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Exploitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_responsable_can_export_all_tenant_audit_rows_not_only_current_page()
    {
        $farm = Exploitation::factory()->create();
        $otherFarm = Exploitation::factory()->create();
        $manager = User::factory()->create(['exploitation_id' => $farm->id, 'role' => 'responsable']);
        $otherManager = User::factory()->create(['exploitation_id' => $otherFarm->id, 'role' => 'responsable']);

        for ($i = 1; $i <= 35; $i++) {
            AuditLog::create([
                'user_id' => $manager->id,
                'exploitation_id' => $farm->id,
                'event' => 'Événement export '.$i,
                'route_name' => 'operations.test',
                'method' => 'POST',
                'subject_type' => 'Bassin',
                'subject_id' => (string) $i,
                'ip_address' => '192.0.2.1',
                'created_at' => now()->addSeconds($i),
            ]);
        }
        AuditLog::create([
            'user_id' => $otherManager->id,
            'exploitation_id' => $otherFarm->id,
            'event' => 'Donnée privée autre exploitation',
            'route_name' => 'operations.secret',
            'method' => 'POST',
            'created_at' => now(),
        ]);

        $response = $this->actingAs($manager)->get(route('audit.export'));
        $response->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('attachment;', $response->baseResponse->headers->get('content-disposition'));

        ob_start();
        $response->baseResponse->sendContent();
        $csv = ob_get_clean();

        $this->assertStringContainsString('Événement export 1', $csv);
        $this->assertStringContainsString('Événement export 35', $csv);
        $this->assertStringNotContainsString('Donnée privée autre exploitation', $csv);
        $this->assertCount(36, preg_split('/\r\n|\n|\r/', trim($csv)));
    }

    public function test_export_applies_search_and_date_filters_from_journal()
    {
        $farm = Exploitation::factory()->create();
        $manager = User::factory()->create(['exploitation_id' => $farm->id, 'role' => 'responsable']);
        AuditLog::create([
            'user_id' => $manager->id, 'exploitation_id' => $farm->id,
            'event' => 'Bassin créé', 'route_name' => 'operations.bassins.store', 'method' => 'POST',
            'created_at' => now()->startOfDay()->addHour(),
        ]);
        AuditLog::create([
            'user_id' => $manager->id, 'exploitation_id' => $farm->id,
            'event' => 'Campagne créée', 'route_name' => 'operations.campagnes.store', 'method' => 'POST',
            'created_at' => now()->subDays(3),
        ]);

        $response = $this->actingAs($manager)->get(route('audit.export', [
            'q' => 'Bassin', 'du' => now()->toDateString(), 'au' => now()->toDateString(),
        ]));
        $response->assertOk();
        ob_start();
        $response->baseResponse->sendContent();
        $csv = ob_get_clean();

        $this->assertStringContainsString('Bassin créé', $csv);
        $this->assertStringNotContainsString('Campagne créée', $csv);
    }
}
