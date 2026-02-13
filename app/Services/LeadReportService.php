<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\Source;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class LeadReportService
{
    /**
     * Generate summary CSV data for sources with leads in the given date range
     */
    public function generateSummaryData(Carbon $startDate, Carbon $endDate): Collection
    {
        return Source::withCount([
            'leads as total_leads' => function ($query) use ($startDate, $endDate) {
                $query->whereBetween('created_at', [$startDate, $endDate]);
            },
            'leads as valid_leads' => function ($query) use ($startDate, $endDate) {
                $query->whereBetween('created_at', [$startDate, $endDate])
                    ->where('valid', true);
            },
            'leads as invalid_leads' => function ($query) use ($startDate, $endDate) {
                $query->whereBetween('created_at', [$startDate, $endDate])
                    ->where('valid', false);
            },
        ])
        ->get()
        ->filter(function ($source) {
            return $source->total_leads > 0;
        })
        ->map(function ($source) {
            return [
                'Source (Company) Name' => $source->company,
                'Total Leads Received' => $source->total_leads,
                'Count of Valid Leads' => $source->valid_leads,
                'Count of Invalid Leads' => $source->invalid_leads,
            ];
        });
    }

    /**
     * Generate detail CSV data for all leads in the given date range
     */
    public function generateDetailData(Carbon $startDate, Carbon $endDate): Collection
    {
        return Lead::with('source')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->orderBy('created_at')
            ->get()
            ->map(function ($lead) {
                return [
                    'Source (Company) Name' => $lead->source->company ?? '',
                    'First Name' => $lead->first_name,
                    'Last Name' => $lead->last_name ?? '',
                    'Ad Source' => $lead->ad_source,
                    'Email' => $lead->email ?? '',
                    'Phone' => $lead->phone ?? '',
                    'Valid' => $lead->valid ? 'Yes' : 'No',
                    'Creation Date' => $lead->created_at->format('Y-m-d H:i:s'),
                ];
            });
    }

    /**
     * Generate CSV file from data collection
     */
    public function generateCsvFile(Collection $data, string $filename): string
    {
        // Use storage path for temporary files
        $storagePath = storage_path('app/reports');
        
        // Create directory if it doesn't exist
        if (!is_dir($storagePath)) {
            mkdir($storagePath, 0755, true);
        }
        
        $fullPath = $storagePath . '/' . $filename;
        
        // Open file handle
        $handle = fopen($fullPath, 'w');
        
        if (!$handle) {
            throw new \RuntimeException("Unable to create CSV file: {$fullPath}");
        }
        
        // Write header row
        $headers = array_keys($data->first());
        fputcsv($handle, $headers);
        
        // Write data rows
        foreach ($data as $row) {
            fputcsv($handle, array_values($row));
        }
        
        fclose($handle);
        
        return $fullPath;
    }

    /**
     * Get date range for weekly report (current month to date)
     */
    public function getWeeklyDateRange(): array
    {
        $startDate = Carbon::now()->startOfMonth();
        $endDate = Carbon::now()->endOfDay();
        
        return [$startDate, $endDate];
    }

    /**
     * Get date range for monthly report (previous month)
     */
    public function getMonthlyDateRange(): array
    {
        $startDate = Carbon::now()->subMonth()->startOfMonth();
        $endDate = Carbon::now()->subMonth()->endOfMonth();
        
        return [$startDate, $endDate];
    }

    /**
     * Clean up temporary report files
     */
    public function cleanupReportFiles(array $filePaths): void
    {
        foreach ($filePaths as $filePath) {
            if (file_exists($filePath)) {
                unlink($filePath);
            }
        }
    }
}
