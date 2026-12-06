<?php
declare(strict_types=1);

final class BookingController
{
    public function index(): void
    {
        $_SESSION['booking_started_at'] = time();
        view('front/book', [
            'facilities' => Facility::all(),
            'mine' => DonationAppointment::mine(uid()),
            'sel' => (int) ($_GET['facility'] ?? 0),
            'old' => $_SESSION['old'] ?? [],
            'errors' => $_SESSION['errors'] ?? [],
        ]);
        unset($_SESSION['old'], $_SESSION['errors']);
    }

    public function book(): void
    {
        $startedAt = (int) ($_SESSION['booking_started_at'] ?? 0);
        unset($_SESSION['booking_started_at']);
        if (!empty($_POST['website']) || $startedAt === 0 || time() - $startedAt < 2) {
            $this->fail(['general' => 'Le formulaire n’a pas pu être vérifié. Rechargez la page puis réessayez.'], 'book');
        }
        $anonymous = !empty($_POST['anonymous']);
        $name = Validator::normalize($_POST['name'] ?? '');
        $contact = Validator::normalize($_POST['contact'] ?? '');
        $facilityId = filter_var($_POST['facility_id'] ?? null, FILTER_VALIDATE_INT);
        $date = Validator::normalize($_POST['date'] ?? '');
        $slot = Validator::normalize($_POST['time_slot'] ?? '');
        $maxDate = (new DateTimeImmutable('today'))->modify('+60 days')->format('Y-m-d');

        $validator = (new Validator())
            ->oneOf('bloodType', $_POST['bloodType'] ?? '', BloodStock::TYPES, 'Groupe sanguin')
            ->dateBetween('date', $date, date('Y-m-d'), $maxDate)
            ->notClosedDay('date', $date)
            ->oneOf('time_slot', $slot, DonationAppointment::SLOTS, 'Créneau');

        if ($facilityId === false || !Facility::exists((int) $facilityId)) {
            $validator->required('facility_id', '', 'Centre valide');
        }
        if (in_array($slot, DonationAppointment::SLOTS, true)) {
            $validator->slotNotPast('time_slot', $date, $slot);
        }
        if (!$anonymous) {
            $validator->name('name', $name)->contact('contact', $contact);
        }
        if (!$validator->valid()) {
            $this->fail($validator->errors(), 'book');
        }

        try {
            $code = DonationAppointment::create([
                uid(), (int) $facilityId, (string) $_POST['bloodType'], $date, $slot,
                (int) $anonymous, $anonymous ? null : $name, $anonymous ? null : $contact,
            ]);
            flash('Votre demande est enregistrée. Code de suivi : ' . $code);
            redirect('book');
        } catch (DomainException $exception) {
            $this->fail(['general' => $exception->getMessage()], 'book');
        }
    }

    private function fail(array $errors, string $route, int $id = 0): never
    {
        $_SESSION['old'] = $_POST;
        $_SESSION['errors'] = $errors;
        flash(implode(' ', $errors), 'err');
        redirect($route, $id > 0 ? ['id' => $id] : []);
    }

    public function cancel(): void
    {
        $ok = DonationAppointment::cancelDonor(input_int($_POST['id'] ?? null) ?? 0, uid());
        flash($ok ? 'Rendez-vous annulé.' : 'Annulation impossible pour ce rendez-vous.', $ok ? 'ok' : 'err');
        redirect('book');
    }

    public function edit(): void
    {
        $id = input_int($_GET['id'] ?? null) ?? 0;
        $appointment = DonationAppointment::find($id);
        $appointmentEntity = $appointment ? DonationAppointment::fromRow($appointment) : null;
        if (!$appointment || $appointment['user_id'] !== uid() || !$appointmentEntity->canBeEdited()) {
            flash('Ce rendez-vous ne peut pas être modifié.', 'err');
            redirect('book');
        }
        $old = $_SESSION['old'] ?? [];
        $errors = $_SESSION['errors'] ?? [];
        unset($_SESSION['old'], $_SESSION['errors']);
        view('front/edit_booking', [
            'appointment' => $appointment,
            'facilities' => Facility::all(),
            'slots' => DonationAppointment::SLOTS,
            'old' => $old,
            'errors' => $errors,
        ]);
    }

