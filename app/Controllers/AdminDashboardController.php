<?php

namespace App\Controllers;

use App\Libraries\SlugHelper;
use App\Models\BookingModel;
use App\Models\CategoryModel;
use App\Models\ComplaintModel;
use App\Models\JobRequestModel;
use App\Models\NotificationModel;
use App\Models\ProviderProfileModel;
use App\Models\ServiceModel;
use App\Models\TagModel;
use App\Models\UserModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use Config\Database;

class AdminDashboardController extends BaseController
{
    public function dashboard(): string
    {
        $db = Database::connect();

        (new JobRequestModel())->expireOverdueRequests();

        $stats = [
            'total_users'           => $db->table('users')->countAllResults(),
            'customers'             => $db->table('users')->where('role', 'customer')->countAllResults(),
            'providers'             => $db->table('users')->where('role', 'provider')->countAllResults(),
            'pending_verifications' => $db->table('provider_profiles')->where('verification_status', 'pending')->countAllResults(),
            'categories'            => $db->table('categories')->countAllResults(),
            'services'              => $db->table('services')->countAllResults(),
            'total_jobs'            => $db->table('job_requests')->countAllResults(),
            'open_jobs'             => $db->table('job_requests')->where('status', 'open')->countAllResults(),
            'total_bookings'        => $db->table('bookings')->countAllResults(),
            'active_bookings'       => $db->table('bookings')->whereIn('status', ['pending', 'accepted', 'in_progress'])->countAllResults(),
            'completed_bookings'    => $db->table('bookings')->where('status', 'completed')->countAllResults(),
            'open_complaints'       => $db->table('complaints')->whereIn('status', ['open', 'under_review'])->countAllResults(),
            'total_reviews'         => $db->table('reviews')->countAllResults(),
            'pending_tags'          => $db->table('tags')->where('status', 'pending')->countAllResults(),
            'approved_tags'         => $db->table('tags')->where('status', 'approved')->countAllResults(),
        ];

        $pendingProviders = $db->table('provider_profiles pp')
            ->select('pp.*, u.name, u.email, u.created_at AS registered_at')
            ->join('users u', 'u.id = pp.user_id')
            ->where('pp.verification_status', 'pending')
            ->orderBy('pp.created_at', 'ASC')
            ->limit(5)
            ->get()
            ->getResultArray();

        $recentComplaints = array_slice((new ComplaintModel())->getAllForAdmin(), 0, 5);

        return view('admin/dashboard', [
            'title'            => 'Admin Dashboard — Karigar',
            'stats'            => $stats,
            'pendingProviders' => $pendingProviders,
            'recentComplaints' => $recentComplaints,
        ]);
    }

    public function users(): string
    {
        $db           = Database::connect();
        $role         = trim((string) ($this->request->getGet('role') ?? ''));
        $verification = trim((string) ($this->request->getGet('verification') ?? ''));
        $status       = trim((string) ($this->request->getGet('status') ?? ''));
        $search       = trim((string) ($this->request->getGet('q') ?? ''));

        $builder = $db->table('users u')
            ->select(
                'u.id, u.name, u.email, u.phone, u.role, u.is_active, u.created_at, '
                . 'pp.id AS provider_profile_id, pp.city, pp.service_areas, pp.experience, pp.verification_status'
            )
            ->join('provider_profiles pp', 'pp.user_id = u.id', 'left')
            ->orderBy('u.created_at', 'DESC')
            ->orderBy('u.id', 'DESC');

        if (in_array($role, ['customer', 'provider', 'admin'], true)) {
            $builder->where('u.role', $role);
        }

        if (in_array($verification, ['pending', 'verified', 'rejected'], true)) {
            $builder->where('pp.verification_status', $verification);
        }

        if ($status === 'active') {
            $builder->where('u.is_active', 1);
        } elseif ($status === 'suspended') {
            $builder->where('u.is_active', 0);
        }

        if ($search !== '') {
            $builder->groupStart()
                ->like('u.name', $search)
                ->orLike('u.email', $search)
                ->orLike('u.phone', $search)
                ->groupEnd();
        }

        return view('admin/users/index', [
            'title'        => 'Users & Provider Verification — Karigar Admin',
            'users'        => $builder->get()->getResultArray(),
            'role'         => $role,
            'verification' => $verification,
            'status'       => $status,
            'search'       => $search,
        ]);
    }

