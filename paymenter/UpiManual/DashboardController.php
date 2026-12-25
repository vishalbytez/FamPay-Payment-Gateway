<?php

namespace Paymenter\Extensions\Gateways\UpiManual;

use App\Admin\Resources\InvoiceResource;
use App\Models\Invoice;
use Illuminate\Http\Request;

/**
 * Read-only gateway dashboard for staff who can view invoices.
 */
class DashboardController
{
    private const ROW_LIMIT = 500;

    public function __invoke(Request $request)
    {
        abort_unless($request->user()?->hasPermission('admin.invoices.viewAny'), 403);

        $now = now();
        $since = $now->copy()->subDays(29)->startOfDay();

        $approved = UpiManualPayment::where('status', 'approved')
            ->where('updated_at', '>=', $since)
            ->get(['unique_amount', 'updated_at']);

        $days = [];
        for ($i = 13; $i >= 0; $i--) {
            $day = $now->copy()->subDays($i);
            $rows = $approved->filter(fn ($p) => $p->updated_at->isSameDay($day));
            $days[] = [
                'label' => $day->format('d M'),
                'total' => round((float) $rows->sum('unique_amount'), 2),
                'count' => $rows->count(),
            ];
        }

        // A pending row past its expiry counts as expired even before cron marks it.
        $lapsed = UpiManualPayment::where('created_at', '>=', $since)
            ->where(fn ($q) => $q->where('status', 'expired')
                ->orWhere(fn ($q) => $q->where('status', 'pending')->where('expires_at', '<=', $now)))
            ->count();
        $settled = $approved->count() + $lapsed;

        $rows = UpiManualPayment::orderByDesc('id')->limit(self::ROW_LIMIT)->get();
        $invoices = Invoice::with('user')->whereIn('id', $rows->pluck('invoice_id')->unique())->get()->keyBy('id');

        $payments = $rows->map(function (UpiManualPayment $p) use ($invoices, $now) {
            $invoice = $invoices->get($p->invoice_id);
            $status = $p->status === 'pending' && $p->expires_at <= $now ? 'expired' : $p->status;

            return [
                'id'       => $p->id,
                'invoice'  => (string) ($invoice?->number ?? $p->invoice_id),
                'url'      => $invoice ? InvoiceResource::getUrl('edit', ['record' => $invoice->id], panel: 'admin') : null,
                'customer' => trim((string) $invoice?->user?->name) ?: 'Unknown',
                'email'    => (string) $invoice?->user?->email,
                'amount'   => (float) $p->unique_amount,
                'base'     => (float) $p->base_amount,
                'offset'   => (int) $p->paise_offset,
                'status'   => $status,
                'utr'      => $p->utr,
                'ip'       => $p->client_ip,
                'created'  => $p->created_at?->format('d M, H:i'),
                'updated'  => $p->updated_at?->format('d M, H:i'),
                'expires'  => $p->expires_at?->timestamp,
            ];
        })->values();

        $live = UpiManualPayment::whereIn('status', ['pending', 'pending_verification'])->where('expires_at', '>', $now);

        $o = Options::fromDatabase();

        return view('upi-manual::dashboard', [
            'accent'   => $o['accent_color'],
            'bizName'  => $o['business_name'],
            'logoUrl'  => $o['logo_url'],
            'adminUrl' => InvoiceResource::getUrl('index', panel: 'admin'),
            'stats' => [
                'today'       => end($days)['total'],
                'todayCount'  => end($days)['count'],
                'month'       => round((float) $approved->sum('unique_amount'), 2),
                'monthCount'  => $approved->count(),
                'liveCount'   => (clone $live)->count(),
                'liveAmount'  => round((float) (clone $live)->sum('unique_amount'), 2),
                'successRate' => $settled ? (int) round($approved->count() / $settled * 100) : null,
                'expired'     => $lapsed,
            ],
            'days'     => $days,
            'payments' => $payments,
            'slots'    => (clone $live)->get(['base_amount', 'paise_offset'])
                ->groupBy(fn ($p) => (string) $p->base_amount)
                ->map(fn ($g) => $g->pluck('paise_offset')->values()),
            'limit'    => self::ROW_LIMIT,
        ]);
    }
}
