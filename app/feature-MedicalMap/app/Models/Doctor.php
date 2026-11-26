<?php
declare(strict_types=1);

/**
 * A doctor (table `doctor`).
 * Relationship: each Doctor belongs to exactly ONE Facility (foreign key facility_id).
 *
 * Model = the data only (workshop MVC): private attributes, getters/setters, fromArray(). No SQL here.
 * The queries are in the controllers (Controller.php, DoctorAdminController, MapController).
 */
final class Doctor
{
    /** Specialties offered in the search box and in the Back Office form. */
    public const SPECIALTIES = [
        'Cardiology', 'Dentistry', 'Dermatology', 'General medicine', 'Gynecology',
        'Neurology', 'Ophthalmology', 'Orthopedics', 'Pediatrics',
    ];

    public function __construct(
        private int $id,
        private string $firstName,
        private string $lastName,
        private string $specialty,
        private ?string $phone,
        private ?string $email,
        private int $facilityId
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

    public function getFirstName(): string
    {
        return $this->firstName;
    }

    public function setFirstName(string $firstName): void
    {
        $this->firstName = $firstName;
    }

    public function getLastName(): string
    {
        return $this->lastName;
    }

    public function setLastName(string $lastName): void
    {
        $this->lastName = $lastName;
    }

    public function getSpecialty(): string
    {
        return $this->specialty;
    }

    public function setSpecialty(string $specialty): void
    {
        $this->specialty = $specialty;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function setPhone(?string $phone): void
    {
        $this->phone = $phone;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): void
    {
        $this->email = $email;
    }

    public function getFacilityId(): int
    {
        return $this->facilityId;
    }

    public function setFacilityId(int $facilityId): void
    {
        $this->facilityId = $facilityId;
    }


    /** Values of this doctor in the shape expected by the form (same keys as validate()). */
    public function toFormData(): array
    {
        return [
            'firstName' => $this->firstName, 'lastName' => $this->lastName, 'specialty' => $this->specialty,
            'phone' => (string)$this->phone, 'email' => (string)$this->email, 'facilityId' => $this->facilityId,
        ];
    }

    public function fullName(): string
    {
        return 'Dr. ' . $this->firstName . ' ' . $this->lastName;
    }

    /** Converts one database row (snake_case columns) into a Doctor object. */
    public static function fromArray(array $row): self
    {
        return new self(
            (int)$row['id'],
            (string)$row['first_name'],
            (string)$row['last_name'],
            (string)$row['specialty'],
            $row['phone'] !== null ? (string)$row['phone'] : null,
            $row['email'] !== null ? (string)$row['email'] : null,
            (int)$row['facility_id']
        );
    }
}