    public function verifyProvider(int $providerId): RedirectResponse
    {
        $providerModel = new ProviderProfileModel();
        $profile       = $providerModel->find($providerId);

        if (! is_array($profile)) {
            throw PageNotFoundException::forPageNotFound('Provider profile not found.');
        }

        if (! $this->validate(['verification_status' => 'required|in_list[verified,rejected,pending]'])) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $newStatus = (string) $this->request->getPost('verification_status');
        $providerModel->update($providerId, ['verification_status' => $newStatus]);

        (new NotificationModel())->notify(
            (int) $profile['user_id'],
            'Provider Verification Updated',
            'Your provider verification status has been updated to "' . $newStatus . '".'
        );

        return redirect()->back()->with('success', 'Provider verification status updated to ' . $newStatus . '.');
    }

    public function toggleUserStatus(int $userId): RedirectResponse
    {
        if ($userId === (int) session()->get('user_id')) {
            return redirect()->back()->with('error', 'You cannot suspend your own administrator account.');
        }

        $userModel = new UserModel();
        $user      = $userModel->find($userId);

        if (! is_array($user)) {
            throw PageNotFoundException::forPageNotFound('User not found.');
        }

        $nextActive = ((int) ($user['is_active'] ?? 1) === 1) ? 0 : 1;
        $userModel->update($userId, ['is_active' => $nextActive]);

        $label = $nextActive === 1 ? 'activated' : 'suspended';

        return redirect()->back()->with('success', 'Account for ' . $user['name'] . ' has been ' . $label . '.');
    }

    public function catalog(): string
    {
        $categoryId = (int) ($this->request->getGet('category_id') ?? 0);
        $search     = trim((string) ($this->request->getGet('q') ?? ''));

        $services = (new ServiceModel())->getWithCategory($categoryId > 0 ? $categoryId : null, $search);
        $tagModel = new TagModel();
        $serviceIds = array_map(static fn (array $s): int => (int) $s['id'], $services);
        $tagsByService = $tagModel->getTagsForServicesBulk($serviceIds);
        foreach ($services as &$srv) {
            $srv['tags'] = $tagsByService[(int) $srv['id']] ?? [];
        }
        unset($srv);

        return view('admin/catalog/index', [
            'title'            => 'Categories & Services — Karigar Admin',
            'categories'       => (new CategoryModel())->getAllWithServiceCounts(),
            'services'         => $services,
            'approvedTags'     => $tagModel->getApprovedTags(),
            'selectedCategory' => $categoryId,
            'search'           => $search,
        ]);
    }

