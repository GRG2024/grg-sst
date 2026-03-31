<?php

namespace App\Services;

use App\Mail\AlertNotification;
use App\Models\Alert;
use App\Models\Connector;
use App\Models\EventDispatch;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class AlertService
{
    /**
     * Check if a connector is consecutively failing and create an alert.
     * Called after each failed dispatch.
     */
    public function checkConnectorHealth(Connector $connector): void
    {
        $recentDispatches = EventDispatch::where('connector_id', $connector->id)
            ->latest('dispatched_at')
            ->limit(5)
            ->pluck('status');

        if ($recentDispatches->count() < 3) {
            return;
        }

        $consecutiveFailures = 0;
        foreach ($recentDispatches as $status) {
            if ($status === 'failed') {
                $consecutiveFailures++;
            } else {
                break;
            }
        }

        if ($consecutiveFailures >= 3) {
            $this->createConnectorAlert($connector, $consecutiveFailures);
        }
    }

    /**
     * Check overall failure rate for a connector (last 24 hours).
     */
    public function checkFailureRate(Connector $connector): void
    {
        $since = now()->subDay();

        $total = EventDispatch::where('connector_id', $connector->id)
            ->where('dispatched_at', '>=', $since)
            ->count();

        if ($total < 10) {
            return; // Not enough data
        }

        $failed = EventDispatch::where('connector_id', $connector->id)
            ->where('dispatched_at', '>=', $since)
            ->where('status', 'failed')
            ->count();

        $failureRate = ($failed / $total) * 100;

        if ($failureRate >= 50) {
            $this->createFailureRateAlert($connector, $failureRate, $total, $failed);
        }
    }

    private function createConnectorAlert(Connector $connector, int $failures): void
    {
        // Don't create duplicate unresolved alerts for the same connector/type
        $exists = Alert::where('connector_id', $connector->id)
            ->where('type', 'connector_failing')
            ->unresolved()
            ->where('created_at', '>=', now()->subHour())
            ->exists();

        if ($exists) {
            return;
        }

        $alert = Alert::create([
            'site_id' => $connector->site_id,
            'connector_id' => $connector->id,
            'type' => 'connector_failing',
            'severity' => $failures >= 5 ? 'critical' : 'warning',
            'title' => "{$connector->name} connector failing",
            'message' => "{$connector->name} has failed {$failures} times consecutively. Last error may indicate misconfiguration or API issues.",
        ]);

        $this->sendAlertEmail($alert);
    }

    private function createFailureRateAlert(Connector $connector, float $rate, int $total, int $failed): void
    {
        $exists = Alert::where('connector_id', $connector->id)
            ->where('type', 'high_failure_rate')
            ->unresolved()
            ->where('created_at', '>=', now()->subHours(6))
            ->exists();

        if ($exists) {
            return;
        }

        $rateFormatted = round($rate, 1);

        $alert = Alert::create([
            'site_id' => $connector->site_id,
            'connector_id' => $connector->id,
            'type' => 'high_failure_rate',
            'severity' => $rate >= 80 ? 'critical' : 'warning',
            'title' => "{$connector->name}: {$rateFormatted}% failure rate",
            'message' => "{$failed} of {$total} dispatches failed in the last 24 hours ({$rateFormatted}%).",
        ]);

        $this->sendAlertEmail($alert);
    }

    private function sendAlertEmail(Alert $alert): void
    {
        if (config('mail.default') === 'log') {
            return;
        }

        try {
            $alert->load(['site', 'connector']);
            $recipients = $alert->site->notifiableUsers();

            if ($recipients->isEmpty()) {
                return;
            }

            Mail::to($recipients)->send(new AlertNotification($alert));
        } catch (\Throwable $e) {
            Log::warning('Failed to send alert email', [
                'alert_id' => $alert->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
