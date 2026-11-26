<?php
declare(strict_types=1);

/**
 * Model = ONE Saha+ account (a row of the table `user`).
 * Only private attributes, getters / setters and fromArray(): no SQL here
 * (every query is in the controllers – see Controller.php).
 */
final class User
{
    public const ROLE_LABELS = ['patient' => 'Patient', 'therapist' => 'Therapist', 'admin' => 'Administrator'];
    public const STATUS_LABELS = ['pending' => 'Pending e-mail confirmation', 'active' => 'Active', 'blocked' => 'Blocked'];

    // ------------------------------------------------------------ ATTRIBUTES

    private int $id = 0;
    private string $firstName = '';
    private string $lastName = '';
    private string $email = '';
    private ?string $phone = null;
    private string $passwordHash = '';
    private string $role = 'patient';
    private string $status = 'pending';
    private ?string $bloodType = null;
    private ?string $birthDate = null;
    private ?string $emailVerifiedAt = null;
    private ?string $phoneVerifiedAt = null;
    private ?string $faceDescriptor = null;
    private ?string $faceEnrolledAt = null;
    private ?string $lastLoginAt = null;
    private string $createdAt = '';
    private string $updatedAt = '';

    // ------------------------------------------------------------ GETTERS

    public function getId(): int { return $this->id; }
    public function getFirstName(): string { return $this->firstName; }
    public function getLastName(): string { return $this->lastName; }
    public function getEmail(): string { return $this->email; }
    public function getPhone(): ?string { return $this->phone; }
    public function getPasswordHash(): string { return $this->passwordHash; }
    public function getRole(): string { return $this->role; }
    public function getStatus(): string { return $this->status; }
    public function getBloodType(): ?string { return $this->bloodType; }
    public function getBirthDate(): ?string { return $this->birthDate; }
    public function getEmailVerifiedAt(): ?string { return $this->emailVerifiedAt; }
    public function getPhoneVerifiedAt(): ?string { return $this->phoneVerifiedAt; }
    public function getFaceDescriptor(): ?string { return $this->faceDescriptor; }
    public function getFaceEnrolledAt(): ?string { return $this->faceEnrolledAt; }
    public function getLastLoginAt(): ?string { return $this->lastLoginAt; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getUpdatedAt(): string { return $this->updatedAt; }

    // computed getters (no database access)
    public function getFullName(): string { return $this->firstName . ' ' . $this->lastName; }
    public function getInitials(): string { return mb_strtoupper(mb_substr($this->firstName, 0, 1) . mb_substr($this->lastName, 0, 1)); }
    public function getRoleLabel(): string { return self::ROLE_LABELS[$this->role] ?? $this->role; }
    public function getStatusLabel(): string { return self::STATUS_LABELS[$this->status] ?? $this->status; }
    public function hasFace(): bool { return $this->faceDescriptor !== null; }

    // ------------------------------------------------------------ SETTERS

    public function setId(int $id): void { $this->id = $id; }
    public function setFirstName(string $firstName): void { $this->firstName = $firstName; }
    public function setLastName(string $lastName): void { $this->lastName = $lastName; }
    public function setEmail(string $email): void { $this->email = mb_strtolower(trim($email)); }
    public function setPhone(?string $phone): void { $this->phone = $phone; }
    public function setPasswordHash(string $passwordHash): void { $this->passwordHash = $passwordHash; }
    public function setRole(string $role): void { $this->role = $role; }
    public function setStatus(string $status): void { $this->status = $status; }
    public function setBloodType(?string $bloodType): void { $this->bloodType = $bloodType; }
    public function setBirthDate(?string $birthDate): void { $this->birthDate = $birthDate; }
    public function setEmailVerifiedAt(?string $date): void { $this->emailVerifiedAt = $date; }
    public function setPhoneVerifiedAt(?string $date): void { $this->phoneVerifiedAt = $date; }
    public function setFaceDescriptor(?string $json): void { $this->faceDescriptor = $json; }
    public function setFaceEnrolledAt(?string $date): void { $this->faceEnrolledAt = $date; }
    public function setLastLoginAt(?string $date): void { $this->lastLoginAt = $date; }
    public function setCreatedAt(string $date): void { $this->createdAt = $date; }
    public function setUpdatedAt(string $date): void { $this->updatedAt = $date; }

    // ------------------------------------------------------------ CONVERT ARRAY (SQL row) TO OBJECT

    /** @param array<string, mixed> $row */
    public static function fromArray(array $row): self
    {
        $user = new self();
        $user->setId((int)($row['id'] ?? 0));
        $user->setFirstName((string)($row['first_name'] ?? ''));
        $user->setLastName((string)($row['last_name'] ?? ''));
        $user->setEmail((string)($row['email'] ?? ''));
        $user->setPhone($row['phone'] ?? null);
        $user->setPasswordHash((string)($row['password_hash'] ?? ''));
        $user->setRole((string)($row['role'] ?? 'patient'));
        $user->setStatus((string)($row['status'] ?? 'pending'));
        $user->setBloodType($row['blood_type'] ?? null);
        $user->setBirthDate($row['birth_date'] ?? null);
        $user->setEmailVerifiedAt($row['email_verified_at'] ?? null);
        $user->setPhoneVerifiedAt($row['phone_verified_at'] ?? null);
        $user->setFaceDescriptor($row['face_descriptor'] ?? null);
        $user->setFaceEnrolledAt($row['face_enrolled_at'] ?? null);
        $user->setLastLoginAt($row['last_login_at'] ?? null);
        $user->setCreatedAt((string)($row['created_at'] ?? ''));
        $user->setUpdatedAt((string)($row['updated_at'] ?? ''));
        return $user;
    }
}
