<?php
declare(strict_types=1);

/**
 * Sends SafeSpace SMS alerts via Twilio (using User module's `sms.*` config)
 * and always records an audit entry in `sms_notification` (safe local fallback when offline/unconfigured).
 */
final class SmsNotifier
{
    public function __construct(private PDO $db) {}

    public function notifyUser(int $recipientId, string $eventType, string $message, ?int $recordingId = null): SmsNotification
    {
        $stmt = $this->db->prepare('SELECT id, first_name, last_name, phone FROM user WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $recipientId]);
        $user = $stmt->fetch();

        $phone = is_array($user) && !empty($user['phone']) ? (string)$user['phone'] : null;
        return $this->dispatch($recordingId, $recipientId, $phone, $eventType, $message);
    }

    public function notifyTherapistOrPool(?int $therapistId, string $eventType, string $message, ?int $recordingId = null): ?SmsNotification
    {
        if ($therapistId !== null) {
            return $this->notifyUser($therapistId, $eventType, $message, $recordingId);
        }
        $row = $this->db->query(
            "SELECT id, phone FROM user WHERE role = 'therapist' AND status = 'active' ORDER BY phone IS NULL, id ASC LIMIT 1"
        )->fetch();
        if (!is_array($row)) {
            return $this->dispatch($recordingId, null, null, $eventType, $message);
        }
        $phone = !empty($row['phone']) ? (string)$row['phone'] : null;
        return $this->dispatch($recordingId, (int)$row['id'], $phone, $eventType, $message);
    }

    /**
     * Intelligent overdue follow-up reminder: scans open overdue actions and notifies each patient
     * at most once per day per recording so nobody gets spammed.
     */
    public function sendOverdueReminders(?int $therapistScopeId = null): int
    {
        $sql = "SELECT sf.id AS followup_id, sf.title, sf.due_date, sf.recording_id, r.patient_id
                FROM session_followup sf
                JOIN recording r ON r.id = sf.recording_id
                WHERE sf.status != 'completed' AND sf.due_date < CURDATE()
                  AND NOT EXISTS (
                      SELECT 1 FROM sms_notification sn
                      WHERE sn.recording_id = sf.recording_id
                        AND sn.recipient_id = r.patient_id
                        AND sn.event_type = 'followup_overdue'
                        AND DATE(sn.created_at) = CURDATE()
                  )";
        $params = [];
        if ($therapistScopeId !== null) {
            $sql .= ' AND (r.therapist_id = :tid OR r.therapist_id IS NULL)';
            $params['tid'] = $therapistScopeId;
        }
        $sql .= ' GROUP BY r.patient_id, sf.recording_id ORDER BY sf.due_date ASC LIMIT 50';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $sent = 0;
        foreach ($rows as $row) {
            $this->notifyUser(
                (int)$row['patient_id'],
                'followup_overdue',
                'Saha+ Reminder: Your care-plan action "' . $row['title'] . '" was due on ' . $row['due_date'] . '. Log in to update your progress.',
                (int)$row['recording_id']
            );
            $sent++;
        }
        return $sent;
    }

    private function dispatch(?int $recordingId, ?int $recipientId, ?string $phone, string $eventType, string $message): SmsNotification
    {
        $cleanMessage = mb_substr(trim($message), 0, 320);
        $channelStatus = 'simulated_local';
        $providerNote = 'Logged locally (SMS simulation mode active).';

        $cfg = function_exists('saha_user_config') ? (saha_user_config()['sms'] ?? []) : [];
        $twilioReady = !empty($cfg['enabled']) && !empty($cfg['account_sid']) && !empty($cfg['auth_token']) && !empty($cfg['from']);

        if ($phone === null) {
            $providerNote = 'Recipient has no phone number on profile; logged locally.';
        } elseif ($twilioReady && function_exists('curl_init')) {
            [$ok, $note] = $this->sendTwilio($cfg, $phone, $cleanMessage);
            $channelStatus = $ok ? 'sent_twilio' : 'failed';
            $providerNote = $note;
        } else {
            $providerNote = 'Twilio disabled in config/app.local.php; logged locally for demo.';
        }

        $stmt = $this->db->prepare(
            'INSERT INTO sms_notification (recording_id, recipient_id, recipient_phone, event_type, message, channel_status, provider_note)
             VALUES (:recording_id, :recipient_id, :recipient_phone, :event_type, :message, :channel_status, :provider_note)'
        );
        $stmt->execute([
            'recording_id' => $recordingId,
            'recipient_id' => $recipientId,
            'recipient_phone' => $phone,
            'event_type' => $eventType,
            'message' => $cleanMessage,
            'channel_status' => $channelStatus,
            'provider_note' => mb_substr($providerNote, 0, 255),
        ]);
        $id = (int)$this->db->lastInsertId();

        $row = $this->db->prepare(
            'SELECT s.*, u.first_name AS recipient_first_name, u.last_name AS recipient_last_name
             FROM sms_notification s LEFT JOIN user u ON u.id = s.recipient_id WHERE s.id = :id'
        );
        $row->execute(['id' => $id]);
        return SmsNotification::fromArray((array)$row->fetch());
    }

    /** @return array{0: bool, 1: string} */
    private function sendTwilio(array $cfg, string $toPhone, string $message): array
    {
        $sid = (string)$cfg['account_sid'];
        $ch = curl_init("https://api.twilio.com/2010-04-01/Accounts/$sid/Messages.json");
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query(['To' => $toPhone, 'From' => (string)$cfg['from'], 'Body' => $message]),
            CURLOPT_USERPWD => $sid . ':' . (string)$cfg['auth_token'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
        ]);
        $response = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            return [false, 'Network error: ' . $curlErr];
        }
        if ($status >= 200 && $status < 300) {
            return [true, 'Delivered via Twilio API (HTTP ' . $status . ').'];
        }
        $data = json_decode((string)$response, true);
        return [false, 'Twilio error ' . ($data['code'] ?? $status) . ': ' . ($data['message'] ?? 'unknown error')];
    }
}
