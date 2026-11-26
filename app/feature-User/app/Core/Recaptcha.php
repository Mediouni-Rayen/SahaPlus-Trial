<?php
declare(strict_types=1);

/**
 * Google reCAPTCHA v3: invisible check that gives each request a score
 * (1.0 = very likely human, 0.0 = very likely a bot).
 * The browser gets a token (assets/js/recaptcha.js), the server verifies it here.
 */
final class Recaptcha
{
    private string $lastError = '';

    public static function isEnabled(): bool
    {
        return (bool)Config::get('recaptcha.enabled') && Config::get('recaptcha.site_key') !== '' && Config::get('recaptcha.secret_key') !== '';
    }

    public static function siteKey(): string
    {
        return (string)Config::get('recaptcha.site_key');
    }

    public function lastError(): string
    {
        return $this->lastError;
    }

    /** $action must match the action used in the browser (e.g. "login"). */
    public function verify(?string $token, string $action): bool
    {
        if (!self::isEnabled()) {
            return true;   // not configured yet: the forms still work (see README)
        }
        if (!is_string($token) || $token === '') {
            $this->lastError = 'The anti-robot check did not load. Reload the page and try again.';
            return false;
        }
        $ch = curl_init('https://www.google.com/recaptcha/api/siteverify');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query([
                'secret' => Config::get('recaptcha.secret_key'),
                'response' => $token,
                'remoteip' => $_SERVER['REMOTE_ADDR'] ?? '',
            ]),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
        ]);
        $response = curl_exec($ch);
        curl_close($ch);
        $data = json_decode((string)$response, true);

        if (!is_array($data)) {
            $this->lastError = 'The anti-robot service is unreachable. Try again in a moment.';
            Logger::write('recaptcha', 'unreachable');
            return false;
        }
        $ok = ($data['success'] ?? false) === true
            && ($data['action'] ?? '') === $action
            && (float)($data['score'] ?? 0) >= (float)Config::get('recaptcha.min_score', 0.5);
        if (!$ok) {
            $this->lastError = 'Our anti-robot check could not confirm you are human. Please try again.';
            Logger::write('recaptcha', "rejected action=$action score=" . ($data['score'] ?? '-') . ' errors=' . implode(',', $data['error-codes'] ?? []));
        }
        return $ok;
    }
}
