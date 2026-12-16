<?php

namespace App\Console\Commands;

use App\Imports\MatchmakingProfileImport;
use App\MatchmakingProfile;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;

class MatchmakingAddStanciuDec2026 extends Command
{
    protected $signature = 'matchmaking:add-stanciu-2026-12
                            {--dry-run : Preview without writing}';

    protected $description = 'Add Stanciu Ștefania-Elena individual volunteer from Dea final registration export (no photo)';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $path = base_path('database/seeders/data/matchmaking/stanciu-stefania-elena-individual.xlsx');

        if (! is_file($path)) {
            $this->error("Missing import file: {$path}");

            return self::FAILURE;
        }

        $existing = MatchmakingProfile::query()
            ->where('type', MatchmakingProfile::TYPE_VOLUNTEER)
            ->where(function ($q) {
                $q->whereRaw('LOWER(TRIM(email)) = ?', ['stefania.upg@gmail.com'])
                    ->orWhere(function ($inner) {
                        $inner->whereRaw('LOWER(TRIM(first_name)) = ?', ['stanciu'])
                            ->whereRaw('LOWER(TRIM(last_name)) like ?', ['%tefania%']);
                    });
            })
            ->get();

        $this->info('Existing matching volunteer profiles: '.$existing->count());
        foreach ($existing as $profile) {
            $this->line(sprintf(
                '  #%d %s %s <%s> slug=%s',
                $profile->id,
                $profile->first_name,
                $profile->last_name,
                $profile->email,
                $profile->slug
            ));
        }

        if ($dryRun) {
            $this->line('[DRY] Would import: '.$path);

            return self::SUCCESS;
        }

        Log::info('[MatchmakingAddStanciuDec2026] Importing Stanciu Ștefania-Elena');
        Excel::import(new MatchmakingProfileImport, $path);
        $this->info('Imported Stanciu Ștefania-Elena individual registration (no avatar)');

        $profile = MatchmakingProfile::query()
            ->where('type', MatchmakingProfile::TYPE_VOLUNTEER)
            ->whereRaw('LOWER(TRIM(email)) = ?', ['stefania.upg@gmail.com'])
            ->first();

        if (! $profile) {
            $this->warn('Import finished but profile not found by email stefania.upg@gmail.com');

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Profile #%d %s %s slug=%s country=%s expertise=%s',
            $profile->id,
            $profile->first_name,
            $profile->last_name,
            $profile->slug,
            $profile->country,
            is_array($profile->digital_expertise_areas)
                ? implode('; ', $profile->digital_expertise_areas)
                : (string) $profile->digital_expertise_areas
        ));

        $this->newLine();
        $this->info('Done. Live URL: https://codeweek.eu/matchmaking-tool/'.$profile->slug);

        return self::SUCCESS;
    }
}
