<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class RunCampaigns extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:run-campaigns';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // Nothing is ever sent from here. Only campaigns an admin has approved are listed as due.
        $campaigns = \App\Models\AiCampaign::where('status', 'approved')
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<=', now())
            ->get();

        foreach ($campaigns as $campaign) {
            $this->info("Campaign {$campaign->id} is approved and due; send it manually.");
        }
    }
}
