<?php
declare(strict_types=1);

/**
 * A failure of the RAG pipeline.
 *  - getMessage()  : SAFE text, may be shown to the visitor (never contains a key, URL or server detail).
 *  - getDetail()   : technical detail, for the server log only.
 *  - getReason()   : machine-readable cause, used to choose the HTTP status.
 */
final class RagException extends RuntimeException
{
    public const NOT_CONFIGURED = 'not_configured';
    public const AUTH = 'auth';
    public const RATE_LIMITED = 'rate_limited';
    public const TIMEOUT = 'timeout';
    public const UNREACHABLE = 'unreachable';
    public const BAD_RESPONSE = 'bad_response';
    public const PROVIDER = 'provider_error';
    public const DATABASE = 'database';

    private string $reason;
    private string $detail;

    public function __construct(string $reason, string $publicMessage, string $detail = '', ?Throwable $previous = null)
    {
        parent::__construct($publicMessage, 0, $previous);
        $this->reason = $reason;
        $this->detail = $detail;
    }

    public function getReason(): string { return $this->reason; }
    public function getDetail(): string { return $this->detail; }

    /** HTTP status to send to the browser. */
    public function httpStatus(): int
    {
        return match ($this->reason) {
            self::NOT_CONFIGURED => 503,
            self::RATE_LIMITED => 503,   // the provider is busy: not the visitor's fault
            self::TIMEOUT => 504,
            self::AUTH, self::UNREACHABLE, self::BAD_RESPONSE, self::PROVIDER => 502,
            default => 500,
        };
    }
}
