<?php
declare(strict_types=1);

/**
 * Sends e-mails through Gmail's SMTP server (smtp.gmail.com:465, SSL).
 * Minimal SMTP client written with PHP sockets – no external library needed.
 * Needs a Gmail "App password" (not the normal Gmail password).
 */
final class Mailer
{
    private string $lastError = '';

    /** @var resource|null */
    private $socket = null;

    public function isConfigured(): bool
    {
        return (bool)Config::get('mail.enabled') && Config::get('mail.username') !== '' && Config::get('mail.password') !== '';
    }

    public function lastError(): string
    {
        return $this->lastError;
    }

    /** Sends an HTML e-mail (with a plain-text version). Returns false on failure (see lastError()). */
    public function send(string $toEmail, string $toName, string $subject, string $html, string $text): bool
    {
        if (!$this->isConfigured()) {
            $this->lastError = 'E-mail is not configured (mail.username / mail.password in config/app.local.php).';
            Logger::write('mail', "NOT SENT to $toEmail – {$this->lastError}");
            return false;
        }
        $from = (string)Config::get('mail.username');
        $fromName = (string)Config::get('mail.from_name', 'Saha+');
        try {
            $this->connect();
            $this->command('EHLO localhost', 250);
            $this->command('AUTH LOGIN', 334);
            $this->command(base64_encode($from), 334);
            $this->command(base64_encode(str_replace(' ', '', (string)Config::get('mail.password'))), 235);
            $this->command('MAIL FROM:<' . $from . '>', 250);
            $this->command('RCPT TO:<' . $toEmail . '>', [250, 251]);
            $this->command('DATA', 354);
            $this->write($this->buildMessage($from, $fromName, $toEmail, $toName, $subject, $html, $text) . "\r\n.");
            $this->expect(250);
            $this->command('QUIT', 221);
            Logger::write('mail', "SENT to $toEmail – $subject");
            return true;
        } catch (RuntimeException $e) {
            $this->lastError = $e->getMessage();
            Logger::write('mail', "FAILED to $toEmail – {$this->lastError}");
            return false;
        } finally {
            if (is_resource($this->socket)) {
                fclose($this->socket);
            }
            $this->socket = null;
        }
    }

    private function connect(): void
    {
        $host = 'ssl://' . Config::get('mail.host') . ':' . Config::get('mail.port');
        $context = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
        $socket = @stream_socket_client($host, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $context);
        if ($socket === false) {
            throw new RuntimeException("Cannot reach the mail server ($errstr).");
        }
        stream_set_timeout($socket, 15);
        $this->socket = $socket;
        $this->expect(220);
    }

    /** @param int|list<int> $expected */
    private function command(string $line, int|array $expected): void
    {
        $this->write($line);
        $this->expect($expected);
    }

    private function write(string $data): void
    {
        fwrite($this->socket, $data . "\r\n");
    }

    /** @param int|list<int> $expected */
    private function expect(int|array $expected): void
    {
        $response = '';
        while (($line = fgets($this->socket, 515)) !== false) {
            $response .= $line;
            if (isset($line[3]) && $line[3] === ' ') {   // last line of a multi-line reply
                break;
            }
        }
        $code = (int)substr($response, 0, 3);
        if (!in_array($code, (array)$expected, true)) {
            $hint = $code === 535 ? ' Check the Gmail address and the App password.' : '';
            throw new RuntimeException('SMTP error: ' . trim($response) . $hint);
        }
    }

    private function buildMessage(string $from, string $fromName, string $to, string $toName, string $subject, string $html, string $text): string
    {
        $boundary = 'b_' . bin2hex(random_bytes(8));
        $encode = fn (string $s) => '=?UTF-8?B?' . base64_encode($s) . '?=';
        $headers = [
            'Date: ' . date('r'),
            'From: ' . $encode($fromName) . " <$from>",
            'To: ' . $encode($toName) . " <$to>",
            'Subject: ' . $encode($subject),
            'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . substr(strrchr($from, '@') ?: '@localhost', 1) . '>',
            'MIME-Version: 1.0',
            "Content-Type: multipart/alternative; boundary=\"$boundary\"",
        ];
        $body = "--$boundary\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($text))
            . "--$boundary\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($html))
            . "--$boundary--";
        return implode("\r\n", $headers) . "\r\n\r\n" . $body;
    }
}
