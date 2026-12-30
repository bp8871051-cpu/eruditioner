<?php
/**
 * Email Delivery Helper (Hostinger SMTP with PHP mail() fallback)
 */

require_once __DIR__ . '/helpers.php';

function send_platform_email(string $toEmail, string $toName, string $subject, string $bodyText): array
{
    $smtpHost = trim(setting('smtp_host', ''));
    $smtpPort = (int)setting('smtp_port', '587');
    $smtpUser = trim(setting('smtp_user', ''));
    $smtpPass = setting('smtp_pass', '');
    $fromName = setting('smtp_from_name', setting('site_name', 'Eruditioner Academy'));
    $fromEmail = $smtpUser !== '' ? $smtpUser : setting('site_email', 'noreply@' . ($_SERVER['HTTP_HOST'] ?? 'localhost'));

    $htmlBody = '<div style="font-family:Segoe UI,Arial,sans-serif;max-width:600px;margin:auto;padding:24px;border:1px solid #e2e8f0;border-radius:12px;">'
        . '<h2 style="color:#4f46e5;margin-top:0;">' . e($fromName) . '</h2>'
        . '<p>Hi ' . e($toName) . ',</p>'
        . '<div style="line-height:1.6;color:#1e293b;">' . nl2br(e($bodyText)) . '</div>'
        . '<hr style="border:none;border-top:1px solid #e2e8f0;margin:24px 0;">'
        . '<p style="font-size:12px;color:#64748b;">Sent from ' . e($fromName) . '</p></div>';

    // If SMTP credentials are configured, use raw SMTP socket (STARTTLS / SSL)
    if ($smtpHost !== '' && $smtpUser !== '' && $smtpPass !== '') {
        $res = smtp_send_socket($smtpHost, $smtpPort, $smtpUser, $smtpPass, $fromEmail, $fromName, $toEmail, $subject, $htmlBody);
        if ($res['ok']) {
            return $res;
        }
    }

    // Fallback to Hostinger PHP mail()
    $headers = "MIME-Version: 1.0\r\n"
        . "Content-Type: text/html; charset=UTF-8\r\n"
        . "From: " . mb_encode_mimeheader($fromName) . " <" . $fromEmail . ">\r\n"
        . "Reply-To: " . $fromEmail . "\r\n";

    $ok = @mail($toEmail, '=?UTF-8?B?' . base64_encode($subject) . '?=', $htmlBody, $headers);
    return ['ok' => $ok, 'status' => $ok ? 'sent_phpmail' : 'failed_phpmail'];
}

function smtp_send_socket(
    string $host,
    int $port,
    string $user,
    string $pass,
    string $fromEmail,
    string $fromName,
    string $toEmail,
    string $subject,
    string $htmlBody
): array {
    $transport = ($port === 465) ? 'ssl://' . $host : $host;
    $fp = @fsockopen($transport, $port, $errno, $errstr, 12);
    if (!$fp) {
        return ['ok' => false, 'status' => 'smtp_connect_error'];
    }

    $read = function () use ($fp): string {
        $data = '';
        while ($line = fgets($fp, 515)) {
            $data .= $line;
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }
        return $data;
    };

    $cmd = function (string $command) use ($fp, $read): string {
        fwrite($fp, $command . "\r\n");
        return $read();
    };

    $read();
    $serverHost = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $cmd('EHLO ' . $serverHost);

    if ($port === 587) {
        $starttls = $cmd('STARTTLS');
        if (strpos($starttls, '220') === 0) {
            @stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            $cmd('EHLO ' . $serverHost);
        }
    }

    $cmd('AUTH LOGIN');
    $cmd(base64_encode($user));
    $authResp = $cmd(base64_encode($pass));
    if (strpos($authResp, '235') !== 0) {
        fclose($fp);
        return ['ok' => false, 'status' => 'smtp_auth_failed'];
    }

    $cmd('MAIL FROM:<' . $fromEmail . '>');
    $cmd('RCPT TO:<' . $toEmail . '>');
    $cmd('DATA');

    $msg = "From: =?UTF-8?B?" . base64_encode($fromName) . "?= <$fromEmail>\r\n"
        . "To: <$toEmail>\r\n"
        . "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=\r\n"
        . "MIME-Version: 1.0\r\n"
        . "Content-Type: text/html; charset=UTF-8\r\n\r\n"
        . $htmlBody . "\r\n.";

    $dataResp = $cmd($msg);
    $cmd('QUIT');
    fclose($fp);

    $ok = strpos($dataResp, '250') === 0;
    return ['ok' => $ok, 'status' => $ok ? 'sent_smtp' : 'smtp_send_failed'];
}
