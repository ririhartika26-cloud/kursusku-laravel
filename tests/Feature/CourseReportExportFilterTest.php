<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CourseReportExportFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_csv_export_only_includes_the_requested_course_status(): void
    {
        $this->signInAsOperator();
        $this->seedCourses();

        $response = $this->get(route('reports.courses.csv', ['status' => 'closed']));

        $response->assertOk();
        $content = $response->streamedContent();
        $this->assertStringContainsString('CLOSED-101', $content);
        $this->assertStringContainsString('closed', $content);
        $this->assertStringNotContainsString('OPEN-101', $content);
        $this->assertStringNotContainsString('DRAFT-101', $content);
    }

    public function test_pdf_export_only_includes_the_requested_course_status(): void
    {
        $this->signInAsOperator();
        $this->seedCourses();

        $response = $this->get(route('reports.courses.pdf', ['status' => 'closed']));

        $response->assertOk();

        $content = $response->getContent();
        preg_match_all('/stream\n(.*?)\nendstream/s', $content, $streams);
        $pdfText = '';
        foreach ($streams[1] as $stream) {
            $decoded = @gzuncompress($stream);
            if ($decoded !== false) {
                $pdfText .= $decoded;
            }
        }

        $pdfText = mb_convert_encoding($pdfText, 'UTF-8', 'UTF-16BE');
        $this->assertStringContainsString('Status: closed', $pdfText);
        $this->assertStringContainsString('CLOSED-101', $pdfText);
        $this->assertStringNotContainsString('OPEN-101', $pdfText);
        $this->assertStringNotContainsString('DRAFT-101', $pdfText);
    }

    public function test_invalid_status_is_rejected_instead_of_exporting_all_courses(): void
    {
        $this->signInAsOperator();
        $this->seedCourses();

        $this->get(route('reports.courses.csv', ['status' => 'closd']))
            ->assertUnprocessable();
    }

    private function signInAsOperator(): void
    {
        $operator = User::create([
            'name' => 'Report Operator',
            'email' => 'report-operator@kursusku.test',
            'role' => 'operator',
            'password' => Hash::make('Secret123!'),
        ]);

        $this->actingAs($operator);
    }

    private function seedCourses(): void
    {
        foreach (['OPEN-101' => 'open', 'CLOSED-101' => 'closed', 'DRAFT-101' => 'draft'] as $code => $status) {
            Course::create([
                'code' => $code,
                'name' => "Course {$status}",
                'description' => "Description {$status}",
                'fee' => 300000,
                'quota' => 20,
                'start_date' => '2026-12-01',
                'status' => $status,
            ]);
        }
    }
}
