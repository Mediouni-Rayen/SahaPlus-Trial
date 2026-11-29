<?php
declare(strict_types=1);

/** The settings of the assistant (table `ai_setting`, one single row). */
final class AssistantSetting
{
    public const LANGUAGES = ['en' => 'English', 'fr' => 'Français', 'ar' => 'العربية'];

    private string $assistantName;
    private string $emergencyNumber;
    private string $welcomeMessage;
    private string $disclaimerText;
    private string $language;
    private bool $widgetEnabled;

    public function __construct(
        string $assistantName = 'Saha+ Health Assistant',
        string $emergencyNumber = '190',
        string $welcomeMessage = 'Hello, I’m Saha+. Ask me for general health information or prevention tips.',
        string $disclaimerText = 'Saha+ is educational. It does not diagnose or prescribe.',
        string $language = 'en',
        bool $widgetEnabled = true
    ) {
        $this->assistantName = $assistantName;
        $this->emergencyNumber = $emergencyNumber;
        $this->welcomeMessage = $welcomeMessage;
        $this->disclaimerText = $disclaimerText;
        $this->language = $language;
        $this->widgetEnabled = $widgetEnabled;
    }

    public function getAssistantName(): string { return $this->assistantName; }
    public function getEmergencyNumber(): string { return $this->emergencyNumber; }
    public function getWelcomeMessage(): string { return $this->welcomeMessage; }
    public function getDisclaimerText(): string { return $this->disclaimerText; }
    public function getLanguage(): string { return $this->language; }
    public function isWidgetEnabled(): bool { return $this->widgetEnabled; }

    public function setAssistantName(string $assistantName): void { $this->assistantName = $assistantName; }
    public function setEmergencyNumber(string $emergencyNumber): void { $this->emergencyNumber = $emergencyNumber; }
    public function setWelcomeMessage(string $welcomeMessage): void { $this->welcomeMessage = $welcomeMessage; }
    public function setDisclaimerText(string $disclaimerText): void { $this->disclaimerText = $disclaimerText; }
    public function setLanguage(string $language): void { $this->language = $language; }
    public function setWidgetEnabled(bool $widgetEnabled): void { $this->widgetEnabled = $widgetEnabled; }
}
