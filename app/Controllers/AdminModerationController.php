<?php

namespace App\Controllers;

use App\Models\ComplaintModel;
use App\Models\NotificationModel;
use App\Models\ReviewModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

class AdminModerationController extends BaseController
{
    public function complaints(): string
    {
        $statusFilter = trim((string) ($this->request->getGet('status') ?? ''));

        return view('admin/complaints/index', [
            'title'        => 'Manage Complaints — Karigar Admin',
            'complaints'   => (new ComplaintModel())->getAllForAdmin($statusFilter),
            'statusFilter' => $statusFilter,
        ]);
    }

    public function complaintShow(int $id): string
    {
        $complaint = (new ComplaintModel())->getAdminDetail($id);
        if ($complaint === null) {
            throw PageNotFoundException::forPageNotFound('Complaint not found.');
        }

        return view('admin/complaints/show', [
            'title'     => 'Complaint #' . $id . ' — Karigar Admin',
            'complaint' => $complaint,
        ]);
    }

    public function complaintUpdate(int $id): RedirectResponse
    {
        $model     = new ComplaintModel();
        $complaint = $model->getAdminDetail($id);

        if ($complaint === null) {
            throw PageNotFoundException::forPageNotFound('Complaint not found.');
        }

        if (! $this->validate([
            'status'           => 'required|in_list[open,under_review,resolved,dismissed]',
            'resolution_notes' => 'permit_empty|max_length[2000]',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $newStatus = (string) $this->request->getPost('status');
        $notes     = trim((string) $this->request->getPost('resolution_notes')) ?: null;

        $model->update($id, [
            'status'           => $newStatus,
            'resolution_notes' => $notes,
        ]);

        (new NotificationModel())->notify(
            (int) $complaint['submitted_by'],
            'Complaint #' . $id . ' Updated',
            'Your complaint status is now "' . str_replace('_', ' ', $newStatus) . '".'
        );

        return redirect()->to('/admin/complaints/' . $id)
            ->with('success', 'Complaint status and resolution notes updated.');
    }

    public function reviews(): string
    {
        $rating = (int) ($this->request->getGet('rating') ?? 0);
        $search = trim((string) ($this->request->getGet('q') ?? ''));

        return view('admin/reviews/index', [
            'title'        => 'Moderate Reviews — Karigar Admin',
            'reviews'      => (new ReviewModel())->getAllForModeration($rating > 0 ? $rating : null, $search),
            'ratingFilter' => $rating,
            'search'       => $search,
        ]);
    }

    public function reviewDelete(int $id): RedirectResponse
    {
        $reviewModel = new ReviewModel();
        $review      = $reviewModel->find($id);

        if (! is_array($review)) {
            throw PageNotFoundException::forPageNotFound('Review not found.');
        }

        $reviewModel->delete($id);

        return redirect()->to('/admin/reviews')
            ->with('success', 'Review #' . $id . ' has been removed.');
    }
}
