<?php

declare(strict_types=1);

namespace App\Controller;

use App\Exceptions\SlotUnavailableException;
use App\Models\Booking;
use App\Repository\BookingRepository;
use App\Repository\TutorRepository;
use App\Support\Auth;
use App\Support\Session;
use App\Support\Translator;
use App\Validation\BookingValidator;

final class BookingController extends AppController
{
    public function __construct(
        private readonly TutorRepository $tutors,
        private readonly BookingRepository $bookings,
    ) {
    }

    public function index(): void
    {
        $tutorId = (int) ($_GET['tutor'] ?? 1);
        $tutor = $this->tutors->find($tutorId);

        if ($tutor === null) {
            $this->renderNotFound();

            return;
        }

        // Rezerwacja wymaga konta; po logowaniu wracamy do tego samego terminu.
        $this->requireLogin();
        $currentUser = Auth::user();

        $old = Session::pull('old', []);
        $errors = Session::pull('errors', []);
        $old = is_array($old) ? $old : [];
        $errors = is_array($errors) ? $errors : [];

        $selectedSlot = $this->stringValue($old, 'slot');
        if ($selectedSlot === '') {
            $selectedSlot = $this->stringValue($_GET, 'slot');
        }

        $note = $this->stringValue($old, 'note');
        if ($note === '') {
            $note = $this->stringValue($_GET, 'note');
        }

        $this->render('booking', [
            'pageTitle' => Translator::t('meta.booking_title'),
            'headerVariant' => 'minimal',
            'footerVariant' => 'minimal',
            'showBackToTop' => false,
            'tutor' => $tutor,
            'selectedSlot' => $selectedSlot,
            'note' => $note,
            'name' => $this->stringValue($old, 'name') !== ''
                ? $this->stringValue($old, 'name')
                : (string) ($currentUser['name'] ?? ''),
            'email' => $this->stringValue($old, 'email') !== ''
                ? $this->stringValue($old, 'email')
                : (string) ($currentUser['email'] ?? ''),
            'consent' => $this->stringValue($old, 'consent') === '1',
            'errors' => $errors,
            'csrfToken' => Session::csrfToken(),
        ]);
    }

    public function store(): void
    {
        $tutorId = (int) ($_POST['tutor'] ?? 0);
        $tutor = $this->tutors->find($tutorId);

        if ($tutor === null) {
            $this->renderNotFound();

            return;
        }

        $this->requireLogin('/booking?tutor=' . $tutorId);
        $currentUser = Auth::user();

        if ($currentUser === null) {
            $this->redirect('/login');
        }

        $validator = new BookingValidator();
        $data = $validator->normalize($_POST);

        // Dane właściciela rezerwacji pochodzą z sesji, nie z pola formularza.
        $data['name'] = $currentUser['name'];
        $data['email'] = $currentUser['email'];

        if (!Session::verifyCsrf($_POST['csrf_token'] ?? null)) {
            Session::flash('errors', [
                'csrf' => Translator::t('booking.csrf_error'),
            ]);
            Session::flash('old', $data);

            $this->redirect('/booking?tutor=' . $tutorId);
        }

        $errors = $validator->validate($data, $tutor);

        if ($errors !== []) {
            Session::flash('errors', $errors);
            Session::flash('old', $data);

            $this->redirect('/booking?tutor=' . $tutorId);
        }

        $booking = new Booking(
            id: 'BK-' . strtoupper(bin2hex(random_bytes(3))),
            userId: $currentUser['id'],
            tutorId: $tutor->id,
            tutorName: $tutor->name,
            topic: $tutor->topics[0] ?? 'Korepetycje z matematyki',
            price: $tutor->price,
            slot: $data['slot'],
            studentName: $data['name'],
            email: $data['email'],
            note: $data['note'],
            status: 'pending',
            createdAt: date('Y-m-d H:i:s'),
            scheduledAt: Booking::scheduledAtFromSlot($data['slot']),
        );

        try {
            $this->bookings->save($booking);
        } catch (SlotUnavailableException $exception) {
            Session::flash('errors', ['slot' => $exception->getMessage()]);
            Session::flash('old', $data);

            $this->redirect('/booking?tutor=' . $tutorId);
        }

        Session::set('last_booking_id', $booking->id);
        $this->redirect('/booking/success');
    }

    public function success(): void
    {
        $this->requireLogin();
        $bookingId = Session::get('last_booking_id');
        $booking = is_string($bookingId) ? $this->bookings->find($bookingId) : null;
        $currentUser = Auth::user();

        if ($booking === null || $booking->userId !== (int) ($currentUser['id'] ?? 0)) {
            $this->redirect('/dashboard');
        }

        $this->render('booking-success', [
            'pageTitle' => Translator::t('meta.booking_success_title'),
            'headerVariant' => 'minimal',
            'footerVariant' => 'minimal',
            'showBackToTop' => false,
            'booking' => $booking,
        ]);
    }

    private function renderNotFound(): void
    {
        http_response_code(404);
        $this->render('not-found', [
            'pageTitle' => Translator::t('meta.tutor_not_found_title'),
        ]);
    }

    /**
     * @param array<string, mixed> $source
     */
    private function stringValue(array $source, string $key): string
    {
        $value = $source[$key] ?? '';

        return is_string($value) ? trim($value) : '';
    }
}
