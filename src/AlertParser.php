<?php

namespace UpiGateway;

/** Turns one alert email into a payment, or says why it was refused. */
class AlertParser
{
    /** @return array{paise:int, utr:?string, sent_at:int}|string */
    public static function parse(string $headers, string $body, array $o): array|string
    {
        if ($reason = EmailVerifier::reject($headers, $o)) {
            return $reason;
        }

        $pattern = '~' . str_replace('~', '\~', $o['amount_pattern']) . '~ui';
        if (!@preg_match($pattern, $body, $amount) || !isset($amount[1])) {
            return 'it has no received amount';
        }

        preg_match('/^Date:(.*)$/mi', $headers, $date);
        if (!($sentAt = strtotime(trim($date[1] ?? '')))) {
            return 'it has no readable date';
        }

        preg_match('/UTR[:\s]*([A-Z0-9]+)/i', $body, $utr);

        return [
            'paise'   => (int) round((float) str_replace(',', '', $amount[1]) * 100),
            'utr'     => $utr[1] ?? null,
            'sent_at' => $sentAt,
        ];
    }
}
