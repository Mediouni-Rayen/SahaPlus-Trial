<?php
declare(strict_types=1);

/** Front Office: public directory of the approved doctors (doctor JOIN facility). */
final class DoctorDirectoryController extends Controller
{
    use DoctorQueries;

    protected string $layout = 'layout_front';
    protected string $page = 'health-map';
    protected string $title = 'Find a doctor';
    protected array $stylesheets = ['assets/css/map.css'];

    public function index(): void
    {
        $filters = [
            'publicOnly' => true,
            'text' => mb_substr(trim((string)($_GET['q'] ?? '')), 0, 100),
            'specialty' => (string)($_GET['specialty'] ?? ''),
            'governorate' => (string)($_GET['governorate'] ?? ''),
        ];
        $this->render('front/doctors', [
            'doctors' => $this->searchDoctors($filters),
            'filters' => $filters,
            'specialties' => Doctor::SPECIALTIES,
            'governorates' => Governorate::names(),
        ]);
    }
}
