<?php
declare(strict_types=1);

/** Back Office home: statistics + latest activity (admins only). */
final class DashboardController extends Controller
{
    public function index(): void
    {
        AuthController::requirePermission('backoffice.access');
        $this->render('admin/dashboard', [
            'title' => 'Dashboard', 'currentPage' => 'admin-dashboard',
            'stats' => $this->stats(),
            'activity' => AuthController::can('logs.view') ? $this->latestActivity(12) : [],
            'services' => [
                ['Gmail (e-mails)', (new Mailer())->isConfigured()],
                ['Twilio (SMS)', (new Sms())->isConfigured()],
                ['reCAPTCHA v3', Recaptcha::isEnabled()],
            ],
            'security' => [
                'maxFailures' => (int)Config::get('security.max_login_failures'),
                'idleMinutes' => (int)Config::get('security.session_idle_minutes'),
            ],
        ], 'back');
    }

    /** @return array{total: int, patient: int, therapist: int, admin: int, active: int, pending: int, blocked: int, face: int, new7: int} */
    private function stats(): array
    {
        $row = $this->db->query(
            "SELECT COUNT(*) total,
                    COALESCE(SUM(role = 'patient'), 0) patient, COALESCE(SUM(role = 'therapist'), 0) therapist, COALESCE(SUM(role = 'admin'), 0) admin,
                    COALESCE(SUM(status = 'active'), 0) active, COALESCE(SUM(status = 'pending'), 0) pending, COALESCE(SUM(status = 'blocked'), 0) blocked,
                    COALESCE(SUM(face_descriptor IS NOT NULL), 0) face,
                    COALESCE(SUM(created_at >= NOW() - INTERVAL 7 DAY), 0) new7
             FROM user"
        )->fetch();
        return array_map('intval', $row);
    }
}
