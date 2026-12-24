<?php
declare(strict_types=1);

/**
 * A symptom linked to an organ (table `symptom`).
 * Relationship: each Symptom belongs to exactly ONE Organ (foreign key organ_id).
 *
 * Model = data only (workshop MVC): private attributes, getters/setters, fromArray().
 * SQL queries (including JOIN with `organ`) live in the controllers.
 */
final class Symptom
{
    /** Severity levels stored in the database => label shown to users. */
    public const SEVERITIES = [
        'low' => 'Low',
        'medium' => 'Medium',
        'high' => 'High',
    ];

    public function __construct(
        private int $id,
        private string $name,
        private string $description,
        private string $severity,
        private int $organId,
        private string $organName = '',
        private string $organSlug = '',
        private string $organSpecialty = ''
    ) {}

    /* ---------- Getters / setters (attributes are private) ---------- */

    public function getId(): int
    {
        return $this->id;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): void
    {
        $this->description = $description;
    }

    public function getSeverity(): string
    {
        return $this->severity;
    }

    public function setSeverity(string $severity): void
    {
        $this->severity = $severity;
    }

    public function getOrganId(): int
    {
        return $this->organId;
    }

    public function setOrganId(int $organId): void
    {
        $this->organId = $organId;
    }

    public function getOrganName(): string
    {
        return $this->organName;
    }

    public function setOrganName(string $organName): void
    {
        $this->organName = $organName;
    }

    public function getOrganSlug(): string
    {
        return $this->organSlug;
    }

    public function setOrganSlug(string $organSlug): void
    {
        $this->organSlug = $organSlug;
    }

    public function getOrganSpecialty(): string
    {
        return $this->organSpecialty;
    }

    public function setOrganSpecialty(string $organSpecialty): void
    {
        $this->organSpecialty = $organSpecialty;
    }

    public function severityLabel(): string
    {
        return self::SEVERITIES[$this->severity] ?? ucfirst($this->severity);
    }

    /** Values of this symptom in the shape expected by the Back Office form. */
    public function toFormData(): array
    {
        return [
            'name' => $this->name,
            'description' => $this->description,
            'severity' => $this->severity,
            'organId' => $this->organId,
        ];
    }

    /**
     * Converts one database row (optionally joined with `organ`) into a Symptom object.
     */
    public static function fromArray(array $row): self
    {
        return new self(
            (int)$row['id'],
            (string)$row['name'],
            (string)$row['description'],
            (string)$row['severity'],
            (int)$row['organ_id'],
            (string)($row['organ_name'] ?? ''),
            (string)($row['organ_slug'] ?? ''),
            (string)($row['organ_specialty'] ?? '')
        );
    }
}
