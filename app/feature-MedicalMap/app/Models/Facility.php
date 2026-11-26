<?php
declare(strict_types=1);

/**
 * A healthcare facility located in Tunisia (table `facility`).
 * Relationship: one Facility has 0..* Doctors.
 *
 * Model = the data only (workshop MVC): private attributes, getters/setters, fromArray(). No SQL here.
 * The queries are in the controllers (Controller.php, FacilityAdminController, MapController).
 */
final class Facility
{
    /** FacilityType enumeration: value stored in the database => label shown to users. */
    public const TYPES = [
        'hospital' => 'Hospital',
        'clinic' => 'Clinic',
        'donation_center' => 'Donation center',
    ];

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
        private bool $isDemo             // true = fictional sample data, not a real facility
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


    /** Values of this facility in the shape expected by the form (same keys as validate()). */
    public function toFormData(): array
    {
        return [
            'name' => $this->name, 'type' => $this->type, 'address' => $this->address, 'city' => $this->city,
            'governorate' => $this->governorate, 'latitude' => (string)$this->latitude, 'longitude' => (string)$this->longitude,
            'phone' => (string)$this->phone, 'emergencyStatus' => $this->emergencyStatus, 'isDemo' => $this->isDemo,
        ];
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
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
            (bool)$row['is_demo']
        );
    }
}
