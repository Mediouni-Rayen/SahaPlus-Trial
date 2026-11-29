<?php
declare(strict_types=1);

/** Front Office: the public map, the data it loads, and the page of one facility. */
final class MapController extends Controller
{
    use FacilityQueries;
    use DoctorQueries;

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
            'facilityUrl' => base_url('index.php?page=facility&id='),
            'nearDefaultRadius' => (int)rule('near_default_radius_km'),
            'nearMaxRadius' => (int)rule('near_max_radius_km'),
        ]);
    }

    /**
     * JSON answer for the map: the APPROVED facilities matching the filters, each with its approved doctors.
     * Example: index.php?page=map-data&specialty=Dermatology&types[]=clinic&governorate=Tunis
     * "Near me": &lat=36.8&lng=10.18&radius=25[&emergency=1] -> nearest first, with the distance.
     */
    public function data(): void
    {
        $filters = [
            'publicOnly' => true,
            'specialty' => mb_substr(trim((string)($_GET['specialty'] ?? '')), 0, 60),
            'types' => is_array($_GET['types'] ?? null) ? array_map('strval', $_GET['types']) : [],
            'governorate' => (string)($_GET['governorate'] ?? ''),
            'city' => mb_substr(trim((string)($_GET['city'] ?? '')), 0, 80),
            'emergency' => !empty($_GET['emergency']),
        ];
        $errors = [];

        // A place that is not one of the 24 governorates gives no result at all (Tunisia only).
        if ($filters['governorate'] !== '' && !Governorate::exists($filters['governorate'])) {
            $errors[] = 'Unknown governorate.';
        }

        // "Near me" (advanced business rule): the point must be in Tunisia and the radius reasonable.
        $near = null;
        if (isset($_GET['lat'], $_GET['lng']) && $_GET['lat'] !== '' && $_GET['lng'] !== '') {
            $latitude = filter_var($_GET['lat'], FILTER_VALIDATE_FLOAT);
            $longitude = filter_var($_GET['lng'], FILTER_VALIDATE_FLOAT);
            $radius = filter_var($_GET['radius'] ?? rule('near_default_radius_km'), FILTER_VALIDATE_FLOAT);
            if ($latitude === false || $longitude === false || !Governorate::isInsideTunisia($latitude, $longitude)) {
                $errors[] = 'Your position is outside Tunisia: the "near me" search only works inside the country.';
            } elseif ($radius === false || $radius < 1 || $radius > rule('near_max_radius_km')) {
                $errors[] = 'Choose a distance between 1 and ' . rule('near_max_radius_km') . ' km.';
            } else {
                $near = [$latitude, $longitude];
                $filters += ['near' => $near, 'radiusKm' => $radius, 'limit' => (int)rule('near_max_results')];
            }
        }

        $facilities = $errors === [] ? $this->searchFacilities($filters) : [];

        // Doctors of these facilities, in ONE query (doctor JOIN facility), grouped by facility.
        $doctorsByFacility = [];
        if ($facilities !== []) {
            $ids = array_map(fn (Facility $facility): int => $facility->getId(), $facilities);
            foreach ($this->searchDoctors(['publicOnly' => true, 'facilityIds' => $ids]) as $doctor) {
                $doctorsByFacility[$doctor->getFacilityId()][] = $doctor;
            }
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
                'distance' => $facility->getDistanceKm() !== null ? format_distance($facility->getDistanceKm()) : null,
                'doctors' => $doctors,
            ];
        }

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['count' => count($result), 'near' => $near, 'errors' => $errors, 'facilities' => $result], JSON_UNESCAPED_UNICODE);
    }

    /** Page of one facility with its doctors (index.php?page=facility&id=...). */
    public function show(): void
    {
        $facility = $this->findFacility($this->idFrom($_GET));
        $user = $this->currentUser();
        // A facility that is not approved yet is visible only to its author and to administrators.
        $canSee = $facility !== null && ($facility->isApproved()
            || ($user !== null && ($user['role'] === 'admin' || $user['id'] === $facility->getSubmittedBy())));
        if (!$canSee) {
            http_response_code(404);
            $this->title = 'Facility not found';
            $this->render('front/not_found', ['message' => 'This facility does not exist or is not public yet.']);
            return;
        }

        $this->title = $facility->getName();
        $this->scripts = ['assets/js/facility.js'];
        $mapConfig = require __DIR__ . '/../../../config/map.php';

        $this->render('front/facility', [
            'facility' => $facility,
            'doctors' => $this->searchDoctors(['publicOnly' => true, 'facilityId' => $facility->getId()]),
            'tile' => $mapConfig['providers']['streets'],
        ]);
    }

    /**
     * The shared sidebar links every module to index.php?page=coming-soon&module=KEY.
     * Our own key opens the map; the other modules show a "coming soon" message.
     */
    public function comingSoon(): void
    {
        $module = (string)(filter_input(INPUT_GET, 'module', FILTER_UNSAFE_RAW) ?: '');
        if ($module === 'health-map') {
            $this->redirect('map');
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
