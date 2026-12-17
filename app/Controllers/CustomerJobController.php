<?php

namespace App\Controllers;

use App\Models\BookingModel;
use App\Models\CategoryModel;
use App\Models\JobPhotoModel;
use App\Models\JobRequestModel;
use App\Models\QuotationModel;
use App\Models\ServiceModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\HTTP\RedirectResponse;
use Config\Database;

class CustomerJobController extends BaseController
{
    public function index(): string
    {
        $statusFilter = trim((string) ($this->request->getGet('status') ?? ''));
        $customerId   = (int) session()->get('user_id');

        $jobModel = new JobRequestModel();
        $jobs     = $jobModel->getCustomerRequests($customerId, $statusFilter);

        return view('customer/jobs/index', [
            'title'        => 'My Job Requests — Karigar',
            'jobs'         => $jobs,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function create(): string
    {
        $prefillCity    = trim((string) ($this->request->getGet('city') ?? ''));
        $prefillService = (int) ($this->request->getGet('service_id') ?? 0);

        return view('customer/jobs/form', [
            'title'      => 'Post a Job Request — Karigar',
            'isEdit'     => false,
            'job'        => ($prefillCity !== '' || $prefillService > 0) ? [
                'city'       => $prefillCity,
                'service_id' => $prefillService,
            ] : null,
            'photos'     => [],
            'categories' => (new CategoryModel())->orderBy('name', 'ASC')->findAll(),
            'services'   => (new ServiceModel())->getWithCategory(),
        ]);
    }

    public function store(): RedirectResponse
    {
        $rules = $this->validationRules();
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        [$files, $photoError] = $this->validateUploadedPhotos(0);
        if ($photoError !== null) {
            return redirect()->back()->withInput()->with('error', $photoError);
        }

        $db = Database::connect();
        $db->transStart();

        $jobModel = new JobRequestModel();
        $jobId    = (int) $jobModel->insert([
            'customer_id'    => (int) session()->get('user_id'),
            'service_id'     => (int) $this->request->getPost('service_id'),
            'title'          => trim((string) $this->request->getPost('title')),
            'description'    => trim((string) $this->request->getPost('description')),
            'city'           => trim((string) $this->request->getPost('city')),
            'area'           => trim((string) $this->request->getPost('area')),
            'address'        => trim((string) $this->request->getPost('address')),
            'preferred_date' => trim((string) $this->request->getPost('preferred_date')) ?: null,
            'service_method' => (string) $this->request->getPost('service_method'),
            'status'         => 'open',
            'expires_at'     => date('Y-m-d H:i:s', strtotime('+7 days')),
        ], true);

        $this->saveUploadedPhotos($jobId, $files);

        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->back()->withInput()->with('error', 'Failed to post your job request. Please try again.');
        }

        return redirect()->to('/customer/jobs/' . $jobId)
            ->with('success', 'Job request posted! Matching providers can now submit quotations for up to 7 days.');
    }

    public function show(int $id): string
    {
        $customerId = (int) session()->get('user_id');
        $jobModel   = new JobRequestModel();
        $job        = $jobModel->getCustomerRequestDetail($id, $customerId);

        if ($job === null) {
            throw PageNotFoundException::forPageNotFound('Job request not found.');
        }

        $photos     = (new JobPhotoModel())->getForJob($id);
        $quotations = (new QuotationModel())->getForJobRequest($id);
        $activeBooking = (new BookingModel())
            ->where('job_request_id', $id)
            ->whereIn('status', BookingModel::ACTIVE_STATUSES)
            ->first();

        return view('customer/jobs/show', [
            'title'         => $job['title'] . ' — Karigar',
            'job'           => $job,
            'photos'        => $photos,
            'quotations'    => $quotations,
            'activeBooking' => $activeBooking,
        ]);
    }

    public function edit(int $id): string|RedirectResponse
    {
        $customerId = (int) session()->get('user_id');
        $job        = (new JobRequestModel())->getCustomerRequestDetail($id, $customerId);

        if ($job === null) {
            throw PageNotFoundException::forPageNotFound('Job request not found.');
        }

        if ($job['status'] !== 'open') {
            return redirect()->to('/customer/jobs/' . $id)
                ->with('error', 'Only open job requests can be edited.');
        }

        return view('customer/jobs/form', [
            'title'      => 'Edit Job Request — Karigar',
            'isEdit'     => true,
            'job'        => $job,
            'photos'     => (new JobPhotoModel())->getForJob($id),
            'categories' => (new CategoryModel())->orderBy('name', 'ASC')->findAll(),
            'services'   => (new ServiceModel())->getWithCategory(),
        ]);
    }

    public function update(int $id): RedirectResponse
    {
        $customerId = (int) session()->get('user_id');
        $jobModel   = new JobRequestModel();
        $job        = $jobModel->getCustomerRequestDetail($id, $customerId);

        if ($job === null) {
            throw PageNotFoundException::forPageNotFound('Job request not found.');
        }

        if ($job['status'] !== 'open') {
            return redirect()->to('/customer/jobs/' . $id)
                ->with('error', 'Only open job requests can be edited.');
        }

        if (! $this->validate($this->validationRules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $photoModel   = new JobPhotoModel();
        $removeIds    = $this->request->getPost('remove_photos');
        $removeIds    = is_array($removeIds) ? array_map('intval', $removeIds) : [];
        $existingIds  = array_column($photoModel->getForJob($id), 'id');
        $validRemovals = array_intersect($removeIds, array_map('intval', $existingIds));
        $remaining    = count($existingIds) - count($validRemovals);

        [$files, $photoError] = $this->validateUploadedPhotos($remaining);
        if ($photoError !== null) {
            return redirect()->back()->withInput()->with('error', $photoError);
        }

        $db = Database::connect();
        $db->transStart();

        $jobModel->update($id, [
            'service_id'     => (int) $this->request->getPost('service_id'),
            'title'          => trim((string) $this->request->getPost('title')),
            'description'    => trim((string) $this->request->getPost('description')),
            'city'           => trim((string) $this->request->getPost('city')),
            'area'           => trim((string) $this->request->getPost('area')),
            'address'        => trim((string) $this->request->getPost('address')),
            'preferred_date' => trim((string) $this->request->getPost('preferred_date')) ?: null,
            'service_method' => (string) $this->request->getPost('service_method'),
        ]);

        foreach ($validRemovals as $photoId) {
            $photoModel->deletePhotoForJob($photoId, $id);
        }

        $this->saveUploadedPhotos($id, $files);

        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->back()->withInput()->with('error', 'Failed to update job request.');
        }

        return redirect()->to('/customer/jobs/' . $id)
            ->with('success', 'Job request updated successfully.');
    }

    public function close(int $id): RedirectResponse
    {
        $customerId = (int) session()->get('user_id');
        $jobModel   = new JobRequestModel();
        $job        = $jobModel->getCustomerRequestDetail($id, $customerId);

        if ($job === null) {
            throw PageNotFoundException::forPageNotFound('Job request not found.');
        }

        if (! in_array($job['status'], ['open', 'pending_booking'], true)) {
            return redirect()->to('/customer/jobs/' . $id)
                ->with('error', 'This job request cannot be closed in its current status.');
        }

        $jobModel->update($id, ['status' => 'closed']);

        return redirect()->to('/customer/jobs/' . $id)
            ->with('success', 'Job request has been closed.');
    }

    private function validationRules(): array
    {
        return [
            'service_id'     => 'required|is_natural_no_zero|is_not_unique[services.id]',
            'title'          => 'required|min_length[5]|max_length[180]',
            'description'    => 'required|min_length[10]|max_length[3000]',
            'city'           => 'required|max_length[100]',
            'area'           => 'required|max_length[120]',
            'address'        => 'required|max_length[255]',
            'preferred_date' => 'permit_empty|valid_date[Y-m-d]',
            'service_method' => 'required|in_list[on_site,remote,pickup]',
        ];
    }

    /**
     * @return array{0: list<UploadedFile>, 1: ?string}
     */
    private function validateUploadedPhotos(int $existingCount): array
    {
        $uploaded = $this->request->getFileMultiple('photos') ?? [];
        $files    = [];

        foreach ($uploaded as $file) {
            if (! $file instanceof UploadedFile || $file->getError() === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            if (! $file->isValid()) {
                return [[], 'One of the uploaded photos is invalid: ' . $file->getErrorString()];
            }

            if ($file->getSizeByUnit('kb') > 2048) {
                return [[], 'Each photo must be 2 MB or smaller.'];
            }

            $ext = strtolower((string) $file->guessExtension());
            if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                return [[], 'Only JPG, PNG, and WebP images are allowed.'];
            }

            $files[] = $file;
        }

        if ($existingCount + count($files) > JobRequestModel::MAX_PHOTOS) {
            return [[], 'You can attach a maximum of ' . JobRequestModel::MAX_PHOTOS . ' photos per job request.'];
        }

        return [$files, null];
    }

    /**
     * @param list<UploadedFile> $files
     */
    private function saveUploadedPhotos(int $jobId, array $files): void
    {
        if ($files === []) {
            return;
        }

        $targetDir = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'jobs';
        if (! is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $photoModel = new JobPhotoModel();
        $now        = date('Y-m-d H:i:s');

        foreach ($files as $file) {
            $newName = $file->getRandomName();
            $file->move($targetDir, $newName);

            $photoModel->insert([
                'job_request_id' => $jobId,
                'image_path'     => 'uploads/jobs/' . $newName,
                'created_at'     => $now,
            ]);
        }
    }
}
