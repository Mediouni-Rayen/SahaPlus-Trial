<?php
declare(strict_types=1);

/**
 * An organ or body part displayed on the Body Atlas (table `organ`).
 * Relationship: one Organ (1) has 0..* Symptoms.
 *
 * Model = data only (workshop MVC): private attributes, getters/setters, fromArray().
 * SQL queries live in the controllers (Controller.php, OrganAdminController, BodyAtlasController).
 */
final class Organ
{
    /** System layers offered on the Body Atlas and in the Back Office form. */
    public const SYSTEMS = [
        'vital' => 'Vital organs',
        'muscular' => 'Muscular & Skeletal',
        'nervous' => 'Mental & Nervous',
    ];

    /** Common medical specialties offered in the Back Office form. */
    public const SPECIALTIES = [
        'Cardiology',
        'Gastroenterology',
        'Hepatology',
        'Nephrology',
        'Neurology',
        'Ophthalmology',
        'Orthopedics',
        'Pulmonology',
        'Dermatology',
        'Endocrinology',
        'General medicine',
    ];

    public function __construct(
        private int $id,
        private string $slug,
        private string $name,
        private string $system,
        private string $description,
        private string $function,
        private string $vitals,
        private string $preventionTips,
        private string $redFlags,
        private string $specialty,
        private string $image = '',
        private int $hotspotX = 150,
        private int $hotspotY = 300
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

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function setSlug(string $slug): void
    {
        $this->slug = $slug;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function getSystem(): string
    {
        return $this->system;
    }

    public function setSystem(string $system): void
    {
        $this->system = $system;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): void
    {
        $this->description = $description;
    }

    public function getFunction(): string
    {
        return $this->function;
    }

    public function setFunction(string $function): void
    {
        $this->function = $function;
    }

    public function getVitals(): string
    {
        return $this->vitals;
    }

    public function setVitals(string $vitals): void
    {
        $this->vitals = $vitals;
    }

    public function getPreventionTips(): string
    {
        return $this->preventionTips;
    }

    public function setPreventionTips(string $preventionTips): void
    {
        $this->preventionTips = $preventionTips;
    }

    public function getRedFlags(): string
    {
        return $this->redFlags;
    }

    public function setRedFlags(string $redFlags): void
    {
        $this->redFlags = $redFlags;
    }

    public function getSpecialty(): string
    {
        return $this->specialty;
    }

    public function setSpecialty(string $specialty): void
    {
        $this->specialty = $specialty;
    }

    public function getImage(): string
    {
        return $this->image;
    }

    public function setImage(string $image): void
    {
        $this->image = $image;
    }

    public function getHotspotX(): int
    {
        return $this->hotspotX;
    }

    public function setHotspotX(int $hotspotX): void
    {
        $this->hotspotX = $hotspotX;
    }

    public function getHotspotY(): int
    {
        return $this->hotspotY;
    }

    public function setHotspotY(int $hotspotY): void
    {
        $this->hotspotY = $hotspotY;
    }

    /* ---------- Helper methods for views ---------- */

    public function systemLabel(): string
    {
        return self::SYSTEMS[$this->system] ?? $this->system;
    }

    /**
     * Parses `vitals` lines ("Label: Value") into [label, value] pairs for the Front Office cards.
     * @return list<array{0: string, 1: string}>
     */
    public function vitalsList(): array
    {
        $pairs = [];
        foreach (self::splitLines($this->vitals) as $line) {
            if (str_contains($line, ':')) {
                [$label, $value] = explode(':', $line, 2);
                $pairs[] = [trim($label), trim($value)];
            } else {
                $pairs[] = [$line, 'Healthy range'];
            }
        }
        return $pairs;
    }

    /**
     * @return list<string>
     */
    public function preventionTipsList(): array
    {
        return self::splitLines($this->preventionTips);
    }

    /**
     * @return list<string>
     */
    public function redFlagsList(): array
    {
        return self::splitLines($this->redFlags);
    }

    /** Values of this organ in the shape expected by the Back Office form. */
    public function toFormData(): array
    {
        return [
            'name' => $this->name,
            'slug' => $this->slug,
            'system' => $this->system,
            'specialty' => $this->specialty,
            'description' => $this->description,
            'function' => $this->function,
            'vitals' => $this->vitals,
            'preventionTips' => $this->preventionTips,
            'redFlags' => $this->redFlags,
            'image' => $this->image,
            'hotspotX' => (string)$this->hotspotX,
            'hotspotY' => (string)$this->hotspotY,
        ];
    }

    /** Converts one database row (snake_case columns) into an Organ object. */
    public static function fromArray(array $row): self
    {
        return new self(
            (int)$row['id'],
            (string)$row['slug'],
            (string)$row['name'],
            (string)$row['system'],
            (string)$row['description'],
            (string)$row['function'],
            (string)$row['vitals'],
            (string)$row['prevention_tips'],
            (string)$row['red_flags'],
            (string)$row['specialty'],
            (string)($row['image'] ?? ''),
            (int)($row['hotspot_x'] ?? 150),
            (int)($row['hotspot_y'] ?? 300)
        );
    }

    /** @return list<string> */
    private static function splitLines(string $text): array
    {
        $lines = preg_split('/\R/u', trim($text)) ?: [];
        return array_values(array_filter(array_map('trim', $lines), static fn (string $line): bool => $line !== ''));
    }
}
