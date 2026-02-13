<?php

namespace Tests\Unit;

use App\Mail\LeadReportMail;
use App\Models\Lead;
use App\Models\Source;
use Database\Seeders\SourceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class LeadReportEmailTest extends TestCase
{
    use RefreshDatabase;

    protected $seeder = SourceSeeder::class;

    protected ?Source $source = null;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Get an enabled source for tests
        $this->source = Source::where('enabled', true)->first();
        
        // Ensure Mail is faked for all tests
        Mail::fake();
    }

    protected function tearDown(): void
    {
        // Clean up config after each test
        Config::set('reports.email_recipients', '');
        
        parent::tearDown();
    }

    #[Test]
    public function it_sends_weekly_report_email_with_attachments_when_leads_exist(): void
    {
        // Arrange
        $this->createLeadWithDate(now()->subDays(3));
        $this->setEmailRecipients('test@example.com');

        // Act
        $exitCode = Artisan::call('leads:generate-report', ['--type' => 'weekly']);

        // Assert
        $this->assertEquals(0, $exitCode, 'Command should exit successfully');
        
        Mail::assertSent(LeadReportMail::class, function (LeadReportMail $mail): bool {
            return $mail->reportType === 'Weekly'
                && $mail->isEmpty === false
                && $mail->summaryFilePath !== null
                && $mail->detailFilePath !== null;
        });
    }

    #[Test]
    public function it_sends_monthly_report_email_with_attachments_when_leads_exist(): void
    {
        // Arrange
        // Monthly report uses previous month, so create a lead in the previous month
        $previousMonthDate = now()->subMonth()->startOfMonth()->addDays(15);
        $this->createLeadWithDate($previousMonthDate);
        $this->setEmailRecipients('test@example.com');

        // Act
        $exitCode = Artisan::call('leads:generate-report', ['--type' => 'monthly']);

        // Assert
        $this->assertEquals(0, $exitCode, 'Command should exit successfully');
        
        Mail::assertSent(LeadReportMail::class, function (LeadReportMail $mail): bool {
            return $mail->reportType === 'Monthly'
                && $mail->isEmpty === false
                && $mail->summaryFilePath !== null
                && $mail->detailFilePath !== null;
        });
    }

    #[Test]
    #[DataProvider('reportTypeProvider')]
    public function it_sends_email_even_when_no_leads_are_found(string $reportType): void
    {
        // Arrange - no leads created
        $this->setEmailRecipients('test@example.com');

        // Act
        $exitCode = Artisan::call('leads:generate-report', ['--type' => $reportType]);

        // Assert
        $this->assertEquals(0, $exitCode, 'Command should exit successfully');
        
        Mail::assertSent(LeadReportMail::class, function (LeadReportMail $mail): bool {
            return $mail->isEmpty === true
                && $mail->summaryFilePath === null
                && $mail->detailFilePath === null;
        });
    }

    #[Test]
    public function it_sends_email_to_multiple_recipients(): void
    {
        // Arrange
        $recipients = ['test1@example.com', 'test2@example.com', 'test3@example.com'];
        $this->setEmailRecipients(implode(',', $recipients));

        // Act
        $exitCode = Artisan::call('leads:generate-report', ['--type' => 'weekly']);

        // Assert
        $this->assertEquals(0, $exitCode, 'Command should exit successfully');
        $this->assertCount(3, Mail::sent(LeadReportMail::class), 'Should send email to 3 recipients');
    }

    #[Test]
    #[DataProvider('reportTypeProvider')]
    public function it_sets_correct_email_subject_for_report_type(string $reportType, string $expectedLabel): void
    {
        // Arrange
        $this->createLeadWithDate(now()->subDays(3));
        $this->setEmailRecipients('test@example.com');

        // Act
        Artisan::call('leads:generate-report', ['--type' => $reportType]);

        // Assert
        Mail::assertSent(LeadReportMail::class, function (LeadReportMail $mail) use ($expectedLabel): bool {
            $envelope = $mail->envelope();
            return str_contains($envelope->subject, $expectedLabel . ' Lead Report');
        });
    }

    #[Test]
    public function it_fails_when_no_email_recipients_are_configured(): void
    {
        // Arrange - no recipients set
        Config::set('reports.email_recipients', '');

        // Act
        $exitCode = Artisan::call('leads:generate-report', ['--type' => 'weekly']);

        // Assert
        $this->assertEquals(1, $exitCode, 'Command should fail with exit code 1');
        Mail::assertNothingSent();
    }

    #[Test]
    public function it_fails_with_invalid_report_type(): void
    {
        // Arrange
        $this->setEmailRecipients('test@example.com');

        // Act
        $exitCode = Artisan::call('leads:generate-report', ['--type' => 'invalid']);

        // Assert
        $this->assertEquals(1, $exitCode, 'Command should fail with invalid report type');
        Mail::assertNothingSent();
    }

    #[Test]
    public function it_includes_correct_date_range_in_email_subject(): void
    {
        // Arrange
        $this->createLeadWithDate(now()->subDays(3));
        $this->setEmailRecipients('test@example.com');

        // Act
        Artisan::call('leads:generate-report', ['--type' => 'weekly']);

        // Assert
        Mail::assertSent(LeadReportMail::class, function (LeadReportMail $mail): bool {
            $envelope = $mail->envelope();
            $subject = $envelope->subject;
            
            // Check that subject contains date range format
            return preg_match('/\d{4}-\d{2}-\d{2} to \d{4}-\d{2}-\d{2}/', $subject) === 1;
        });
    }

    /**
     * Data provider for report types
     *
     * @return array<string, array{string, string}>
     */
    public static function reportTypeProvider(): array
    {
        return [
            'weekly report' => ['weekly', 'Weekly'],
            'monthly report' => ['monthly', 'Monthly'],
        ];
    }

    /**
     * Helper method to create a lead with a specific creation date
     */
    protected function createLeadWithDate(\Carbon\Carbon $date): Lead
    {
        return Lead::factory()->create([
            'source_id' => $this->source->id,
            'ad_source' => 'test_source_' . $this->source->prefix . '_campaign',
            'valid' => 1,
            'created_at' => $date,
        ]);
    }

    /**
     * Helper method to set email recipients
     */
    protected function setEmailRecipients(string $recipients): void
    {
        Config::set('reports.email_recipients', $recipients);
    }
}
