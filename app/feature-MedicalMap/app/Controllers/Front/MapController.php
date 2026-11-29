<?php
declare(strict_types=1);

/** Front Office: the public Medical Map page and the data it loads. */
final class MapController extends Controller
{
    protected string $layout = 'layout_front';
    protected string $page = 'health-map';      // key of "Health Map" in shared/config/menu.php
    protected string $title = 'Medical Map';
    protected array $stylesheets = ['assets/css/map.css'];
    protected array $scripts = ['assets/js/map.js'];
    protected array $externalStylesheets = ['https://unpkg.com/leaflet@1.9.4/dist/leaflet.css'];
    protected array $externalScripts = ['https://unpkg.com/leaflet@1.9.4/dist/leaflet.js'];

    /** The map page: filters + empty map. The markers are loaded afterwards by assets/js/map.js. */
    public function index(): void
    {
        // Governorates with the centre of each one, so the map can zoom on the chosen governorate.
        $governorates = [];
        foreach (Governorate::names() as $name) {
            $governorates[$name] = Governorate::center($name);
        }

        $this->render('front/map', [
            'specialties' => Doctor::SPECIALTIES,
            'types' => Facility::TYPES,
            'governorates' => $governorates,
            'citiesByGovernorate' => $this->citiesByGovernorate(),
            'mapConfig' => require __DIR__ . '/../../../config/map.php',
            'dataUrl' => base_url('index.php?page=map-data'),
        ]);
    }

    /**
     * JSON answer for the map: the facilities matching the filters, each with its doctors.
     * Example: index.php?page=map-data&specialty=Dermatology&types[]=clinic&governorate=Tunis
     */
    public function data(): void
    {
        $specialty = trim((string)($_GET['specialty'] ?? ''));
        $governorate = (string)($_GET['governorate'] ?? '');
        $filters = [
            'specialty' => mb_substr($specialty, 0, 60),
            'types' => is_array($_GET['types'] ?? null) ? array_map('strval', $_GET['types']) : [],
            'governorate' => $governorate,
            'city' => mb_substr(trim((string)($_GET['city'] ?? '')), 0, 80),
        ];

        // A place that is not one of the 24 governorates gives no result at all (Tunisia only).
        $knownPlace = $governorate === '' || Governorate::exists($governorate);
        $facilities = $knownPlace ? $this->searchFacilities($filters) : [];

        // Group the doctors by facility: [facilityId => list of doctors]
        $doctorsByFacility = [];
        foreach ($this->allDoctors() as $doctor) {
            $doctorsByFacility[$doctor->getFacilityId()][] = $doctor;
        }

        $result = [];
        foreach ($facilities as $facility) {
            $doctors = [];
            foreach ($doctorsByFacility[$facility->getId()] ?? [] as $doctor) {
                $doctors[] = [
                    'name' => $doctor->fullName(),
                    'specialty' => $doctor->getSpecialty(),
                    'phone' => $doctor->getPhone(),
                    'email' => $doctor->getEmail(),
                    // true when this doctor is the reason the facility matches the specialty search
                    'match' => $filters['specialty'] !== '' && mb_stripos($doctor->getSpecialty(), $filters['specialty']) !== false,
                ];
            }
            $result[] = [
                'id' => $facility->getId(),
                'name' => $facility->getName(),
                'type' => $facility->getType(),
                'typeLabel' => $facility->typeLabel(),
                'address' => $facility->getAddress(),
                'city' => $facility->getCity(),
                'governorate' => $facility->getGovernorate(),
                'lat' => $facility->getLatitude(),
                'lng' => $facility->getLongitude(),
                'phone' => $facility->getPhone(),
                'emergency' => $facility->hasEmergency(),
                'isDemo' => $facility->isDemo(),
                'doctors' => $doctors,
            ];
        }

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['count' => count($result), 'facilities' => $result], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Facilities matching the visitor's filters. Every filter is optional and they combine (AND).
     *
     * @param array{specialty?: string, types?: list<string>, governorate?: string, city?: string} $filters
     * @return list<Facility>
     */
    private function searchFacilities(array $filters): array
    {
        $sql = 'SELECT DISTINCT f.* FROM facility f';
        $params = [];

        // Specialty: keep only the facilities that have at least one doctor with this specialty.
        $specialty = trim((string)($filters['specialty'] ?? ''));
        if ($specialty !== '') {
            $sql .= ' JOIN doctor d ON d.facility_id = f.id AND d.specialty LIKE :specialty';
            $params['specialty'] = '%' . addcslashes($specialty, '%_\\') . '%';
        }

        // Tunisia only: even if a wrong row existed, it would never be returned.
        $where = ['f.latitude BETWEEN :lat_min AND :lat_max', 'f.longitude BETWEEN :lng_min AND :lng_max'];
        $params += [
            'lat_min' => Governorate::LAT_MIN, 'lat_max' => Governorate::LAT_MAX,
            'lng_min' => Governorate::LNG_MIN, 'lng_max' => Governorate::LNG_MAX,
        ];

        // Facility types: only known types are accepted.
        $types = array_values(array_intersect((array)($filters['types'] ?? []), array_keys(Facility::TYPES)));
        if ($types !== []) {
            $placeholders = [];
            foreach ($types as $index => $type) {
                $placeholders[] = ':type' . $index;
                $params['type' . $index] = $type;
            }
            $where[] = 'f.type IN (' . implode(', ', $placeholders) . ')';
        }

        $governorate = (string)($filters['governorate'] ?? '');
        if ($governorate !== '') {
            $where[] = 'f.governorate = :governorate';
            $params['governorate'] = $governorate;
        }

        $city = trim((string)($filters['city'] ?? ''));
        if ($city !== '') {
            $where[] = 'f.city = :city';
            $params['city'] = $city;
        }

        $sql .= ' WHERE ' . implode(' AND ', $where) . ' ORDER BY f.governorate, f.name';
        $statement = $this->db()->prepare($sql);
        $statement->execute($params);
        return array_map([Facility::class, 'fromArray'], $statement->fetchAll());
    }

    /** @return array<string, list<string>> governorate => cities that have at least one facility */
    private function citiesByGovernorate(): array
    {
        $rows = $this->db()
            ->query('SELECT DISTINCT governorate, city FROM facility ORDER BY governorate, city')
            ->fetchAll();
        $cities = [];
        foreach ($rows as $row) {
            $cities[(string)$row['governorate']][] = (string)$row['city'];
        }
        return $cities;
    }

    /**
     * The shared sidebar links every module to index.php?page=coming-soon&module=KEY.
     * Our own key opens the map; the other modules show a "coming soon" message.
     */
    public function comingSoon(): void
    {
        $module = (string)(filter_input(INPUT_GET, 'module', FILTER_UNSAFE_RAW) ?: '');
        if ($module === 'health-map') {
            header('Location: ' . base_url('index.php?page=map'));
            return;
        }
        $this->page = $module;
        $this->title = 'Coming soon';
        $this->stylesheets = [];
        $this->scripts = [];
        $this->externalStylesheets = [];
        $this->externalScripts = [];
        $this->render('front/coming_soon');
    }
}
