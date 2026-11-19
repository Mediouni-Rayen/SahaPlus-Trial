<?php
declare(strict_types=1);

/** Back Office: the settings of the assistant (one form). The SQL of this page is in this controller. */
final class AssistantSettingsController extends Controller
{
    protected string $page = 'assistant-settings';
    protected string $title = 'Assistant Settings';

    public function index(): void
    {
        $setting = $this->load();
        $this->showForm([
            'assistantName' => $setting->getAssistantName(),
            'emergencyNumber' => $setting->getEmergencyNumber(),
            'welcomeMessage' => $setting->getWelcomeMessage(),
            'disclaimerText' => $setting->getDisclaimerText(),
            'language' => $setting->getLanguage(),
            'widgetEnabled' => $setting->isWidgetEnabled(),
        ], []);
    }

    /** Receives the form: validates, then saves. */
    public function save(): void
    {
        $this->requirePost('assistant-settings');

        [$data, $errors] = $this->validate($_POST);
        if ($errors !== []) {
            http_response_code(422);
            $this->showForm($data, $errors);
            return;
        }

        $setting = new AssistantSetting(
            $data['assistantName'], $data['emergencyNumber'], $data['welcomeMessage'],
            $data['disclaimerText'], $data['language'], $data['widgetEnabled']
        );
        $this->store($setting);
        $this->flash('success', 'Settings saved.');
        $this->redirect('assistant-settings');
    }

    /* =====================================================================
     * SQL
     * ===================================================================== */

    /** The single settings row; the default values when the table is still empty. */
    private function load(): AssistantSetting
    {
        $row = Database::connection()->query('SELECT * FROM ai_setting WHERE id = 1')->fetch();
        if ($row === false) {
            return new AssistantSetting();
        }
        return new AssistantSetting(
            (string)$row['assistant_name'], (string)$row['emergency_number'], (string)$row['welcome_message'],
            (string)$row['disclaimer_text'], (string)$row['language'], (bool)$row['widget_enabled']
        );
    }

    private function store(AssistantSetting $setting): void
    {
        $pdo = Database::connection();
        $exists = (int)$pdo->query('SELECT COUNT(*) FROM ai_setting WHERE id = 1')->fetchColumn() > 0;
        $sql = $exists
            ? 'UPDATE ai_setting SET assistant_name = :name, emergency_number = :emergency, welcome_message = :welcome,
                      disclaimer_text = :disclaimer, language = :language, widget_enabled = :widget
               WHERE id = 1'
            : 'INSERT INTO ai_setting (id, assistant_name, emergency_number, welcome_message, disclaimer_text, language, widget_enabled)
               VALUES (1, :name, :emergency, :welcome, :disclaimer, :language, :widget)';
        $pdo->prepare($sql)->execute([
            'name' => $setting->getAssistantName(),
            'emergency' => $setting->getEmergencyNumber(),
            'welcome' => $setting->getWelcomeMessage(),
            'disclaimer' => $setting->getDisclaimerText(),
            'language' => $setting->getLanguage(),
            'widget' => $setting->isWidgetEnabled() ? 1 : 0,
        ]);
    }

    /* =====================================================================
     * Validation
     * ===================================================================== */

    /**
     * @param array<string, mixed> $input usually $_POST
     * @return array{0: array<string, mixed>, 1: array<string, string>} [clean data, errors by field]
     */
    private function validate(array $input): array
    {
        $data = [
            'assistantName' => trim((string)($input['assistantName'] ?? '')),
            'emergencyNumber' => trim((string)($input['emergencyNumber'] ?? '')),
            'welcomeMessage' => trim((string)($input['welcomeMessage'] ?? '')),
            'disclaimerText' => trim((string)($input['disclaimerText'] ?? '')),
            'language' => (string)($input['language'] ?? ''),
            'widgetEnabled' => isset($input['widgetEnabled']),   // an unticked checkbox is not sent at all
        ];
        $errors = [];

        if (text_length($data['assistantName']) < 2 || text_length($data['assistantName']) > 80) {
            $errors['assistantName'] = 'Enter a name (2 to 80 characters).';
        }
        if (preg_match('/^\d{2,8}$/', $data['emergencyNumber']) !== 1) {
            $errors['emergencyNumber'] = 'Enter the emergency number with digits only (2 to 8 digits).';
        }
        if (text_length($data['welcomeMessage']) < 5 || text_length($data['welcomeMessage']) > 255) {
            $errors['welcomeMessage'] = 'Enter a welcome message (5 to 255 characters).';
        }
        if (text_length($data['disclaimerText']) < 5 || text_length($data['disclaimerText']) > 200) {
            $errors['disclaimerText'] = 'Enter a disclaimer (5 to 200 characters).';
        }
        if (!isset(AssistantSetting::LANGUAGES[$data['language']])) {
            $errors['language'] = 'Choose a language.';
        }

        return [$data, $errors];
    }

    /** @param array<string, mixed> $values @param array<string, string> $errors */
    private function showForm(array $values, array $errors): void
    {
        $this->render('back/assistant_settings', ['values' => $values, 'errors' => $errors]);
    }
}
