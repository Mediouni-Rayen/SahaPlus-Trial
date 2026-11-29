<?php
declare(strict_types=1);

/**
 * Back Office home: key figures, proposals waiting for review, and the coverage analysis.
 *
 * Advanced business rule "coverage analysis": for each of the 24 governorates, count the approved
 * facilities, emergency services, doctors and specialties (LEFT JOIN + GROUP BY), and flag the
 * governorates that are under-served (no emergency service, too few doctors, missing specialties).
 */
final class DashboardController extends Controller
{
    use FacilityQueries;
    use DoctorQueries;

    protected string $page = 'dashboard';
    protected string $title = 'Medical Map dashboard';
    protected array $stylesheets = ['assets/css/admin.css'];

    public function index(): void
    {
        $this->render('back/dashboard', [
            'totals' => $this->totals(),
            'pendingFacilities' => $this->searchFacilities(['status' => Status::Pending->value]),
            'pendingDoctors' => $this->searchDoctors(['status' => Status::Pending->value]),
            'coverage' => $this->coverage(),
            'doctorsBySpecialty' => $this->doctorsBySpecialty(),
            'minDoctors' => (int)rule('min_doctors_per_governorate'),
        ]);
    }

    /** @return array<string, int> key figures of the module */
    private function totals(): array
    {
        $row = $this->db()->query(
            "SELECT
                (SELECT COUNT(*) FROM facility WHERE status = 'approved') AS facilities,
                (SELECT COUNT(*) FROM facility WHERE status = 'approved' AND emergency_status = 1) AS emergencies,
                (SELECT COUNT(*) FROM doctor d JOIN facility f ON f.id = d.facility_id
                  WHERE d.status = 'approved' AND f.status = 'approved') AS doctors,
                (SELECT COUNT(*) FROM facility WHERE status = 'pending')
                  + (SELECT COUNT(*) FROM doctor WHERE status = 'pending') AS pending"
        )->fetch();
        return array_map('intval', $row);
    }

    /**
     * One line per governorate (all 24, even those without any facility).
     * @return list<array{governorate: string, facilities: int, emergencies: int, doctors: int,
     *                    specialties: list<string>, missing: list<string>, alerts: list<string>}>
     */
    private function coverage(): array
    {
        // LEFT JOIN: facilities WITHOUT doctors are kept (their doctor columns are NULL).
        $rows = $this->db()->query(
            "SELECT f.governorate,
                    COUNT(DISTINCT f.id) AS facilities,
                    COUNT(DISTINCT CASE WHEN f.emergency_status = 1 THEN f.id END) AS emergencies,
                    COUNT(DISTINCT d.id) AS doctors,
                    GROUP_CONCAT(DISTINCT d.specialty ORDER BY d.specialty SEPARATOR '|') AS specialties
             FROM facility f
             LEFT JOIN doctor d ON d.facility_id = f.id AND d.status = 'approved'
             WHERE f.status = 'approved'
             GROUP BY f.governorate"
        )->fetchAll();
        $byGovernorate = [];
        foreach ($rows as $row) {
            $byGovernorate[(string)$row['governorate']] = $row;
        }

        $minDoctors = (int)rule('min_doctors_per_governorate');
        $coverage = [];
        foreach (Governorate::names() as $name) {
            $row = $byGovernorate[$name] ?? ['facilities' => 0, 'emergencies' => 0, 'doctors' => 0, 'specialties' => null];
            $specialties = $row['specialties'] ? explode('|', (string)$row['specialties']) : [];
            $line = [
                'governorate' => $name,
                'facilities' => (int)$row['facilities'],
                'emergencies' => (int)$row['emergencies'],
                'doctors' => (int)$row['doctors'],
                'specialties' => $specialties,
                'missing' => array_values(array_diff(Doctor::SPECIALTIES, $specialties)),
                'alerts' => [],
            ];
            if ($line['facilities'] === 0) {
                $line['alerts'][] = 'No facility';
            }
            if ($line['emergencies'] === 0) {
                $line['alerts'][] = 'No emergency service';
            }
            if ($line['doctors'] < $minDoctors) {
                $line['alerts'][] = 'Fewer than ' . $minDoctors . ' doctors';
            }
            $coverage[] = $line;
        }
        // Most under-served governorates first.
        usort($coverage, fn (array $a, array $b): int => [count($b['alerts']), $a['doctors']] <=> [count($a['alerts']), $b['doctors']]);
        return $coverage;
    }

    /** @return array<string, int> specialty => number of approved doctors (0 included) */
    private function doctorsBySpecialty(): array
    {
        $counts = array_fill_keys(Doctor::SPECIALTIES, 0);
        $rows = $this->db()->query(
            "SELECT d.specialty, COUNT(*) AS total FROM doctor d JOIN facility f ON f.id = d.facility_id
             WHERE d.status = 'approved' AND f.status = 'approved' GROUP BY d.specialty"
        )->fetchAll();
        foreach ($rows as $row) {
            $counts[(string)$row['specialty']] = (int)$row['total'];
        }
        arsort($counts);
        return $counts;
    }
}
