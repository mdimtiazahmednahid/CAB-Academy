<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Course;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CertificateFontAndVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_save_preferred_certificate_fonts_and_certificate_renders_them(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create([
            'role' => 'student',
            'name' => 'MD IMTIAZ AHMED NOMAN CHOWDHURY',
        ]);
        $course = Course::create([
            'instructor_id' => $admin->id,
            'title' => 'Executive Trade & L/C Operations',
            'slug' => 'executive-trade-lc-operations',
            'description' => 'Comprehensive executive program.',
            'price' => 0,
            'is_free' => true,
            'duration' => '6 Weeks (24 Hours)',
            'certificate_enabled' => true,
            'is_published' => true,
        ]);

        $response = $this->actingAs($admin)->post(route('admin.certificates.settings.update'), [
            'certificate_institution_name' => 'ACADEMY OF COMMERCIAL & SUPPLY CHAIN-ACS',
            'certificate_title' => 'CERTIFICATE OF PARTICIPATION',
            'certificate_subtitle' => 'OF EXECUTIVE HONORS',
            'certificate_conferment_text' => 'This certificate is presented to',
            'certificate_completion_text' => 'Successfully completed the executive mastery cohort.',
            'certificate_primary_signatory_name' => 'Saidur Rahman',
            'certificate_primary_signatory_title' => 'ACS GOVERNING BODY',
            'certificate_template' => 'acs_signature',
            'certificate_title_font' => 'Playfair Display',
            'certificate_recipient_font' => 'Great Vibes',
            'certificate_course_font' => 'Montserrat',
            'certificate_body_font' => 'Lora',
            'certificate_meta_font_size' => 10,
            'certificate_seal_font_size' => 18,
            'certificate_sidebar_color' => '#102a5c',
            'certificate_accent_color' => '#AF804F',
            'certificate_recipient_color' => '#410200',
            'certificate_title_color' => '#111827',
            'certificate_body_color' => '#334155',
            'certificate_course_color' => '#0a2540',
            'certificate_logo_width' => 38,
            'certificate_meta_left' => 6.5,
            'certificate_seal_size' => 16.5,
            'certificate_meta_color' => '#15803d',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertSame('Playfair Display', Setting::getVal('certificate_title_font'));
        $this->assertSame('Great Vibes', Setting::getVal('certificate_recipient_font'));
        $this->assertSame('Montserrat', Setting::getVal('certificate_course_font'));
        $this->assertSame('Lora', Setting::getVal('certificate_body_font'));
        $this->assertSame('OF EXECUTIVE HONORS', Setting::getVal('certificate_subtitle'));
        $this->assertSame('10', Setting::getVal('certificate_meta_font_size'));
        $this->assertSame('18', Setting::getVal('certificate_seal_font_size'));
        $this->assertSame('#102a5c', Setting::getVal('certificate_sidebar_color'));
        $this->assertSame('#AF804F', Setting::getVal('certificate_accent_color'));
        $this->assertSame('#410200', Setting::getVal('certificate_recipient_color'));
        $this->assertSame('#111827', Setting::getVal('certificate_title_color'));
        $this->assertSame('#334155', Setting::getVal('certificate_body_color'));
        $this->assertSame('#0a2540', Setting::getVal('certificate_course_color'));
        $this->assertSame('38', Setting::getVal('certificate_logo_width'));
        $this->assertSame('6.5', Setting::getVal('certificate_meta_left'));
        $this->assertSame('16.5', Setting::getVal('certificate_seal_size'));
        $this->assertSame('#15803d', Setting::getVal('certificate_meta_color'));

        $certResponse = $this->actingAs($admin)->get(route('courses.certificate', [
            'course' => $course->id,
            'as_user' => $student->id,
        ]));

        $certResponse->assertOk();
        $certResponse->assertSee('Playfair Display', false);
        $certResponse->assertSee('Great Vibes', false);
        $certResponse->assertSee('Montserrat', false);
        $certResponse->assertSee('Lora', false);
        $certResponse->assertSee('OF EXECUTIVE HONORS');
        $certResponse->assertSee('Successfully completed the executive mastery cohort.');
        $certResponse->assertSee('#102a5c', false);
        $certResponse->assertSee('#AF804F', false);
        $certResponse->assertSee('#410200', false);
        $certResponse->assertSee('#111827', false);
        $certResponse->assertSee('#334155', false);
        $certResponse->assertSee('#0a2540', false);
        $certResponse->assertSee('images/logo.png', false);
        $certResponse->assertSee('width: 38%', false);
        $certResponse->assertSee('left: 6.5%', false);
        $certResponse->assertSee('width: 16.5cqw', false);
        $certResponse->assertSee('#15803d', false);
        $certResponse->assertSee('fitCertRecipientNames', false);
        $certResponse->assertSee('acsSigSealTop', false);
        $certResponse->assertSee($student->name);

        // Verify another enrolled student also receives the updated font settings immediately
        $student->enrolledCourses()->attach($course->id);
        $studentResponse = $this->actingAs($student)->get(route('courses.certificate', $course));
        $studentResponse->assertOk();
        $studentResponse->assertSee('Playfair Display', false);
        $studentResponse->assertSee('Great Vibes', false);
        $studentResponse->assertSee('Montserrat', false);
        $studentResponse->assertSee('Lora', false);
    }

    public function test_certificate_verification_page_displays_course_duration(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'student']);
        $course = Course::create([
            'instructor_id' => $admin->id,
            'title' => 'INCOTERMS 2020 Masterclass',
            'slug' => 'incoterms-2020-masterclass',
            'description' => 'Global trade terms.',
            'price' => 0,
            'is_free' => true,
            'duration' => '4 Weeks Live Cohort',
            'is_published' => true,
        ]);

        $certificate = Certificate::generateFor($student, $course);

        $response = $this->get(route('certificate.verify', $certificate->certificate_number));

        $response->assertOk();
        $response->assertSee('Course Duration');
        $response->assertSee('4 Weeks Live Cohort');
        $response->assertSee($certificate->certificate_number);
    }

    public function test_admin_can_toggle_signature_mode_and_save_drag_layout_offsets(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'student']);
        $course = Course::create([
            'instructor_id' => $admin->id,
            'title' => 'Global Freight Forwarding',
            'slug' => 'global-freight-forwarding',
            'description' => 'Logistics mastery.',
            'price' => 0,
            'is_free' => true,
            'certificate_enabled' => true,
            'is_published' => true,
        ]);
        $student->enrolledCourses()->attach($course->id);

        // Default auto signature mode renders single-line unbroken cursive signature + Edit Layout button for admin
        $defaultAdminRes = $this->actingAs($admin)->get(route('courses.certificate', [
            'course' => $course->id,
            'as_user' => $student->id,
            'template' => 'classic_navy',
        ]));
        $defaultAdminRes->assertOk();
        $defaultAdminRes->assertSee('acs-cert-sig-name', false);
        $defaultAdminRes->assertSee('whitespace-nowrap', false);
        $defaultAdminRes->assertSee('acsEditLayoutBtn', false);

        // Student does not see Edit Layout button
        $studentRes = $this->actingAs($student)->get(route('courses.certificate', ['course' => $course->id, 'template' => 'classic_navy']));
        $studentRes->assertOk();
        $studentRes->assertDontSee('acsEditLayoutBtn', false);

        // Save drag-and-drop layout offsets + scale via AJAX endpoint
        $layoutRes = $this->actingAs($admin)->postJson(route('admin.certificates.layout.save'), [
            'template' => 'classic_navy',
            'offsets' => [
                'logo' => ['x' => 2.5, 'y' => -1.75, 's' => 1.25],
            ],
        ]);
        $layoutRes->assertOk()->assertJsonPath('status', 'ok');

        $updatedRes = $this->actingAs($student)->get(route('courses.certificate', ['course' => $course->id, 'template' => 'classic_navy']));
        $updatedRes->assertOk();
        $updatedRes->assertSee('translate(2.5cqw, -1.75cqw) scale(1.25)', false);
        $updatedRes->assertSee('grid-template-columns: 23% 29% 18% 30%', false);
        $updatedRes->assertSee('images/cert-official/bg-blue.jpg', false);
        $updatedRes->assertSee('images/cert-official/acs-logo-circle.png', false);

        // Switch signature mode to upload
        $this->actingAs($admin)->post(route('admin.certificates.settings.update'), [
            'certificate_institution_name' => 'ACS Academy',
            'certificate_title' => 'CERTIFICATE',
            'certificate_conferment_text' => 'Presented to',
            'certificate_completion_text' => 'Completed.',
            'certificate_primary_signatory_name' => 'Saidur Rahman',
            'certificate_primary_signatory_title' => 'ACS GOVERNING BODY',
            'certificate_template' => 'classic_navy',
            'certificate_signature_mode' => 'upload',
        ])->assertRedirect();

        $uploadRes = $this->actingAs($student)->get(route('courses.certificate', ['course' => $course->id, 'template' => 'classic_navy']));
        $uploadRes->assertOk();
        $uploadRes->assertSee('sig-governing.svg', false);
        $uploadRes->assertDontSee('class="acs-cert-sig-name', false);
        $uploadRes->assertSee('ACS EXECUTIVE GOVORNING');
        $uploadRes->assertDontSee('>Saidur Rahman<', false);
    }

    public function test_admin_can_issue_and_notify_all_students_without_course_completion(): void
    {
        \Illuminate\Support\Facades\Notification::fake();

        $admin = User::factory()->create(['role' => 'admin']);
        $enrolledStudent = User::factory()->create(['role' => 'student']);
        $paidStudent = User::factory()->create(['role' => 'student']);
        $course = Course::create([
            'instructor_id' => $admin->id,
            'title' => 'Supply Chain Risk Mastery',
            'slug' => 'supply-chain-risk-mastery',
            'description' => 'Executive cohort.',
            'price' => 5000,
            'is_free' => false,
            'certificate_enabled' => false,
            'is_published' => true,
        ]);

        $enrolledStudent->enrolledCourses()->attach($course->id);
        \App\Models\Payment::create([
            'user_id' => $paidStudent->id,
            'course_id' => $course->id,
            'amount' => 5000,
            'payment_method' => 'bkash',
            'sender_number' => '01700000000',
            'transaction_id' => 'TRX-CERT-ALL-1',
            'status' => 'verified',
        ]);

        // Course admin page shows both Release toggle and explicit Issue & Notify All button
        $courseShowRes = $this->actingAs($admin)->get(route('admin.courses.show', $course));
        $courseShowRes->assertOk();
        $courseShowRes->assertSee('Certificates Locked (Click to Release)');
        $courseShowRes->assertSee('Issue &amp; Notify All', false);

        // Trigger explicit Issue & Notify All (no course completion required)
        $issueAllRes = $this->actingAs($admin)->post(route('admin.courses.certificates.issue_all', $course));
        $issueAllRes->assertRedirect();
        $issueAllRes->assertSessionHas('success');

        $this->assertTrue((bool) $course->fresh()->certificate_enabled);
        $this->assertDatabaseHas('certificates', ['user_id' => $enrolledStudent->id, 'course_id' => $course->id]);
        $this->assertDatabaseHas('certificates', ['user_id' => $paidStudent->id, 'course_id' => $course->id]);

        \Illuminate\Support\Facades\Notification::assertSentTo(
            [$enrolledStudent, $paidStudent],
            \App\Notifications\CertificateIssuedNotification::class
        );
    }
}
