<?php
declare(strict_types=1);

/** A trusted source of health information (table `ai_source`). */
final class Source
{
    private ?int $id;
    private string $label;
    private string $url;

    public function __construct(?int $id = null, string $label = '', string $url = '#')
    {
        $this->id = $id;
        $this->label = $label;
        $this->url = $url;
    }

    public function getId(): ?int { return $this->id; }
    public function getLabel(): string { return $this->label; }
    public function getUrl(): string { return $this->url; }

    public function setId(?int $id): void { $this->id = $id; }
    public function setLabel(string $label): void { $this->label = $label; }
    public function setUrl(string $url): void { $this->url = $url; }
}
