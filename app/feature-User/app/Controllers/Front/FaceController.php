<?php
declare(strict_types=1);

/**
 * Face recognition with the webcam (face-api.js in the browser).
 * - enroll: the logged-in user registers his face: 5 consistent captures, their average is stored
 *           (128 numbers, never a photo)
 * - login : e-mail + 3 captures -> EVERY capture must be close to the stored face (a look-alike fails)
 */
final class FaceController extends Controller
{
    public function enroll(): void
    {
        $user = AuthController::requirePermission('profile.edit');
        if (!is_post()) {
            $this->render('profile/face', [
                'title' => 'Face login', 'currentPage' => 'account', 'breadcrumb' => ['My account', 'Face login'],
                'user' => $user, 'scripts' => ['assets/js/face.js'], 'smsReady' => (new Sms())->isConfigured(),
                'faceShots' => (int)Config::get('security.face_enroll_shots', 5),
            ]);
            return;
        }
        $this->verifyCsrf();
        $captures = FaceMatcher::parseMany($_POST['descriptors'] ?? null, (int)Config::get('security.face_enroll_shots', 5));
        if ($captures === null) {
            Session::flash('error', 'No face was captured. Look at the camera and try again.');
            redirect(url('face-enroll'));
        }
        if (!FaceMatcher::isConsistent($captures)) {
            Session::flash('error', 'The captures were too different from each other. Stay alone in front of the camera, hold still, and try again.');
            redirect(url('face-enroll'));
        }
        $descriptor = FaceMatcher::average($captures);
        // the face may not belong to another account (one face = one person)
        $stmt = $this->db->prepare('SELECT face_descriptor FROM user WHERE face_descriptor IS NOT NULL AND id <> :id');
        $stmt->execute(['id' => $user->getId()]);
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $json) {
            $other = FaceMatcher::parse($json);
            if ($other !== null && FaceMatcher::isSamePerson($descriptor, $other)) {
                Session::flash('error', 'This face is already registered on another account.');
                redirect(url('face-enroll'));
            }
        }
        $this->saveFaceDescriptor($user, $descriptor);
        $this->logActivity($user->getId(), 'face_enrolled');
        Session::flash('success', 'Your face is registered. Next time, choose "Log in with my face".');
        redirect(url('profile'));
    }

    public function remove(): void
    {
        $user = AuthController::requirePermission('profile.edit');
        $this->verifyCsrf();
        $this->saveFaceDescriptor($user, null);
        $this->logActivity($user->getId(), 'face_removed');
        Session::flash('success', 'Your face data was deleted.');
        redirect(url('profile'));
    }

    public function login(): void
    {
        AuthController::requireGuest();
        if (!is_post()) {
            $this->render('auth/face_login', [
                'title' => 'Log in with my face', 'recaptchaAction' => 'face_login', 'scripts' => ['assets/js/face.js'],
                'faceShots' => (int)Config::get('security.face_login_shots', 3),
            ], 'auth');
            return;
        }
        // AJAX request sent by assets/js/face.js -> JSON answers
        if (!Csrf::isValid($_POST['_csrf'] ?? null)) {
            $this->json(['ok' => false, 'message' => 'Your session expired. Reload the page.'], 403);
        }
        $recaptcha = new Recaptcha();
        if (!$recaptcha->verify($_POST['recaptcha_token'] ?? null, 'face_login')) {
            $this->json(['ok' => false, 'message' => $recaptcha->lastError()], 422);
        }
        $v = (new Validator($_POST))->required('email', 'E-mail')->email('email');
        $captures = FaceMatcher::parseMany($_POST['descriptors'] ?? null, (int)Config::get('security.face_login_shots', 3));
        if ($v->fails() || $captures === null) {
            $this->json(['ok' => false, 'message' => $v->errors()['email'] ?? 'No face was captured.'], 422);
        }
        $email = mb_strtolower($v->value('email'));
        $locked = $this->lockedMinutes($email);
        if ($locked > 0) {
            $this->json(['ok' => false, 'message' => "Too many failed attempts. Try again in $locked min."], 429);
        }
        $user = $this->findUserByEmail($email);
        $stored = $user === null ? null : FaceMatcher::parse($user->getFaceDescriptor());
        if ($user === null || $stored === null || !FaceMatcher::allMatch($captures, $stored)) {
            $this->recordLoginAttempt($email, false, 'face');
            $this->logActivity($user?->getId(), 'login_failed', null, 'face not recognised');
            // one message for every case -> nobody can find out which e-mails have an account
            $this->json(['ok' => false, 'message' => 'Face not recognised for this e-mail. Try again with good lighting, or log in with your password '
                . '(face login must first be set up in "My account").'], 401);
        }
        if ($user->getStatus() !== 'active' || $user->getEmailVerifiedAt() === null) {
            $this->json(['ok' => false, 'message' => $user->getStatus() === 'blocked'
                ? 'Your account has been blocked.' : 'Please confirm your e-mail address first.'], 403);
        }
        $this->recordLoginAttempt($email, true, 'face');
        $redirect = AuthController::finishLogin($user);
        $this->logActivity($user->getId(), 'login_face');
        Session::flash('success', 'Welcome back, ' . $user->getFirstName() . '! (face recognised)');
        $this->json(['ok' => true, 'redirect' => $redirect]);
    }
}
