<?php
declare(strict_types=1);

/**
 * A doctor (table `doctor`).
 * Relationship: each Doctor belongs to exactly ONE Facility (foreign key facility_id).
 *
 * Model = the data only (workshop MVC): private attributes, getters/setters, fromArray(). No SQL here.
 * The queries are in the controllers (trait DoctorQueries). They read the doctor WITH its facility
 * in one query (JOIN), so a Doctor object also carries the name, city and governorate of its facility.
 */
final class Doctor
{
    /** Specialties offered in the search box and in the forms. */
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
        private int $facilityId,
        private Status $status = Status::Approved,
        private ?int $submittedBy = null,
        private ?string $rejectionReason = null,
        private string $createdAt = '',
        // Columns of the facility, read with "JOIN facility f ON f.id = d.facility_id":
        private ?string $facilityName = null,
        private ?string $facilityCity = null,
        private ?string $facilityGovernorate = null,
        private ?string $facilityType = null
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

    public function getFacilityName(): ?string
    {
        return $this->facilityName;
    }

    public function getFacilityCity(): ?string
    {
        return $this->facilityCity;
    }

    public function getFacilityGovernorate(): ?string
    {
        return $this->facilityGovernorate;
    }

    public function getFacilityType(): ?string
    {
        return $this->facilityType;
    }

    /* ---------- Small helpers used by the views ---------- */

    public function fullName(): string
    {
        return 'Dr. ' . $this->firstName . ' ' . $this->lastName;
    }

    public function isApproved(): bool
    {
        return $this->status === Status::Approved;
    }

    /** Values of this doctor in the shape expected by the forms (same keys as validateDoctor()). */
    public function toFormData(): array
    {
        return [
            'firstName' => $this->firstName, 'lastName' => $this->lastName, 'specialty' => $this->specialty,
            'phone' => (string)$this->phone, 'email' => (string)$this->email, 'facilityId' => $this->facilityId,
        ];
    }

    /** Converts one database row (snake_case columns, + facility_* columns of the JOIN) into a Doctor object. */
    public static function fromArray(array $row): self
    {
        return new self(
            (int)$row['id'],
            (string)$row['first_name'],
            (string)$row['last_name'],
            (string)$row['specialty'],
            $row['phone'] !== null ? (string)$row['phone'] : null,
            $row['email'] !== null ? (string)$row['email'] : null,
            (int)$row['facility_id'],
            Status::tryFrom((string)($row['status'] ?? '')) ?? Status::Approved,
            isset($row['submitted_by']) ? (int)$row['submitted_by'] : null,
            isset($row['rejection_reason']) ? (string)$row['rejection_reason'] : null,
            (string)($row['created_at'] ?? ''),
            isset($row['facility_name']) ? (string)$row['facility_name'] : null,
            isset($row['facility_city']) ? (string)$row['facility_city'] : null,
            isset($row['facility_governorate']) ? (string)$row['facility_governorate'] : null,
            isset($row['facility_type']) ? (string)$row['facility_type'] : null
        );
    }
}
