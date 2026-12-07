<?php
declare(strict_types=1);

/**
 * A healthcare facility located in Tunisia (table `facility`).
 * Relationship: Facility (*) ---- (*) Specialty, through the link table `facility_specialty`:
 * a facility offers many specialties, a specialty is offered by many facilities.
 *
 * Model = the data only (workshop MVC): private attributes, getters/setters, fromArray(). No SQL here.
 * The queries are in the controllers (trait FacilityQueries).
 */
final class Facility
{
    /** FacilityType enumeration: value stored in the database => label shown to users. */
    public const TYPES = [
        'hospital' => 'Hospital',
        'clinic' => 'Clinic',
        'donation_center' => 'Donation center',
    ];

    /** Simple business rule: only these types can have an emergency service. */
    public const TYPES_WITH_EMERGENCY = ['hospital', 'clinic'];

    /** Simple business rule: these types must offer at least one specialty; the others offer none. */
    public const TYPES_WITH_SPECIALTIES = ['hospital', 'clinic'];

    /** @var list<Specialty> the specialties this facility offers (filled by the controller from facility_specialty) */
    private array $specialties = [];

    public function __construct(
        private int $id,
        private string $name,
        private string $type,            // one of the keys of TYPES
        private string $address,
        private string $city,
        private string $governorate,     // one of Governorate::names()
        private float $latitude,
        private float $longitude,
        private ?string $phone,
        private bool $emergencyStatus,   // true = has an emergency service
        private bool $isDemo,            // true = fictional sample data, not a real facility
        private Status $status = Status::Approved,
        private ?int $submittedBy = null,         // id of the user who proposed it (null = added by an admin)
        private ?string $rejectionReason = null,
        private string $createdAt = '',
        // Values computed by the SQL query (they are not columns of the table):
        private int $specialtyCount = 0,          // COUNT of its specialties, from a LEFT JOIN
        private ?float $distanceKm = null         // distance to the visitor (Haversine formula), "near me" search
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

    public function getType(): string
    {
        return $this->type;
    }

    public function setType(string $type): void
    {
        $this->type = $type;
    }

    public function getAddress(): string
    {
        return $this->address;
    }

    public function setAddress(string $address): void
    {
        $this->address = $address;
    }

    public function getCity(): string
    {
        return $this->city;
    }

    public function setCity(string $city): void
    {
        $this->city = $city;
    }

    public function getGovernorate(): string
    {
        return $this->governorate;
    }

    public function setGovernorate(string $governorate): void
    {
        $this->governorate = $governorate;
    }

    public function getLatitude(): float
    {
        return $this->latitude;
    }

    public function setLatitude(float $latitude): void
    {
        $this->latitude = $latitude;
    }

    public function getLongitude(): float
    {
        return $this->longitude;
    }

    public function setLongitude(float $longitude): void
    {
        $this->longitude = $longitude;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function setPhone(?string $phone): void
    {
        $this->phone = $phone;
    }

    public function hasEmergency(): bool
    {
        return $this->emergencyStatus;
    }

    public function setEmergencyStatus(bool $emergencyStatus): void
    {
        $this->emergencyStatus = $emergencyStatus;
    }

    public function isDemo(): bool
    {
        return $this->isDemo;
    }

    public function setIsDemo(bool $isDemo): void
    {
        $this->isDemo = $isDemo;
    }

    public function getStatus(): Status
    {
        return $this->status;
    }

    public function setStatus(Status $status): void
    {
        $this->status = $status;
    }

    public function getSubmittedBy(): ?int
    {
        return $this->submittedBy;
    }

    public function setSubmittedBy(?int $submittedBy): void
    {
        $this->submittedBy = $submittedBy;
    }

    public function getRejectionReason(): ?string
    {
        return $this->rejectionReason;
    }

    public function setRejectionReason(?string $rejectionReason): void
    {
        $this->rejectionReason = $rejectionReason;
    }

    public function getCreatedAt(): string
    {
        return $this->createdAt;
    }

    public function getSpecialtyCount(): int
    {
        return $this->specialties !== [] ? count($this->specialties) : $this->specialtyCount;
    }

    /** @return list<Specialty> */
    public function getSpecialties(): array
    {
        return $this->specialties;
    }

    /** @param list<Specialty> $specialties */
    public function setSpecialties(array $specialties): void
    {
        $this->specialties = $specialties;
    }

    /** @return list<int> ids of the specialties it offers (for the checkboxes of the form) */
    public function getSpecialtyIds(): array
    {
        return array_map(fn (Specialty $specialty): int => $specialty->getId(), $this->specialties);
    }

    public function getDistanceKm(): ?float
    {
        return $this->distanceKm;
    }

    /* ---------- Small helpers used by the views ---------- */

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function isApproved(): bool
    {
        return $this->status === Status::Approved;
    }

    /** Values of this facility in the shape expected by the forms (same keys as validateFacility()). */
    public function toFormData(): array
    {
        return [
            'name' => $this->name, 'type' => $this->type, 'address' => $this->address, 'city' => $this->city,
            'governorate' => $this->governorate, 'latitude' => (string)$this->latitude, 'longitude' => (string)$this->longitude,
            'phone' => (string)$this->phone, 'emergencyStatus' => $this->emergencyStatus, 'isDemo' => $this->isDemo,
            'specialtyIds' => $this->getSpecialtyIds(),
        ];
    }

    /** Converts one database row (snake_case columns) into a Facility object. */
    public static function fromArray(array $row): self
    {
        return new self(
            (int)$row['id'],
            (string)$row['name'],
            (string)$row['type'],
            (string)$row['address'],
            (string)$row['city'],
            (string)$row['governorate'],
            (float)$row['latitude'],
            (float)$row['longitude'],
            $row['phone'] !== null ? (string)$row['phone'] : null,
            (bool)$row['emergency_status'],
            (bool)$row['is_demo'],
            Status::tryFrom((string)($row['status'] ?? '')) ?? Status::Approved,
            isset($row['submitted_by']) ? (int)$row['submitted_by'] : null,
            isset($row['rejection_reason']) ? (string)$row['rejection_reason'] : null,
            (string)($row['created_at'] ?? ''),
            (int)($row['specialty_count'] ?? 0),
            isset($row['distance_km']) ? (float)$row['distance_km'] : null
        );
    }
}
