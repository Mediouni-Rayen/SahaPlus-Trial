<?php
declare(strict_types=1);

/**
 * The shared sidebar links to "index.php?page=coming-soon&module=KEY".
 * From the User module, those links are sent to the right Saha+ module.
 */
final class ModuleController extends Controller
{
    private const MODULES = [
        'home' => 'feature-BodyAtlas', 'body-atlas' => 'feature-BodyAtlas', 'health-map' => 'feature-MedicalMap',
        'blood-donation' => 'feature-Sang', 'mental-health' => 'feature-Record', 'health-guide' => 'feature-AI',
    ];

    public function go(): void
    {
        $folder = self::MODULES[$this->input('module')] ?? 'feature-BodyAtlas';
        redirect(rtrim(dirname(module_path()), '/') . '/' . $folder . '/index.php');
    }

    /** index.php without ?page= : admins go to the dashboard, users to their account, visitors to login. */
    public function home(): void
    {
        $user = AuthController::currentUser();
        redirect(url($user === null ? 'login' : AuthController::homeFor($user)));
    }
}
