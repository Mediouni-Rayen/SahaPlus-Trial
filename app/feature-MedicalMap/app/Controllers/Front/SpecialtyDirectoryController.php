<?php
declare(strict_types=1);

/**
 * Front Office: the specialties, and for each one the facilities that offer it.
 * Both pages read the many-to-many relationship facility – facility_specialty – specialty.
 */
final class SpecialtyDirectoryController extends Controller
{
    use SpecialtyQueries;
    use FacilityQueries;

    protected string $layout = 'layout_front';
    protected string $page = 'health-map';
    protected string $title = 'Specialties';
    protected array $stylesheets = ['assets/css/map.css'];
    protected array $scripts = [];

    /** All the specialties, by category, with the number of public facilities offering each one. */
    public function index(): void
    {
        $filters = [
            'publicOnly' => true,
            'text' => mb_substr(trim((string)($_GET['q'] ?? '')), 0, 60),
            'category' => (string)($_GET['category'] ?? ''),
        ];
        $this->render('front/specialties', [
            'specialties' => $this->searchSpecialties($filters),
            'filters' => $filters,
        ]);
    }

    /** One specialty and the approved facilities that offer it (index.php?page=specialty&id=...&governorate=...). */
    public function show(): void
    {
        $specialty = $this->findSpecialty($this->idFrom($_GET));
        if ($specialty === null) {
            http_response_code(404);
            $this->title = 'Specialty not found';
            $this->render('front/not_found', ['message' => 'This specialty does not exist.']);
            return;
        }
        $governorate = (string)($_GET['governorate'] ?? '');
        $this->title = $specialty->getName();
        $this->render('front/specialty', [
            'specialty' => $specialty,
            'governorate' => Governorate::exists($governorate) ? $governorate : '',
            'governorates' => Governorate::names(),
            'facilities' => $this->searchFacilities([
                'publicOnly' => true, 'specialtyId' => $specialty->getId(), 'governorate' => $governorate, 'withSpecialties' => true,
            ]),
        ]);
    }
}
