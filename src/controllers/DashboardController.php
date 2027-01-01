<?php

declare(strict_types=1);

namespace App\Controller;

use App\Models\Booking;
use App\Repository\BookingRepository;
use App\Support\Auth;
use App\Support\Session;
use App\Support\Translator;

final class DashboardController extends AppController
{
    public function __construct(private readonly BookingRepository $bookings)
    {
    }

    public function index(): void
    {
        $this->requireLogin();

        $tab = (string) ($_GET['tab'] ?? 'upcoming');

        if (!in_array($tab, ['upcoming', 'history', 'reviews'], true)) {
            $tab = 'upcoming';
        }

        $lessons = $this->lessons();
        $upcoming = array_values(array_filter(
            $lessons,
            static fn (array $lesson): bool => in_array($lesson['status'], ['pending', 'accepted'], true),
        ));
        $history = array_values(array_filter(
            $lessons,
            static fn (array $lesson): bool => in_array($lesson['status'], ['completed', 'cancelled', 'declined'], true),
        ));
        $reviews = array_values(array_filter(
            $lessons,
            static fn (array $lesson): bool => $lesson['status'] === 'completed',
        ));

        $visibleLessons = match ($tab) {
            'history' => $history,
            'reviews' => $reviews,
            default => $upcoming,
        };

        $profileErrors = Session::pull('profile_errors', []);
        $profileNotice = Session::pull('profile_notice');

        $this->render('dashboard', [
            'pageTitle' => Translator::t('meta.dashboard_title'),
            'headerVariant' => 'app',
            'footerVariant' => 'minimal',
            'showBackToTop' => false,
            'tab' => $tab,
            'lessons' => $visibleLessons,
            'reviewLesson' => $reviews[0] ?? null,
            'profileErrors' => is_array($profileErrors) ? $profileErrors : [],
            'profileNotice' => is_string($profileNotice) ? $profileNotice : null,
            'counts' => [
                'upcoming' => count($upcoming),
                'history' => count($history),
                'reviews' => count($reviews),
            ],
        ]);
    }

    /**
     * @return list<array<string, int|string|bool>>
     */
    private function lessons(): array
    {
        return array_map(
            static fn (Booking $booking): array => $booking->toDashboardArray(),
            $this->bookings->findByUser((int) Auth::id()),
        );
    }
}
