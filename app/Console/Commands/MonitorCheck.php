<?php

namespace App\Console\Commands;

use App\Mail\MonitorChangeDetected;
use App\Models\Monitor;
use App\Models\MonitorLog;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\DomCrawler\Crawler;

class MonitorCheck extends Command
{
    protected $signature = 'monitor:check {--force : Check all monitors regardless of schedule}';

    protected $description = 'Check all active monitors for changes';

    public function handle(): int
    {
        $force = $this->option('force');
        $monitors = Monitor::where('is_active', true)->with('user')->get();

        $this->info("Found {$monitors->count()} active monitors.");

        $checked = 0;
        $changed = 0;
        $errors  = 0;

        foreach ($monitors as $monitor) {
            if (!$force && !$monitor->isDueForCheck()) {
                $this->line("  ⏭  Skipping [{$monitor->name}] — not due yet.");
                continue;
            }

            $this->line("  🔍 Checking [{$monitor->name}] → {$monitor->url}");

            try {
                $newValue = $this->fetchValue($monitor->url, $monitor->selector);

                $oldValue = $monitor->last_value;

                if ($oldValue === null) {
                    // First check — just record the value, no notification
                    $monitor->update([
                        'last_value'      => $newValue,
                        'last_checked_at' => now(),
                    ]);

                    MonitorLog::create([
                        'monitor_id' => $monitor->id,
                        'old_value'  => null,
                        'new_value'  => $newValue,
                        'status'     => 'initial',
                    ]);

                    $this->info("    ✅ Initial value recorded.");
                    $checked++;
                    continue;
                }

                if ($newValue !== $oldValue) {
                    // Change detected!
                    $monitor->update([
                        'last_value'      => $newValue,
                        'last_checked_at' => now(),
                    ]);

                    $log = MonitorLog::create([
                        'monitor_id' => $monitor->id,
                        'old_value'  => $oldValue,
                        'new_value'  => $newValue,
                        'status'     => 'changed',
                    ]);

                    $this->warn("    🔔 Change detected! Sending notification...");
                    $changed++;

                    if ($monitor->notify_email) {
                        Mail::to($monitor->user->email)->send(
                            new MonitorChangeDetected($monitor, $log)
                        );
                        $this->info("    📧 Email sent to {$monitor->user->email}");
                    }
                } else {
                    $monitor->update(['last_checked_at' => now()]);

                    MonitorLog::create([
                        'monitor_id' => $monitor->id,
                        'old_value'  => $oldValue,
                        'new_value'  => $newValue,
                        'status'     => 'unchanged',
                    ]);

                    $this->line("    ✅ No change detected.");
                }

                $checked++;

            } catch (\Throwable $e) {
                $errors++;
                $this->error("    ❌ Error: {$e->getMessage()}");

                MonitorLog::create([
                    'monitor_id'    => $monitor->id,
                    'status'        => 'error',
                    'error_message' => $e->getMessage(),
                ]);

                $monitor->update(['last_checked_at' => now()]);
            }
        }

        $this->newLine();
        $this->info("Done. Checked: {$checked} | Changed: {$changed} | Errors: {$errors}");

        return self::SUCCESS;
    }

    private function fetchValue(string $url, ?string $selector): string
    {
        $client = new Client([
            'timeout'         => 15,
            'connect_timeout' => 10,
            'headers'         => [
                'User-Agent' => 'Mozilla/5.0 (compatible; Watchdog/1.0; +https://watchdog.app)',
            ],
            'verify'          => false,
        ]);

        $response = $client->get($url);
        $html     = (string) $response->getBody();

        if ($selector) {
            $crawler = new Crawler($html);
            $nodes   = $crawler->filter($selector);

            if ($nodes->count() === 0) {
                throw new \RuntimeException("CSS selector '{$selector}' matched no elements on the page.");
            }

            return trim($nodes->first()->text());
        }

        // No selector: return a hash of the whole page body
        $crawler = new Crawler($html);
        $body    = $crawler->filter('body')->count()
            ? trim($crawler->filter('body')->text())
            : $html;

        return md5($body);
    }
}
