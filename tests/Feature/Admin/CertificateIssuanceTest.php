<?php

namespace Tests\Feature\Admin;

use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\IssuedDocument;
use App\Models\JobOpening;
use Tests\Feature\Models\PostgresFeatureTestCase;

class CertificateIssuanceTest extends PostgresFeatureTestCase
{
    public function test_admin_can_issue_certificate_immediately_with_auto_filled_division(): void
    {
        $admin = $this->userWithRole('admin');
        $admin->forceFill(['status' => 'active'])->save();
        $applicant = $this->userWithRole('magang');
        $applicant->forceFill(['status' => 'active'])->save();
        $applicant->profile()->create([
            'full_name' => 'Budi Santoso',
        ]);

        $jobOpening = JobOpening::create([
            'created_by' => $admin->id,
            'title' => 'Staff Marketing',
            'type' => 'magang',
            'description' => 'Program magang divisi marketing.',
            'is_active' => true,
        ]);

        $application = Application::create([
            'applicant_id' => $applicant->id,
            'job_opening_id' => $jobOpening->id,
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        $application->accept($admin, 'Diterima magang.');
        $placement = $application->internPlacement()->firstOrFail();

        $this->assertSame('Staff Marketing', $placement->division);

        $this->actingAs($admin)
            ->get(route('admin.sertifikat.index'))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('Staff Marketing');

        $this->actingAs($admin)
            ->post(route('admin.sertifikat.store'), [
                'placement_id' => $placement->id,
                'issue_now' => '1',
            ])
            ->assertRedirect(route('admin.sertifikat.index'))
            ->assertSessionHas('success');

        $certificate = IssuedDocument::query()
            ->where('placement_id', $placement->id)
            ->where('type', 'sertifikat')
            ->firstOrFail();

        $this->assertSame('issued', $certificate->status);
        $this->assertNotNull($certificate->doc_number);
        $this->assertNotNull($certificate->issued_at);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'category' => 'document',
            'action' => 'certificate_issued',
            'entity_type' => 'issued_documents',
            'entity_id' => $certificate->id,
        ]);
    }

    public function test_admin_can_create_certificate_draft_and_issue_later(): void
    {
        $admin = $this->userWithRole('admin');
        $admin->forceFill(['status' => 'active'])->save();
        $applicant = $this->userWithRole('magang');
        $applicant->forceFill(['status' => 'active'])->save();

        $jobOpening = JobOpening::create([
            'created_by' => $admin->id,
            'title' => 'Staff Marketing',
            'type' => 'magang',
            'description' => 'Program magang divisi marketing.',
            'is_active' => true,
        ]);

        $application = Application::create([
            'applicant_id' => $applicant->id,
            'job_opening_id' => $jobOpening->id,
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        $application->accept($admin);
        $placement = $application->internPlacement()->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.sertifikat.store'), [
                'placement_id' => $placement->id,
            ])
            ->assertRedirect(route('admin.sertifikat.index'));

        $certificate = IssuedDocument::query()
            ->where('placement_id', $placement->id)
            ->where('type', 'sertifikat')
            ->firstOrFail();

        $this->assertSame('requested', $certificate->status);
        $this->assertSame(1, ActivityLog::query()
            ->where('category', 'document')
            ->where('action', 'certificate_requested')
            ->where('entity_id', $certificate->id)
            ->count());

        $this->actingAs($admin)
            ->post(route('admin.sertifikat.issue', $certificate))
            ->assertRedirect()
            ->assertSessionHas('success');

        $certificate->refresh();
        $this->assertSame('issued', $certificate->status);
        $this->assertNotNull($certificate->doc_number);
        $this->assertSame(1, ActivityLog::query()
            ->where('category', 'document')
            ->where('action', 'certificate_issued')
            ->where('entity_id', $certificate->id)
            ->count());
    }
}
