<?php
// Email notifications. Driver 'log' writes to storage/mail.log; driver 'smtp' sends through an SMTP server
// such as Brevo or Gmail. Plain-text emails keep things simple and readable on any phone.

function send_mail(string $to, string $subject, string $body): bool
{
    $subject = str_replace(["\r", "\n"], ' ', $subject); // no header injection
    $body .= "\n\n-- \nKhoonKiAwaz, the campus blood donor network\n" . config('app_url') . "\n";

    if (config('mail.driver') === 'smtp') {
        return smtp_send($to, $subject, $body);
    }
    $entry = "==== " . date('Y-m-d H:i:s') . "\nTo: $to\nSubject: $subject\n\n$body\n";
    return file_put_contents(ROOT . '/storage/mail.log', $entry, FILE_APPEND | LOCK_EX) !== false;
}

/** Minimal SMTP client: STARTTLS on port 587 (or SSL on 465) with AUTH LOGIN. */
function smtp_send(string $to, string $subject, string $body): bool
{
    $c = config('mail');
    $scheme = (int)$c['port'] === 465 ? 'ssl' : 'tcp';
    $fp = @stream_socket_client("$scheme://{$c['host']}:{$c['port']}", $errno, $errstr, 15);
    if (!$fp) {
        error_log(date('c') . " SMTP connect failed: $errstr\n", 3, ROOT . '/storage/error.log');
        return false;
    }
    stream_set_timeout($fp, 15);
    $send = function (string $line, array $okCodes) use ($fp): void {
        if ($line !== '') {
            fwrite($fp, $line . "\r\n");
        }
        $reply = '';
        while (($l = fgets($fp, 515)) !== false) {
            $reply .= $l;
            if (strlen($l) < 4 || $l[3] === ' ') {
                break;
            }
        }
        if (!in_array((int)substr($reply, 0, 3), $okCodes, true)) {
            throw new RuntimeException('SMTP error: ' . trim($reply));
        }
    };
    try {
        $host = parse_url(config('app_url'), PHP_URL_HOST) ?: 'localhost';
        $send('', [220]);
        $send("EHLO $host", [250]);
        if ($scheme === 'tcp') {
            $send('STARTTLS', [220]);
            if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new RuntimeException('Could not start TLS');
            }
            $send("EHLO $host", [250]);
        }
        if ($c['user'] !== '') {
            $send('AUTH LOGIN', [334]);
            $send(base64_encode($c['user']), [334]);
            $send(base64_encode($c['pass']), [235]);
        }
        $send("MAIL FROM:<{$c['from']}>", [250]);
        $send("RCPT TO:<$to>", [250, 251]);
        $send('DATA', [354]);
        $headers = implode("\r\n", [
            'From: =?UTF-8?B?' . base64_encode($c['from_name']) . "?= <{$c['from']}>",
            "To: <$to>",
            'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=',
            'Date: ' . date('r'),
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
        ]);
        $text = preg_replace('/^\./m', '..', str_replace(["\r\n", "\n"], "\r\n", $body)); // dot-stuffing
        $send($headers . "\r\n\r\n" . $text . "\r\n.", [250]);
        $send('QUIT', [221]);
        return true;
    } catch (Throwable $e) {
        error_log(date('c') . ' ' . $e->getMessage() . "\n", 3, ROOT . '/storage/error.log');
        return false;
    } finally {
        fclose($fp);
    }
}

function app_link(string $path): string
{
    return rtrim(config('app_url'), '/') . '/' . $path;
}

/** FR-13: email every compatible, eligible, available donor once a request is approved. Returns the count. */
function notify_matching_donors(array $request): int
{
    $donors = find_donors($request['patient_blood_group'], $request['area'], (int)$request['requester_id'], true);
    foreach ($donors as $d) {
        send_mail($d['email'], "Urgent: {$request['patient_blood_group']} blood needed at {$request['hospital']}",
            "Hi {$d['name']},\n\nA patient at {$request['hospital']} needs {$request['units']} unit(s) of "
            . "{$request['patient_blood_group']} blood before " . fmt_when($request['deadline']) . ".\n"
            . "Your blood group ({$d['blood_group']}) is compatible.\n\n"
            . "If you can help, open the request feed and press \"I can donate\":\n" . app_link('feed.php') . "\n\n"
            . "Your phone number is shared only if you choose to help.");
    }
    return count($donors);
}
