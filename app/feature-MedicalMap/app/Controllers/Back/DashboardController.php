<?php
declare(strict_types=1);

/**
 * Back Office home: key figures, proposals waiting for review, and the coverage analysis.
 *
 * Advanced business rule "coverage analysis": for each of the 24 governorates, count the approved
 * facilities, the emergency services and the specialties offered (facility LEFT JOIN facility_specialty
 * LEFT JOIN specialty, GROUP BY governorate), and flag the under-served governorates
 * (no facility, no emergency service, too few specialties).
 */
final class DashboardController extends Controller
{
    use FacilityQueries;
    use SpecialtyQueries;

    protected string $page = 'dashboard';
    protected string $title = 'Medical Map dashboard';
    protected array $stylesheets = ['assets/css/admin.css'];

    public function index(): void
    {
        // Specialties with the number of APPROVED facilities offering them, most offered first.
        $specialties = $this->searchSpecialties(['publicOnly' => true]);
        usort($specialties, fn (Specialty $a, Specialty $b): int => $b->getFacilityCount() <=> $a->getFacilityCount());

        $this->render('back/dashboard', [
            'totals' => $this->totals(),
            'pendingFacilities' => $this->searchFacilities(['status' => Status::Pending->value, 'withSpecialties' => true]),
            'coverage' => $this->coverage(),
            'specialties' => $specialties,
            'minSpecialties' => (int)rule('min_specialties_per_governorate'),
        ]);
    }

    /** @return array<string, int> key figures of the module */
    private function totals(): array
    {
        $row = $this->db()->query(
            "SELECT
                (SELECT COUNT(*) FROM facility WHERE status = 'approved') AS facilities,
                (SELECT COUNT(*) FROM facility WHERE status = 'approved' AND emergency_status = 1) AS emergencies,
                (SELECT COUNT(*) FROM specialty) AS specialties,
                (SELECT COUNT(*) FROM facility WHERE status = 'pending') AS pending"
        )->fetch();
        return array_map('intval', $row);
    }

    /**
     * One line per governorate (all 24, even those without any facility).
     * @return list<array{governorate: string, facilities: int, emergencies: int,
     *                    specialties: list<string>, missing: list<string>, alerts: list<string>}>
     */
    private function coverage(): array
    {
        // Three tables joined. LEFT JOIN keeps the facilities that offer no specialty (donation centers).
        $rows = $this->db()->query(
            "SELECT f.governorate,
                    COUNT(DISTINCT f.id) AS facilities,
                    COUNT(DISTINCT CASE WHEN f.emergency_status = 1 THEN f.id END) AS emergencies,
                    GROUP_CONCAT(DISTINCT s.name ORDER BY s.name SEPARATOR '|') AS specialties
             FROM facility f
             LEFT JOIN facility_specialty fs ON fs.facility_id = f.id
             LEFT JOIN specialty s ON s.id = fs.specialty_id
             WHERE f.status = 'approved'
             GROUP BY f.governorate"
        )->fetchAll();
        $byGovernorate = [];
        foreach ($rows as $row) {
            $byGovernorate[(string)$row['governorate']] = $row;
        }

        $allNames = array_map(fn (Specialty $specialty): string => $specialty->getName(), $this->searchSpecialties());
        $minSpecialties = (int)rule('min_specialties_per_governorate');
        $coverage = [];
        foreach (Governorate::names() as $name) {
            $row = $byGovernorate[$name] ?? ['facilities' => 0, 'emergencies' => 0, 'specialties' => null];
            $offered = $row['specialties'] ? explode('|', (string)$row['specialties']) : [];
            $line = [
                'governorate' => $name,
                'facilities' => (int)$row['facilities'],
                'emergencies' => (int)$row['emergencies'],
                'specialties' => $offered,
                'missing' => array_values(array_diff($allNames, $offered)),
                'alerts' => [],
            ];
            if ($line['facilities'] === 0) {
                $line['alerts'][] = 'No facility';
            }
            if ($line['emergencies'] === 0) {
                $line['alerts'][] = 'No emergency service';
            }
            if (count($offered) < $minSpecialties) {
                $line['alerts'][] = 'Fewer than ' . $minSpecialties . ' specialties';
            }
            $coverage[] = $line;
        }
        // Most under-served governorates first, then the ones with the fewest specialties.
        usort($coverage, fn (array $a, array $b): int
            => [count($b['alerts']), count($a['specialties'])] <=> [count($a['alerts']), count($b['specialties'])]);
        return $coverage;
    }
}
