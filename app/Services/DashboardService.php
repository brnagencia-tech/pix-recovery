<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartRecoveryJob;
use App\Models\Client;
use App\Models\WhatsappMessageLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    public function masterMetrics(): array
    {
        $statusTotals = Cart::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $messageTotals = WhatsappMessageLog::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $conversions = $this->conversionsQuery()->count();

        $paid = (int) ($statusTotals['paid'] ?? 0);
        $abandoned = (int) ($statusTotals['abandoned'] ?? 0);
        $cancelled = (int) ($statusTotals['cancelled'] ?? 0);
        $recoveryBase = max(1, $paid + $abandoned + $cancelled);

        return [
            'carts' => [
                'pending' => (int) ($statusTotals['pending'] ?? 0),
                'paid' => $paid,
                'abandoned' => $abandoned,
                'cancelled' => $cancelled,
            ],
            'messages' => [
                'sent' => (int) ($messageTotals['sent'] ?? 0),
                'failed' => (int) ($messageTotals['failed'] ?? 0),
            ],
            'conversions_after_message' => $conversions,
            'recovery_rate_percent' => round(($paid / $recoveryBase) * 100, 2),
        ];
    }

    public function clientsSnapshot()
    {
        return Client::query()
            ->withCount([
                'carts as carts_paid_count' => fn ($q) => $q->where('status', 'paid'),
                'carts as carts_pending_count' => fn ($q) => $q->where('status', 'pending'),
                'recoveryJobs as jobs_due_count' => fn ($q) => $q->due(),
            ])->orderBy('name')->get();
    }

    public function clientMetrics(Client $client): array
    {
        $statusTotals = $client->carts()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $messageTotals = WhatsappMessageLog::query()
            ->where('client_id', $client->id)
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $jobsToday = CartRecoveryJob::query()
            ->forClient($client->id)
            ->whereDate('scheduled_at', Carbon::today())
            ->count();

        $jobsDue = CartRecoveryJob::query()
            ->forClient($client->id)
            ->due()
            ->count();

        $conversions = $this->conversionsQuery($client)->count();

        $paid = (int) ($statusTotals['paid'] ?? 0);
        $abandoned = (int) ($statusTotals['abandoned'] ?? 0);
        $cancelled = (int) ($statusTotals['cancelled'] ?? 0);
        $recoveryBase = max(1, $paid + $abandoned + $cancelled);

        return [
            'carts' => [
                'pending' => (int) ($statusTotals['pending'] ?? 0),
                'paid' => $paid,
                'abandoned' => $abandoned,
                'cancelled' => $cancelled,
                'recovery_rate_percent' => round(($paid / $recoveryBase) * 100, 2),
            ],
            'messages' => [
                'sent' => (int) ($messageTotals['sent'] ?? 0),
                'failed' => (int) ($messageTotals['failed'] ?? 0),
            ],
            'jobs' => [
                'scheduled_today' => $jobsToday,
                'due' => $jobsDue,
            ],
            'conversions_after_message' => $conversions,
        ];
    }

    protected function conversionsQuery(?Client $client = null)
    {
        return Cart::query()
            ->when($client, fn ($query) => $query->where('client_id', $client->id))
            ->whereNotNull('paid_at')
            ->whereExists(function ($query) use ($client) {
                $query->select(DB::raw(1))
                    ->from('whatsapp_messages_log')
                    ->whereColumn('whatsapp_messages_log.cart_id', 'carts.id')
                    ->when($client, fn ($q) => $q->where('whatsapp_messages_log.client_id', $client->id))
                    ->where('whatsapp_messages_log.status', 'sent')
                    ->whereRaw('whatsapp_messages_log.created_at <= carts.paid_at');
            });
    }
}
