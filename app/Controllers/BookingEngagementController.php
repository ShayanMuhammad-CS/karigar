<?php

namespace App\Controllers;

use App\Models\BookingModel;
use App\Models\ComplaintModel;
use App\Models\MessageModel;
use App\Models\NotificationModel;
use App\Models\ReviewModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\HTTP\RedirectResponse;

class BookingEngagementController extends BaseController
{
    public function sendMessage(int $bookingId): RedirectResponse
    {
        $userId  = (int) session()->get('user_id');
        $booking = $this->loadParticipantBooking($bookingId, $userId);

        if (! $this->validate(['message' => 'required|min_length[1]|max_length[2000]'])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $text = trim((string) $this->request->getPost('message'));

        (new MessageModel())->insert([
            'booking_id' => $bookingId,
            'sender_id'  => $userId,
            'message'    => $text,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        $recipientId = ($userId === (int) $booking['customer_id'])
            ? (int) $booking['provider_user_id']
            : (int) $booking['customer_id'];

        (new NotificationModel())->notify(
            $recipientId,
            'New Message on Booking #' . $bookingId,
            session()->get('user_name') . ' sent a message regarding "' . $booking['job_title'] . '".'
        );

        return redirect()->to($this->bookingRedirectUrl($bookingId))
            ->with('success', 'Message sent.');
    }

    public function submitReview(int $bookingId): RedirectResponse
    {
        $customerId = (int) session()->get('user_id');
        $booking    = (new BookingModel())->getDetailedBooking($bookingId);

        if ($booking === null || (int) $booking['customer_id'] !== $customerId) {
            throw PageNotFoundException::forPageNotFound('Booking not found.');
        }

        if ($booking['status'] !== 'completed') {
            return redirect()->to('/customer/bookings/' . $bookingId)
                ->with('error', 'You can only review a provider after the booking is completed.');
        }

        $reviewModel = new ReviewModel();
        if ($reviewModel->findByBookingId($bookingId) !== null) {
            return redirect()->to('/customer/bookings/' . $bookingId)
                ->with('error', 'You have already submitted a review for this booking.');
        }

        if (! $this->validate([
            'rating'  => 'required|is_natural_no_zero|greater_than_equal_to[1]|less_than_equal_to[5]',
            'comment' => 'permit_empty|max_length[2000]',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $rating = (int) $this->request->getPost('rating');

        $reviewModel->insert([
            'booking_id'  => $bookingId,
            'customer_id' => $customerId,
            'provider_id' => (int) $booking['provider_id'],
            'rating'      => $rating,
            'comment'     => trim((string) $this->request->getPost('comment')) ?: null,
            'created_at'  => date('Y-m-d H:i:s'),
        ]);

        (new NotificationModel())->notify(
            (int) $booking['provider_user_id'],
            'New ' . $rating . '-Star Review Received',
            session()->get('user_name') . ' reviewed your completed service for "' . $booking['job_title'] . '".'
        );

        return redirect()->to('/customer/bookings/' . $bookingId)
            ->with('success', 'Thank you! Your review has been published.');
    }

    public function myComplaints(): string
    {
        $userId = (int) session()->get('user_id');

        return view('complaints/index', [
            'title'      => 'My Complaints — Karigar',
            'complaints' => (new ComplaintModel())->getForSubmitter($userId),
        ]);
    }

    public function submitComplaint(int $bookingId): RedirectResponse
    {
        $userId = (int) session()->get('user_id');
        $this->loadParticipantBooking($bookingId, $userId);

        if (! $this->validate([
            'category'    => 'required|max_length[100]',
            'description' => 'required|min_length[10]|max_length[3000]',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $evidencePath = null;
        $file         = $this->request->getFile('evidence_image');

        if ($file instanceof UploadedFile && $file->getError() !== UPLOAD_ERR_NO_FILE) {
            if (! $file->isValid()) {
                return redirect()->back()->withInput()->with('error', 'Invalid evidence image: ' . $file->getErrorString());
            }

            if ($file->getSizeByUnit('kb') > 2048) {
                return redirect()->back()->withInput()->with('error', 'Evidence image must be 2 MB or smaller.');
            }

            $ext = strtolower((string) $file->guessExtension());
            if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                return redirect()->back()->withInput()->with('error', 'Only JPG, PNG, and WebP evidence images are allowed.');
            }

            $targetDir = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'complaints';
            if (! is_dir($targetDir)) {
                mkdir($targetDir, 0755, true);
            }

            $newName = $file->getRandomName();
            $file->move($targetDir, $newName);
            $evidencePath = 'uploads/complaints/' . $newName;
        }

        (new ComplaintModel())->insert([
            'booking_id'     => $bookingId,
            'submitted_by'   => $userId,
            'category'       => trim((string) $this->request->getPost('category')),
            'description'    => trim((string) $this->request->getPost('description')),
            'evidence_image' => $evidencePath,
            'status'         => 'open',
        ]);

        return redirect()->to($this->bookingRedirectUrl($bookingId))
            ->with('success', 'Complaint submitted. An administrator will review it shortly.');
    }

    private function loadParticipantBooking(int $bookingId, int $userId): array
    {
        $booking = (new BookingModel())->getDetailedBooking($bookingId);
        if ($booking === null) {
            throw PageNotFoundException::forPageNotFound('Booking not found.');
        }

        $isCustomer = (int) $booking['customer_id'] === $userId;
        $isProvider = (int) $booking['provider_user_id'] === $userId;

        if (! $isCustomer && ! $isProvider) {
            throw PageNotFoundException::forPageNotFound('Booking not found.');
        }

        return $booking;
    }

    private function bookingRedirectUrl(int $bookingId): string
    {
        return session()->get('user_role') === 'provider'
            ? '/provider/bookings/' . $bookingId
            : '/customer/bookings/' . $bookingId;
    }
}
