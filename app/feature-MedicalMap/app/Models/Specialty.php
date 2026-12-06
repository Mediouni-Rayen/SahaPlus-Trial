<?php
declare(strict_types=1);

/**
 * A medical specialty offered by facilities (table `specialty`), e.g. Cardiology, Radiology.
 * Relationship: Facility (*) ---- (*) Specialty, through the link table `facility_specialty`.
 *
 * Model = the data only (workshop MVC): private attributes, getters/setters, fromArray(). No SQL here.
 * The queries are in the controllers (trait SpecialtyQueries).
 */
final class Specialty
{
    /** Category enumeration: value stored in the database => label shown to users. */
    public const CATEGORIES = [
        'medical' => 'Medical',
        'surgical' => 'Surgical',
        'diagnostic' => 'Diagnostic',
        'emergency' => 'Emergency',
    ];

    public function __construct(
        private int $id,
        private string $name,
        private ?string $description,
        private string $category,           // one of the keys of CATEGORIES
        private string $createdAt = '',
        // Value computed by the SQL query (not a column): COUNT of the facilities offering it (LEFT JOIN)
        private int $facilityCount = 0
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

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }

    public function getCategory(): string
    {
        return $this->category;
    }

    public function setCategory(string $category): void
    {
        $this->category = $category;
    }

    public function getCreatedAt(): string
    {
        return $this->createdAt;
    }

    public function getFacilityCount(): int
    {
        return $this->facilityCount;
    }

    /* ---------- Small helpers used by the views ---------- */

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? $this->category;
    }

    /** Values of this specialty in the shape expected by the form (same keys as validateSpecialty()). */
    public function toFormData(): array
    {
        return ['name' => $this->name, 'description' => (string)$this->description, 'category' => $this->category];
    }

    /** Converts one database row (snake_case columns) into a Specialty object. */
    public static function fromArray(array $row): self
    {
        return new self(
            (int)$row['id'],
            (string)$row['name'],
            isset($row['description']) && $row['description'] !== '' ? (string)$row['description'] : null,
            (string)$row['category'],
            (string)($row['created_at'] ?? ''),
            (int)($row['facility_count'] ?? 0)
        );
    }
}