    public function update(): void
    {
        $id = input_int($_POST['id'] ?? null) ?? 0;
        $appointment = DonationAppointment::find($id);
        $appointmentEntity = $appointment ? DonationAppointment::fromRow($appointment) : null;
        if (!$appointment || $appointment['user_id'] !== uid() || !$appointmentEntity->canBeEdited()) {
            flash('Ce rendez-vous ne peut pas être modifié.', 'err');
            redirect('book');
        }
        $anonymous = !empty($_POST['anonymous']);
        $name = Validator::normalize($_POST['name'] ?? '');
        $contact = Validator::normalize($_POST['contact'] ?? '');
        $facilityId = filter_var($_POST['facility_id'] ?? null, FILTER_VALIDATE_INT);
        $date = Validator::normalize($_POST['date'] ?? '');
        $slot = Validator::normalize($_POST['time_slot'] ?? '');
        $maxDate = (new DateTimeImmutable('today'))->modify('+60 days')->format('Y-m-d');
        $validator = (new Validator())
            ->oneOf('bloodType', $_POST['bloodType'] ?? '', BloodStock::TYPES, 'Groupe sanguin')
            ->dateBetween('date', $date, date('Y-m-d'), $maxDate)
            ->notClosedDay('date', $date)
            ->oneOf('time_slot', $slot, DonationAppointment::SLOTS, 'Créneau');
        if ($facilityId === false || !Facility::exists((int) $facilityId)) {
            $validator->required('facility_id', '', 'Centre valide');
        }
        if (in_array($slot, DonationAppointment::SLOTS, true)) {
            $validator->slotNotPast('time_slot', $date, $slot);
        }
        if (!$anonymous) {
            $validator->name('name', $name)->contact('contact', $contact);
        }
        if (!$validator->valid()) {
            $this->fail($validator->errors(), 'booking/edit', $id);
        }
        try {
            DonationAppointment::updateDetails($id, uid(), [
                'facility_id' => (int) $facilityId,
                'bloodType' => (string) $_POST['bloodType'],
                'date' => $date,
                'time_slot' => $slot,
                'is_anonymous' => (int) $anonymous,
                'name' => $anonymous ? null : $name,
                'contact' => $anonymous ? null : $contact,
            ]);
            flash('Rendez-vous modifié.');
            redirect('book');
        } catch (DomainException $exception) {
            $this->fail(['general' => $exception->getMessage()], 'booking/edit', $id);
        }
    }

    public function delete(): void
    {
        $ok = DonationAppointment::delete(input_int($_POST['id'] ?? null) ?? 0, uid());
        flash($ok ? 'Rendez-vous supprimé.' : 'Suppression impossible.', $ok ? 'ok' : 'err');
        redirect('book');
    }

    public function track(): void
    {
        view('front/track', ['appointment' => null, 'searched' => false, 'error' => null]);
    }

    public function trackResult(): void
    {
        if (!server_rate_limit('tracking-ip', 12, 900) || !server_rate_limit('tracking-session', 8, 900, true)) {
            http_response_code(429);
            header('Retry-After: 900');
            view('front/track', ['appointment' => null, 'searched' => true, 'error' => 'Trop de recherches. Réessayez dans 15 minutes.']);
            return;
        }
        $code = strtoupper(Validator::normalize($_POST['tracking_code'] ?? ''));
        $validator = (new Validator())->trackingCode('tracking_code', $code);
        if (!$validator->valid()) {
            view('front/track', ['appointment' => null, 'searched' => true, 'error' => $validator->errors()['tracking_code']]);
            return;
        }
        $appointment = DonationAppointment::findTracking($code);
        view('front/track', ['appointment' => $appointment, 'searched' => true, 'error' => null]);
    }

    public function slots(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        $facility = filter_var($_GET['facility'] ?? null, FILTER_VALIDATE_INT);
        $date = (string) ($_GET['date'] ?? '');
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if ($facility === false || !Facility::exists((int) $facility) || !$parsed || $parsed->format('Y-m-d') !== $date) {
            http_response_code(400);
            echo json_encode(['error' => 'Centre ou date invalide.'], JSON_UNESCAPED_UNICODE);
            return;
        }
        echo json_encode(['slots' => DonationAppointment::slotAvailability((int) $facility, $date)], JSON_UNESCAPED_UNICODE);
    }
}
