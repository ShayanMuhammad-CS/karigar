<?php

namespace App\Controllers;

use App\Models\BookingModel;
use App\Models\ComplaintModel;
use App\Models\JobRequestModel;
use App\Models\MessageModel;
use App\Models\NotificationModel;
use App\Models\QuotationModel;
use App\Models\ReviewModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use Config\Database;

class CustomerBookingController extends BaseController
{
    public function index(): string
    {
        $customerId   = (int) session()->get('user_id');
        $statusFilter = trim((string) ($this->request->getGet('status') ?? ''));

        return view('customer/bookings/index', [
            'title'        => 'My Bookings — Karigar',
            'bookings'     => (new BookingModel())->getCustomerBookings($customerId, $statusFilter),
            'statusFilter' => $statusFilter,
        ]);
    }

    public function show(int $bookingId): string
    {
        $customerId = (int) session()->get('user_id');
        $booking    = (new BookingModel())->getDetailedBooking($bookingId);

        if ($booking === null || (int) $booking['customer_id'] !== $customerId) {
            throw PageNotFoundException::forPageNotFound('Booking not found.');
        }

        return view('customer/bookings/show', [
            'title'      => 'Booking #' . $bookingId . ' — Karigar',
            'booking'    => $booking,
            'messages'   => (new MessageModel())->getForBooking($bookingId),
            'review'     => (new ReviewModel())->findByBookingId($bookingId),
            'complaints' => (new ComplaintModel())->getForBooking($bookingId),
        ]);
    }

    public function selectQuotation(int $quotationId): RedirectResponse
    {
        $customerId     = (int) session()->get('user_id');
        $jobModel       = new JobRequestModel();
        $quotationModel = new QuotationModel();
        $bookingModel   = new BookingModel();

        $jobModel->expireOverdueRequests();
        $quotationModel->expireOverdueQuotations();

        $quotation = $quotationModel->find($quotationId);
        if (! is_array($quotation)) {
            throw PageNotFoundException::forPageNotFound('Quotation not found.');
        }

        $jobId = (int) $quotation['job_request_id'];
        $job   = $jobModel->find($jobId);

        if (! is_array($job) || (int) $job['customer_id'] !== $customerId) {
            throw PageNotFoundException::forPageNotFound('Job request not found.');
        }

        if ($job['status'] !== 'open' || strtotime((string) $job['expires_at']) <= time()) {
            return redirect()->to('/customer/jobs/' . $jobId)
                ->with('error', 'This job request is no longer open for quotation selection.');
        }

        if ($quotation['status'] !== 'pending' || strtotime((string) $quotation['expires_at']) <= time()) {
            return redirect()->to('/customer/jobs/' . $jobId)
                ->with('error', 'This quotation is no longer valid for selection.');
        }

        if ($bookingModel->hasActiveBookingForJob($jobId)) {
            return redirect()->to('/customer/jobs/' . $jobId)
                ->with('error', 'An active booking already exists for this job request.');
        }

        $db = Database::connect();
        $db->transStart();

        $quotationModel->update($quotationId, ['status' => 'selected']);
        $jobModel->update($jobId, ['status' => 'pending_booking']);
        $bookingId = (int) $bookingModel->insert([
            'job_request_id' => $jobId,
            'quotation_id'   => $quotationId,
            'customer_id'    => $customerId,
            'provider_id'    => (int) $quotation['provider_id'],
            'status'         => 'pending',
        ], true);

        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->to('/customer/jobs/' . $jobId)
                ->with('error', 'Could not create booking. Please try again.');
        }

        $providerRow = $db->table('provider_profiles')->select('user_id')->where('id', (int) $quotation['provider_id'])->get()->getRowArray();
        if (is_array($providerRow)) {
            (new NotificationModel())->notify(
                (int) $providerRow['user_id'],
                'Quotation Selected — Pending Booking',
                'Your quotation for "' . $job['title'] . '" was selected. Please accept or decline Booking #' . $bookingId . '.'
            );
        }

        return redirect()->to('/customer/bookings/' . $bookingId)
            ->with('success', 'Quotation selected! A pending booking has been sent to the provider for confirmation.');
    }

    public function cancel(int $bookingId): RedirectResponse
    {
        $customerId   = (int) session()->get('user_id');
        $bookingModel = new BookingModel();
        $booking      = $bookingModel->find($bookingId);

        if (! is_array($booking) || (int) $booking['customer_id'] !== $customerId) {
            throw PageNotFoundException::forPageNotFound('Booking not found.');
        }

        if (! in_array($booking['status'], ['pending', 'accepted'], true)) {
            return redirect()->to('/customer/bookings/' . $bookingId)
                ->with('error', 'This booking cannot be cancelled in its current status.');
        }

        if (! $this->validate([
            'cancellation_reason' => 'required|min_length[5]|max_length[1000]',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $reason         = trim((string) $this->request->getPost('cancellation_reason'));
        $jobModel       = new JobRequestModel();
        $quotationModel = new QuotationModel();
        $job            = $jobModel->find((int) $booking['job_request_id']);

        $db = Database::connect();
        $db->transStart();

        $bookingModel->update($bookingId, [
            'status'              => 'cancelled',
            'cancellation_reason' => $reason,
        ]);

        if ($booking['status'] === 'pending') {
            $quotationModel->update((int) $booking['quotation_id'], ['status' => 'closed']);
            $nextJobStatus = (is_array($job) && strtotime((string) $job['expires_at']) > time()) ? 'open' : 'expired';
            $jobModel->update((int) $booking['job_request_id'], ['status' => $nextJobStatus]);
        } else {
            $jobModel->update((int) $booking['job_request_id'], ['status' => 'closed']);
        }

        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->to('/customer/bookings/' . $bookingId)
                ->with('error', 'Failed to cancel booking. Please try again.');
        }

        $providerRow = $db->table('provider_profiles')->select('user_id')->where('id', (int) $booking['provider_id'])->get()->getRowArray();
        if (is_array($providerRow)) {
            (new NotificationModel())->notify(
                (int) $providerRow['user_id'],
                'Booking #' . $bookingId . ' Cancelled',
                'Customer cancelled Booking #' . $bookingId . '. Reason: ' . $reason
            );
        }

        return redirect()->to('/customer/bookings/' . $bookingId)
            ->with('success', 'Booking cancelled.');
    }
}
