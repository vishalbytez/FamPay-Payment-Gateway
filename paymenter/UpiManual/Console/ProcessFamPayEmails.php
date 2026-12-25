<?php

namespace Paymenter\Extensions\Gateways\UpiManual\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Helpers\ExtensionHelper;
use UpiGateway\AlertParser;
use UpiGateway\ImapMailbox;
use Paymenter\Extensions\Gateways\UpiManual\Options;

/**
 * Approves UPI payments from the provider's alert emails, read over IMAP.
 *
 * An email approves a payment only if EmailVerifier accepts its headers, it
 * was sent after the payment session opened, and its UTR has not been used.
 * Auto-forwarding keeps the original headers; manually forwarded mail is refused.
 *
 * Requires the PHP IMAP extension. Run every minute from cron.
 */
class ProcessFamPayEmails extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'upi:process-fampay-emails';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check the mailbox for payment alerts and approve matching UPI invoices';

    private array $options = [];

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->options = Options::fromDatabase();
        $gmail = $this->options['notify_gmail'];
        $appPassword = $this->options['gmail_app_password'];
        $sender = $this->options['alert_sender'];

        if (!$gmail || !$appPassword) {
            $this->error('Mailbox address or app password is not set in the gateway settings.');
            return self::FAILURE;
        }
        if (!filter_var($sender, FILTER_VALIDATE_EMAIL) || !preg_match('/^[a-z0-9.-]+$/i', $this->options['imap_host'])) {
            $this->error('Alert sender address or IMAP host is not valid.');
            return self::FAILURE;
        }

        require_once __DIR__ . '/../lib/load.php';

        try {
            $mailbox = new ImapMailbox($this->options);
            foreach ($mailbox->unread($sender) as $uid => [$headers, $body]) {
                $this->processEmail($mailbox, $uid, $headers, $body);
            }
        } catch (\RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /** Approve the open slot that one alert email pays for. */
    private function processEmail(ImapMailbox $mailbox, int $uid, string $headers, string $body): void
    {
        // Refused mail stays unread, so it can be inspected or retried.
        $alert = AlertParser::parse($headers, $body, $this->options);
        if (is_string($alert)) {
            $this->warn("Refused email UID {$uid}: {$alert}.");

            return;
        }
        ['paise' => $paise, 'utr' => $utr, 'sent_at' => $sentAt] = $alert;
        $amount = $paise / 100;

        $payment = DB::table('upi_manual_payments')
            ->whereIn('status', ['pending', 'pending_verification'])
            ->where('unique_amount', $amount)
            ->orderBy('created_at', 'asc')
            ->first();

        if (!$payment) {
            $this->warn("No open payment for ₹{$amount}. It may be approved or expired already.");
            $mailbox->markRead($uid);

            return;
        }

        if ($sentAt < strtotime($payment->created_at) - 300) {
            $this->warn("Refused email UID {$uid}: it is older than the open payment session.");

            return;
        }

        if ($utr && DB::table('upi_manual_payments')->where('status', 'approved')->where('utr', $utr)->exists()) {
            $this->warn("Refused email UID {$uid}: UTR {$utr} was already used.");

            return;
        }

        try {
            ExtensionHelper::addPayment($payment->invoice_id, 'UpiManual', $amount, 0, $utr ?? ('UPI-AUTO-' . $uid));
        } catch (\Throwable $e) {
            $this->error("Failed to approve invoice {$payment->invoice_id}: " . $e->getMessage());

            return;
        }

        DB::table('upi_manual_payments')
            ->where('id', $payment->id)
            ->update(['status' => 'approved', 'utr' => $utr, 'updated_at' => now()]);

        $mailbox->markRead($uid);
        $this->info("Approved invoice {$payment->invoice_id} for ₹{$amount}" . ($utr ? " (UTR {$utr})" : ''));
    }
}
