<?php

namespace Database\Seeders;

use App\Models\Lead;
use App\Models\Source;
use Carbon\Carbon;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LeadSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get enabled sources (or create one if none exist)
        $sources = Source::where('enabled', true)->get();
        
        if ($sources->isEmpty()) {
            $this->command->warn('No enabled sources found. Creating a default source...');
            $sources = collect([Source::factory()->create()]);
        }

        $this->command->info('Creating 100 leads across the last 3 months...');

        // Calculate date range (last 3 months)
        $endDate = Carbon::now();
        $startDate = Carbon::now()->subMonths(3)->startOfDay();

        $leads = [];

        for ($i = 0; $i < 100; $i++) {
            // Randomly select a source
            $source = $sources->random();

            // Generate random date within the last 3 months
            $randomDaysAgo = rand(0, $startDate->diffInDays($endDate));
            $createdAt = $endDate->copy()->subDays($randomDaysAgo);

            // Generate lead data
            $firstName = fake()->firstName();
            $lastName = fake()->lastName();
            $email = fake()->unique()->safeEmail();
            $phone = fake()->phoneNumber();
            
            // Create ad_source with source prefix
            $adSource = fake()->lexify('????_' . $source->prefix . '_????_?????');

            // Determine if lead is valid (has both email and phone)
            $isValid = !empty($email) && !empty($phone);

            $leads[] = [
                'source_id' => $source->id,
                'ad_source' => $adSource,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => $email,
                'phone' => $phone,
                'valid' => $isValid ? 1 : 0,
                'extra_data' => null,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ];
        }

        // Insert leads in batches for better performance
        $chunks = array_chunk($leads, 50);
        foreach ($chunks as $chunk) {
            DB::table('leads')->insert($chunk);
        }

        $this->command->info('Successfully created 100 leads across the last 3 months!');
        
        // Show distribution summary
        $this->showDistributionSummary($startDate, $endDate);
    }

    /**
     * Show a summary of lead distribution
     */
    private function showDistributionSummary(Carbon $startDate, Carbon $endDate): void
    {
        $month1Start = $endDate->copy()->subMonths(1)->startOfMonth();
        $month2Start = $endDate->copy()->subMonths(2)->startOfMonth();
        $month3Start = $startDate->copy()->startOfMonth();

        $month1Count = Lead::whereBetween('created_at', [$month1Start, $endDate])->count();
        $month2Count = Lead::whereBetween('created_at', [$month2Start, $month1Start->copy()->subSecond()])->count();
        $month3Count = Lead::whereBetween('created_at', [$month3Start, $month2Start->copy()->subSecond()])->count();

        $this->command->line('');
        $this->command->line('Lead Distribution:');
        $this->command->line("  Last month: {$month1Count} leads");
        $this->command->line("  2 months ago: {$month2Count} leads");
        $this->command->line("  3 months ago: {$month3Count} leads");
        $this->command->line("  Total: " . ($month1Count + $month2Count + $month3Count) . " leads");
    }
}
