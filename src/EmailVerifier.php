<?php

namespace UpiGateway;

/**
 * Decides whether an email really is a payment alert from the provider.
 *
 * A From address can be typed by anyone, so the receiving mail server must
 * also report a passing DKIM signature from the provider's domain. The To
 * check stops someone re-sending a genuine alert that was addressed to them.
 */
class EmailVerifier
{
    /** Returns null when the headers are trustworthy, otherwise the reason. */
    public static function reject(string $rawHeaders, array $o): ?string
    {
        $unfolded = preg_replace('/\r?\n[ \t]+/', ' ', $rawHeaders);
        $header = function (string $name) use ($unfolded): array {
            preg_match_all('/^' . $name . ':(.*)$/mi', $unfolded, $m);

            return array_map('trim', $m[1]);
        };
        // Quoted names and comments are sender controlled, so drop them first.
        $clean = fn (string $v) => preg_replace(['/"(?:\\\\.|[^"\\\\])*"/', '/\((?:[^()]|(?R))*\)/'], ' ', $v);
        $addresses = function (string $v) use ($clean): array {
            preg_match_all('/[^\s<>,;:]+@[^\s<>,;:]+/', strtolower($clean($v)), $m);

            return $m[0];
        };

        $from = $header('From');
        if (count($from) !== 1 || $addresses($from[0]) !== [strtolower($o['alert_sender'])]) {
            return 'From is not ' . $o['alert_sender'];
        }

        $to = $header('To');
        if (count($to) !== 1 || !in_array(strtolower($o['alert_recipient']), $addresses($to[0]), true)) {
            return 'it was not addressed to ' . $o['alert_recipient'];
        }

        // Only the first Authentication-Results header is the receiving server's own.
        $results = $clean($header('Authentication-Results')[0] ?? '');
        $parts = array_map('trim', explode(';', $results));
        if (strcasecmp(strtok(array_shift($parts) ?? '', " \t") ?: '', $o['auth_server']) !== 0) {
            return 'no Authentication-Results from ' . $o['auth_server'];
        }

        $want = strtolower($o['dkim_domain']);
        $signed = [];
        foreach ($parts as $part) {
            if (!preg_match('/^dkim=pass\b/i', $part)) {
                continue;
            }
            if (preg_match('/\bheader\.(?:d=|i=[^\s@]*@)([a-z0-9.-]+)/i', $part, $m)) {
                $domain = strtolower($m[1]);
                if ($domain === $want || str_ends_with($domain, '.' . $want)) {
                    return null;
                }
                $signed[] = $domain;
            }
        }

        return "no passing DKIM signature for {$want}" . ($signed ? ' (passed for: ' . implode(', ', $signed) . ')' : '');
    }
}
