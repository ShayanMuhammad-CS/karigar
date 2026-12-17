<?php

namespace App\Controllers;

use App\Models\BookingModel;
use App\Models\ComplaintModel;
use App\Models\JobRequestModel;
use App\Models\MessageModel;
use App\Models\NotificationModel;
use App\Models\ProviderProfileModel;
use App\Models\QuotationModel;
use App\Models\ReviewModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use Config\Database;

class ProviderBookingController extends BaseController
{
    public function index(): string
    {
        $userId       = (int) session()->get('user_id');
        $profile      = (new ProviderProfileModel())->findByUserId($userId);
        $statusFilter = trim((string) ($this->request->getGet('status') ?? ''));

        $bookings = $profile !== null
            ? (new BookingModel())->getProviderBookings((int) $profile['id'], $statusFilter)
            : [];

        return view('provider/bookings/index', [
            'title'        => 'My Bookings — Karigar',
            'bookings'     => $bookings,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function show(int $bookingId): string
    {
        $booking = $this->loadOwnedBooking($bookingId);

        return view('provider/bookings/show', [
            'title'      => 'Booking #' . $bookingId . ' — Karigar',
            'booking'    => $booking,
            'messages'   => (new MessageModel())->getForBooking($bookingId),
            'review'     => (new ReviewModel())->findByBookingId($bookingId),
            'complaints' => (new ComplaintModel())->getForBooking($bookingId),
        ]);
    }

    public function accept(int $bookingId): RedirectResponse
    {
        $booking = $this->loadOwnedBooking($bookingId);

        if ($booking['status'] !== 'pending') {
            return redirect()->to('/provider/bookings/' . $bookingId)
                ->with('error', 'Only pending bookings can be accepted.');
        }

        $db             = Database::connect();
        $bookingModel   = new BookingModel();
        $quotationModel = new QuotationModel();
        $jobModel       = new JobRequestModel();

        $db->transStart();

        $bookingModel->update($bookingId, ['status' => 'accepted']);
        $quotationModel->update((int) $booking['quotation_id'], ['status' => 'accepted']);
        $quotationModel->closeCompetingQuotations((int) $booking['job_request_id'], (int) $booking['quotation_id']);
        $jobModel->update((int) $booking['job_request_id'], ['status' => 'booked']);

        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->to('/provider/bookings/' . $bookingId)
                ->with('error', 'Could not accept booking. Please try again.');
        }

        (new NotificationModel())->notify(
            (int) $booking['customer_id'],
            'Booking #' . $bookingId . ' Accepted',
            $booking['provider_name'] . ' accepted your booking for "' . $booking['job_title'] . '".'
        );

        return redirect()->to('/provider/bookings/' . $bookingId)
            ->with('success', 'Booking accepted! Competing quotations have been closed.');
    }

    public function decline(int $bookingId): RedirectResponse
    {
        $booking = $this->loadOwnedBooking($bookingId);

        if ($booking['status'] !== 'pending') {
            return redirect()->to('/provider/bookings/' . $bookingId)
                ->with('error', 'Only pending bookings can be declined.');
        }

        $db             = Database::connect();
        $bookingModel   = new BookingModel();
        $quotationModel = new QuotationModel();
        $jobModel       = new JobRequestModel();
        $job            = $jobModel->find((int) $booking['job_request_id']);

        $db->transStart();

        $bookingModel->update($bookingId, ['status' => 'declined']);
        $quotationModel->update((int) $booking['quotation_id'], ['status' => 'declined']);

        $nextJobStatus = (is_array($job) && strtotime((string) $job['expires_at']) > time()) ? 'open' : 'expired';
        $jobModel->update((int) $booking['job_request_id'], ['status' => $nextJobStatus]);

        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->to('/provider/bookings/' . $bookingId)
                ->with('error', 'Could not decline booking. Please try again.');
        }

        (new NotificationModel())->notify(
            (int) $booking['customer_id'],
            'Booking #' . $bookingId . ' Declined',
            $booking['provider_name'] . ' declined your booking for "' . $booking['job_title'] . '". You can select another quotation.'
        );

        return redirect()->to('/provider/bookings/' . $bookingId)
            ->with('success', 'Booking declined. The customer can now select another valid quotation.');
    }

    public function start(int $bookingId): RedirectResponse
    {
        $booking = $this->loadOwnedBooking($bookingId);

        if ($booking['status'] !== 'accepted') {
            return redirect()->to('/provider/bookings/' . $bookingId)
                ->with('error', 'Only accepted bookings can be marked as in progress.');
        }

        (new BookingModel())->update($bookingId, ['status' => 'in_progress']);

        (new NotificationModel())->notify(
            (int) $booking['customer_id'],
            'Booking #' . $bookingId . ' In Progress',
            $booking['provider_name'] . ' started work on "' . $booking['job_title'] . '".'
        );

        return redirect()->to('/provider/bookings/' . $bookingId)
            ->with('success', 'Booking marked as In Progress.');
    }

    public function complete(int $bookingId): RedirectResponse
    {
        $booking = $this->loadOwnedBooking($bookingId);

        if (! in_array($booking['status'], ['accepted', 'in_progress'], true)) {
            return redirect()->to('/provider/bookings/' . $bookingId)
                ->with('error', 'Only accepted or in-progress bookings can be marked completed.');
        }

        (new BookingModel())->update($bookingId, ['status' => 'completed']);

        (new NotificationModel())->notify(
            (int) $booking['customer_id'],
            'Booking #' . $bookingId . ' Completed',
            $booking['provider_name'] . ' marked "' . $booking['job_title'] . '" as completed. You can now leave a review.'
        );

        return redirect()->to('/provider/bookings/' . $bookingId)
            ->with('success', 'Booking marked as Completed!');
    }

    private function loadOwnedBooking(int $bookingId): array
    {
        $userId  = (int) session()->get('user_id');
        $profile = (new ProviderProfileModel())->findByUserId($userId);
        $booking = (new BookingModel())->getDetailedBooking($bookingId);

        if ($booking === null || $profile === null || (int) $booking['provider_id'] !== (int) $profile['id']) {
            throw PageNotFoundException::forPageNotFound('Booking not found.');
        }

        return $booking;
    }
}
