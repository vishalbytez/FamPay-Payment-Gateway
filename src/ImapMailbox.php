<?php

namespace UpiGateway;

/** Reads unread alerts over IMAP with SSL. */
class ImapMailbox
{
    private $box;

    public function __construct(array $o)
    {
        if (!function_exists('imap_open')) {
            throw new \RuntimeException('The PHP imap extension is not installed.');
        }
        if (!preg_match('/^[a-z0-9.-]+$/i', $o['imap_host'])) {
            throw new \RuntimeException('IMAP host is not valid.');
        }

        $this->box = @imap_open(
            '{' . $o['imap_host'] . ':' . (int) $o['imap_port'] . '/imap/ssl}INBOX',
            $o['notify_gmail'],
            $o['gmail_app_password'],
            0,
            1,
            ['DISABLE_AUTHENTICATOR' => 'GSSAPI']
        );

        if (!$this->box) {
            throw new \RuntimeException('IMAP connection failed: ' . imap_last_error());
        }
    }

    public function __destruct()
    {
        if ($this->box) {
            imap_close($this->box);
        }
    }

    /** @return iterable<int, array{string, string}> uid => [headers, text] */
    public function unread(string $sender): iterable
    {
        if (!filter_var($sender, FILTER_VALIDATE_EMAIL)) {
            throw new \RuntimeException('Alert sender address is not valid.');
        }

        $query = 'UNSEEN FROM "' . $sender . '" SINCE "' . date('d-M-Y', strtotime('-1 day')) . '"';
        foreach (@imap_search($this->box, $query, SE_UID) ?: [] as $uid) {
            yield $uid => [(string) imap_fetchheader($this->box, $uid, FT_UID), $this->text($uid)];
        }
    }

    public function markRead(int $uid): void
    {
        imap_setflag_full($this->box, (string) $uid, '\\Seen', ST_UID);
    }

    /** Plain text if the message has it, otherwise the HTML without tags. */
    private function text(int $uid): string
    {
        $structure = imap_fetchstructure($this->box, $uid, FT_UID);
        if (!$structure) {
            return quoted_printable_decode(imap_fetchbody($this->box, $uid, '', FT_UID | FT_PEEK));
        }

        $found = ['PLAIN' => '', 'HTML' => ''];
        $walk = function (object $part, string $number) use (&$walk, &$found, $uid) {
            if (!empty($part->parts)) {
                foreach ($part->parts as $i => $child) {
                    $walk($child, $number === '' ? (string) ($i + 1) : $number . '.' . ($i + 1));
                }

                return;
            }
            $type = strtoupper($part->subtype ?? 'PLAIN');
            if (($part->type ?? 0) !== 0 || !isset($found[$type])) {
                return;
            }
            $text = imap_fetchbody($this->box, $uid, $number ?: '1', FT_UID | FT_PEEK);
            $text = match ($part->encoding ?? 0) {
                3 => base64_decode($text),
                4 => quoted_printable_decode($text),
                default => $text,
            };
            foreach ($part->parameters ?? [] as $p) {
                if (strtoupper($p->attribute) === 'CHARSET' && !in_array(strtoupper($p->value), ['UTF-8', 'US-ASCII'], true)) {
                    $text = @iconv($p->value, 'UTF-8//TRANSLIT//IGNORE', $text) ?: $text;
                }
            }
            $found[$type] .= $text;
        };
        $walk($structure, '');

        return $found['PLAIN'] ?: trim(preg_replace('/\s+/', ' ', strip_tags(html_entity_decode($found['HTML'], ENT_QUOTES | ENT_HTML5, 'UTF-8'))));
    }
}
