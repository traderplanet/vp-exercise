<?php

namespace App\Console\Commands;

use App\Mail\LeadReportMail;
use App\Services\LeadReportService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class GenerateLeadReport extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'leads:generate-report {--type=weekly : Report type: weekly or monthly}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate and email lead reports (weekly or monthly)';

    protected LeadReportService $reportService;

    public function __construct(LeadReportService $reportService)
    {
        parent::__construct();
        $this->reportService = $reportService;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $type = $this->option('type');
        
        if (!in_array($type, ['weekly', 'monthly'])) {
            $this->error('Invalid report type. Must be "weekly" or "monthly".');
            return 1;
        }

        // Get date range based on report type
        if ($type === 'weekly') {
            [$startDate, $endDate] = $this->reportService->getWeeklyDateRange();
            $reportTypeLabel = 'Weekly';
        } else {
            [$startDate, $endDate] = $this->reportService->getMonthlyDateRange();
            $reportTypeLabel = 'Monthly';
        }

        $this->info("Generating {$type} report from {$startDate->format('Y-m-d')} to {$endDate->format('Y-m-d')}...");

        // Generate report data
        $summaryData = $this->reportService->generateSummaryData($startDate, $endDate);
        $detailData = $this->reportService->generateDetailData($startDate, $endDate);

        // Check if reports are empty
        $isEmpty = $summaryData->isEmpty() && $detailData->isEmpty();

        $summaryFilePath = null;
        $detailFilePath = null;

        if (!$isEmpty) {
            // Generate CSV files
            $timestamp = Carbon::now()->format('Y-m-d_His');
            $summaryFilename = "lead_summary_{$type}_{$timestamp}.csv";
            $detailFilename = "lead_detail_{$type}_{$timestamp}.csv";

            $summaryFilePath = $this->reportService->generateCsvFile($summaryData, $summaryFilename);
            $detailFilePath = $this->reportService->generateCsvFile($detailData, $detailFilename);
        }

        // Get email recipients
        $recipients = $this->getEmailRecipients();
        
        if (empty($recipients)) {
            $this->error('No email recipients configured. Please set REPORT_EMAIL_RECIPIENTS environment variable in your .env file.');
            return 1;
        }

        // Send email
        foreach ($recipients as $recipient) {
            Mail::to($recipient)->send(new LeadReportMail(
                $reportTypeLabel,
                $startDate,
                $endDate,
                $isEmpty,
                $summaryFilePath,
                $detailFilePath
            ));
        }

        $this->info("Report sent to " . count($recipients) . " recipient(s).");

        // Clean up files after sending
        if ($summaryFilePath && file_exists($summaryFilePath)) {
            unlink($summaryFilePath);
        }
        if ($detailFilePath && file_exists($detailFilePath)) {
            unlink($detailFilePath);
        }

        return 0;
    }

    /**
     * Get email recipients from configuration
     */
    protected function getEmailRecipients(): array
    {
        $recipients = config('reports.email_recipients', '');
        
        if (empty($recipients)) {
            return [];
        }

        // Split by comma and trim each email
        return array_filter(array_map('trim', explode(',', $recipients)));
    }
}
