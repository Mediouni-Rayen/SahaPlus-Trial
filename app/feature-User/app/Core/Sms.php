<?php
declare(strict_types=1);

/**
 * Sends SMS with the Twilio REST API (https://www.twilio.com/docs/sms/api).
 * Trial accounts can only send to phone numbers verified in the Twilio console.
 */
final class Sms
{
    private string $lastError = '';

    public function isConfigured(): bool
    {
        return (bool)Config::get('sms.enabled') && Config::get('sms.account_sid') !== ''
            && Config::get('sms.auth_token') !== '' && Config::get('sms.from') !== '';
    }

    public function lastError(): string
    {
        return $this->lastError;
    }

    public function send(string $toPhone, string $message): bool
    {
        if (!$this->isConfigured()) {
            $this->lastError = 'SMS is not configured (sms.* in config/app.local.php).';
            Logger::write('sms', "NOT SENT to $toPhone – {$this->lastError}");
            return false;
        }
        $sid = (string)Config::get('sms.account_sid');
        $ch = curl_init("https://api.twilio.com/2010-04-01/Accounts/$sid/Messages.json");
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query(['To' => $toPhone, 'From' => Config::get('sms.from'), 'Body' => $message]),
            CURLOPT_USERPWD => $sid . ':' . Config::get('sms.auth_token'),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
        ]);
        $response = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            $this->lastError = "Cannot reach Twilio ($curlError).";
        } elseif ($status >= 200 && $status < 300) {
            Logger::write('sms', "SENT to $toPhone");
            return true;
        } else {
            $data = json_decode((string)$response, true);
            $this->lastError = 'Twilio error ' . ($data['code'] ?? $status) . ': ' . ($data['message'] ?? 'unknown error');
            if (($data['code'] ?? 0) === 21608) {
                $this->lastError .= ' (trial accounts can only send to numbers verified in the Twilio console)';
            }
        }
        Logger::write('sms', "FAILED to $toPhone – {$this->lastError}");
        return false;
    }
}
