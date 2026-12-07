<?php
declare(strict_types=1);

/**
 * Moderation status of a Facility proposed by a user (PHP 8.1 enumeration).
 *
 * Advanced business rule "moderation":
 *   - a row added by an administrator is APPROVED immediately;
 *   - a row proposed by a user from the Front Office starts as PENDING;
 *   - an administrator then APPROVES it (it becomes public) or REJECTS it with a reason;
 *   - the author can correct a rejected proposal: it goes back to PENDING.
 * Only APPROVED facilities are shown on the public map and on the specialty pages.
 */
enum Status: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Waiting for review',
            self::Approved => 'Approved',
            self::Rejected => 'Rejected',
        };
    }

    /** CSS class of the coloured badge shown next to the status. */
    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'sp-badge sp-badge--warn',
            self::Approved => 'sp-badge sp-badge--info',
            self::Rejected => 'sp-badge sp-badge--danger',
        };
    }

    /** The author may still change (or delete) a proposal only while it is not approved. */
    public function isEditableByAuthor(): bool
    {
        return $this !== self::Approved;
    }
}
