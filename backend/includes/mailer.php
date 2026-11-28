<?php
declare(strict_types=1);

function send_app_mail(string $to, string $subject, string $body): bool
{
    $directory = dirname(__DIR__, 2) . '/storage/mail';
    if (!is_dir($directory)) {
        mkdir($directory, 0775, true);
    }

    $safeName = preg_replace('/[^a-z0-9@.]+/i', '_', $to) ?: 'message';
    $file = $directory . '/' . date('Ymd-His') . '-' . $safeName . '.txt';
    $contents = "To: {$to}\r\nSubject: {$subject}\r\nDate: " . date('c') . "\r\n\r\n{$body}\r\n";
    file_put_contents($file, $contents);

    $headers = implode("\r\n", [
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'From: AJCE Events <events@amaljyothi.ac.in>',
    ]);

    return @mail($to, $subject, $body, $headers);
}