    public function createCategory(): RedirectResponse
    {
        if (! $this->validate([
            'name'        => 'required|min_length[2]|max_length[100]|is_unique[categories.name]',
            'description' => 'permit_empty|max_length[1000]',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        (new CategoryModel())->insert([
            'name'        => trim((string) $this->request->getPost('name')),
            'description' => trim((string) $this->request->getPost('description')) ?: null,
        ]);

        return redirect()->to('/admin/catalog')->with('success', 'Category created.');
    }

    public function updateCategory(int $id): RedirectResponse
    {
        $model = new CategoryModel();
        if (! is_array($model->find($id))) {
            throw PageNotFoundException::forPageNotFound('Category not found.');
        }

        if (! $this->validate([
            'name'        => "required|min_length[2]|max_length[100]|is_unique[categories.name,id,{$id}]",
            'description' => 'permit_empty|max_length[1000]',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $model->update($id, [
            'name'        => trim((string) $this->request->getPost('name')),
            'description' => trim((string) $this->request->getPost('description')) ?: null,
        ]);

        return redirect()->to('/admin/catalog')->with('success', 'Category updated.');
    }

    public function createService(): RedirectResponse
    {
        if (! $this->validate([
            'category_id' => 'required|is_natural_no_zero|is_not_unique[categories.id]',
            'name'        => 'required|min_length[2]|max_length[120]',
            'description' => 'permit_empty|max_length[1000]',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $categoryId = (int) $this->request->getPost('category_id');
        $name       = trim((string) $this->request->getPost('name'));

        $serviceModel = new ServiceModel();
        $exists       = $serviceModel->where('category_id', $categoryId)->where('name', $name)->first();
        if ($exists !== null) {
            return redirect()->back()->withInput()->with('error', 'A service with this name already exists in the selected category.');
        }

        $slug = SlugHelper::uniqueSlug(Database::connect(), 'services', $name);
        $serviceId = (int) $serviceModel->insert([
            'category_id' => $categoryId,
            'name'        => $name,
            'slug'        => $slug,
            'description' => trim((string) $this->request->getPost('description')) ?: null,
        ], true);

        $tagIds = $this->request->getPost('tag_ids');
        if (is_array($tagIds)) {
            (new TagModel())->syncServiceTags($serviceId, $tagIds);
        }

        return redirect()->to('/admin/catalog')->with('success', 'Service created.');
    }

    public function updateService(int $id): RedirectResponse
    {
        $serviceModel = new ServiceModel();
        if (! is_array($serviceModel->find($id))) {
            throw PageNotFoundException::forPageNotFound('Service not found.');
        }

        if (! $this->validate([
            'category_id' => 'required|is_natural_no_zero|is_not_unique[categories.id]',
            'name'        => 'required|min_length[2]|max_length[120]',
            'description' => 'permit_empty|max_length[1000]',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $categoryId = (int) $this->request->getPost('category_id');
        $name       = trim((string) $this->request->getPost('name'));

        $duplicate = $serviceModel->where('category_id', $categoryId)
            ->where('name', $name)
            ->where('id !=', $id)
            ->first();

        if ($duplicate !== null) {
            return redirect()->back()->withInput()->with('error', 'Another service with this name already exists in the selected category.');
        }

        $slug = SlugHelper::uniqueSlug(Database::connect(), 'services', $name, $id);
        $serviceModel->update($id, [
            'category_id' => $categoryId,
            'name'        => $name,
            'slug'        => $slug,
            'description' => trim((string) $this->request->getPost('description')) ?: null,
        ]);

        if ($this->request->getPost('tags_submitted') === '1' || $this->request->getPost('tag_ids') !== null) {
            $tagIds = $this->request->getPost('tag_ids');
            $tagIds = is_array($tagIds) ? $tagIds : [];
            (new TagModel())->syncServiceTags($id, $tagIds);
        }

        return redirect()->to('/admin/catalog')->with('success', 'Service updated.');
    }

    public function jobs(): string
    {
        (new JobRequestModel())->expireOverdueRequests();

        $db           = Database::connect();
        $statusFilter = trim((string) ($this->request->getGet('status') ?? ''));
        $search       = trim((string) ($this->request->getGet('q') ?? ''));

        $builder = $db->table('job_requests jr')
            ->select(
                'jr.*, s.name AS service_name, c.name AS category_name, u.name AS customer_name, '
                . 'COUNT(DISTINCT q.id) AS quotation_count'
            )
            ->join('services s', 's.id = jr.service_id')
            ->join('categories c', 'c.id = s.category_id')
            ->join('users u', 'u.id = jr.customer_id')
            ->join('quotations q', 'q.job_request_id = jr.id', 'left')
            ->groupBy('jr.id')
            ->orderBy('jr.created_at', 'DESC');

        if (in_array($statusFilter, ['open', 'pending_booking', 'booked', 'closed', 'expired'], true)) {
            $builder->where('jr.status', $statusFilter);
        }

        if ($search !== '') {
            $builder->groupStart()
                ->like('jr.title', $search)
                ->orLike('jr.city', $search)
                ->orLike('jr.area', $search)
                ->orLike('u.name', $search)
                ->groupEnd();
        }

        return view('admin/jobs/index', [
            'title'        => 'Job Requests — Karigar Admin',
            'jobs'         => $builder->get()->getResultArray(),
            'statusFilter' => $statusFilter,
            'search'       => $search,
        ]);
    }

    public function closeJob(int $id): RedirectResponse
    {
        $jobModel = new JobRequestModel();
        $job      = $jobModel->find($id);

        if (! is_array($job)) {
            throw PageNotFoundException::forPageNotFound('Job request not found.');
        }

        if (! in_array($job['status'], ['open', 'pending_booking'], true)) {
            return redirect()->back()->with('error', 'Only open or pending-booking requests can be closed.');
        }

        $jobModel->update($id, ['status' => 'closed']);

        (new NotificationModel())->notify(
            (int) $job['customer_id'],
            'Job Request Closed by Admin',
            'Your job request "' . $job['title'] . '" was closed by an administrator.'
        );

        return redirect()->to('/admin/jobs')->with('success', 'Job request #' . $id . ' closed.');
    }

    public function bookings(): string
    {
        $db           = Database::connect();
        $statusFilter = trim((string) ($this->request->getGet('status') ?? ''));
        $search       = trim((string) ($this->request->getGet('q') ?? ''));

        $builder = $db->table('bookings b')
            ->select(
                'b.*, jr.title AS job_title, jr.city, jr.area, s.name AS service_name, '
                . 'q.price, cu.name AS customer_name, pu.name AS provider_name'
            )
            ->join('job_requests jr', 'jr.id = b.job_request_id')
            ->join('services s', 's.id = jr.service_id')
            ->join('quotations q', 'q.id = b.quotation_id')
            ->join('users cu', 'cu.id = b.customer_id')
            ->join('provider_profiles pp', 'pp.id = b.provider_id')
            ->join('users pu', 'pu.id = pp.user_id')
            ->orderBy('b.created_at', 'DESC');

        if (in_array($statusFilter, ['pending', 'accepted', 'in_progress', 'completed', 'declined', 'cancelled'], true)) {
            $builder->where('b.status', $statusFilter);
        }

        if ($search !== '') {
            $builder->groupStart()
                ->like('jr.title', $search)
                ->orLike('cu.name', $search)
                ->orLike('pu.name', $search)
                ->groupEnd();
        }

        return view('admin/bookings/index', [
            'title'        => 'Bookings — Karigar Admin',
            'bookings'     => $builder->get()->getResultArray(),
            'statusFilter' => $statusFilter,
            'search'       => $search,
        ]);
    }

    public function cancelBooking(int $id): RedirectResponse
    {
        $bookingModel = new BookingModel();
        $booking      = $bookingModel->getDetailedBooking($id);

        if ($booking === null) {
            throw PageNotFoundException::forPageNotFound('Booking not found.');
        }

        if (! in_array($booking['status'], ['pending', 'accepted', 'in_progress'], true)) {
            return redirect()->back()->with('error', 'Only active bookings can be cancelled.');
        }

        if (! $this->validate(['cancellation_reason' => 'required|min_length[5]|max_length[1000]'])) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $reason = trim((string) $this->request->getPost('cancellation_reason'));

        $bookingModel->update($id, [
            'status'              => 'cancelled',
            'cancellation_reason' => 'Admin: ' . $reason,
        ]);

        (new JobRequestModel())->update((int) $booking['job_request_id'], ['status' => 'closed']);

        $notif = new NotificationModel();
        $notif->notify((int) $booking['customer_id'], 'Booking #' . $id . ' Cancelled by Admin', $reason);
        $notif->notify((int) $booking['provider_user_id'], 'Booking #' . $id . ' Cancelled by Admin', $reason);

        return redirect()->to('/admin/bookings')->with('success', 'Booking #' . $id . ' cancelled.');
    }
}
