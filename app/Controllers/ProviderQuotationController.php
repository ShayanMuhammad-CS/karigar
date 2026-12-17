<?php

namespace App\Controllers;

use App\Models\JobRequestModel;
use App\Models\NotificationModel;
use App\Models\ProviderProfileModel;
use App\Models\ProviderServiceModel;
use App\Models\QuotationModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

class ProviderQuotationController extends BaseController
{
    public function index(): string
    {
        $userId       = (int) session()->get('user_id');
        $profile      = (new ProviderProfileModel())->findByUserId($userId);
        $statusFilter = trim((string) ($this->request->getGet('status') ?? ''));

        $quotations = $profile !== null
            ? (new QuotationModel())->getForProvider((int) $profile['id'], $statusFilter)
            : [];

        return view('provider/quotations/index', [
            'title'        => 'My Quotations — Karigar',
            'quotations'   => $quotations,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function submit(int $jobRequestId): RedirectResponse
    {
        $userId  = (int) session()->get('user_id');
        $profile = (new ProviderProfileModel())->findByUserId($userId);

        if ($profile === null) {
            return redirect()->to('/provider/profile/edit')
                ->with('error', 'Complete your provider profile before submitting quotations.');
        }

        $jobModel = new JobRequestModel();
        $job      = $jobModel->getProviderRequestDetail($jobRequestId);
        if ($job === null) {
            throw PageNotFoundException::forPageNotFound('Job request not found.');
        }

        $serviceIds = (new ProviderServiceModel())->getServiceIdsForProvider((int) $profile['id']);
        if (! $jobModel->isMatchingForProvider($job, $profile, $serviceIds)) {
            return redirect()->to('/provider/jobs')
                ->with('error', 'You can only quote open job requests matching your registered services and service areas.');
        }

        $quotationModel = new QuotationModel();
        $existing       = $quotationModel->findByJobAndProvider($jobRequestId, (int) $profile['id']);
        if ($existing !== null) {
            return redirect()->to('/provider/jobs/' . $jobRequestId)
                ->with('error', 'You have already submitted a quotation for this job request.');
        }

        if (! $this->validate($this->validationRules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $quotationModel->insert([
            'job_request_id' => $jobRequestId,
            'provider_id'    => (int) $profile['id'],
            'price'          => number_format((float) $this->request->getPost('price'), 2, '.', ''),
            'estimated_time' => trim((string) $this->request->getPost('estimated_time')),
            'availability'   => trim((string) $this->request->getPost('availability')) ?: null,
            'description'    => trim((string) $this->request->getPost('description')) ?: null,
            'expires_at'     => date('Y-m-d H:i:s', strtotime('+7 days')),
            'status'         => 'pending',
        ]);

        (new NotificationModel())->notify(
            (int) $job['customer_id'],
            'New Quotation Received',
            session()->get('user_name') . ' submitted a quotation for "' . $job['title'] . '".'
        );

        return redirect()->to('/provider/jobs/' . $jobRequestId)
            ->with('success', 'Your quotation has been submitted to the customer.');
    }

    public function edit(int $quotationId): string|RedirectResponse
    {
        [$quotation, $job, $errorRedirect] = $this->loadEditableQuotation($quotationId);
        if ($errorRedirect !== null) {
            return $errorRedirect;
        }

        return view('provider/quotations/edit', [
            'title'     => 'Edit Quotation — Karigar',
            'quotation' => $quotation,
            'job'       => $job,
        ]);
    }

    public function update(int $quotationId): RedirectResponse
    {
        [$quotation, $job, $errorRedirect] = $this->loadEditableQuotation($quotationId);
        if ($errorRedirect !== null) {
            return $errorRedirect;
        }

        if (! $this->validate($this->validationRules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        (new QuotationModel())->update($quotationId, [
            'price'          => number_format((float) $this->request->getPost('price'), 2, '.', ''),
            'estimated_time' => trim((string) $this->request->getPost('estimated_time')),
            'availability'   => trim((string) $this->request->getPost('availability')) ?: null,
            'description'    => trim((string) $this->request->getPost('description')) ?: null,
        ]);

        return redirect()->to('/provider/quotations')
            ->with('success', 'Quotation for "' . $job['title'] . '" updated.');
    }

    /**
     * @return array{0: ?array, 1: ?array, 2: ?RedirectResponse}
     */
    private function loadEditableQuotation(int $quotationId): array
    {
        $userId         = (int) session()->get('user_id');
        $profile        = (new ProviderProfileModel())->findByUserId($userId);
        $quotationModel = new QuotationModel();
        $quotationModel->expireOverdueQuotations();

        $quotation = $quotationModel->find($quotationId);
        if (! is_array($quotation) || $profile === null || (int) $quotation['provider_id'] !== (int) $profile['id']) {
            throw PageNotFoundException::forPageNotFound('Quotation not found.');
        }

        $jobModel = new JobRequestModel();
        $jobModel->expireOverdueRequests();
        $job = $jobModel->find((int) $quotation['job_request_id']);

        if (! is_array($job) || $job['status'] !== 'open' || $quotation['status'] !== 'pending' || strtotime((string) $quotation['expires_at']) <= time()) {
            return [
                $quotation,
                $job,
                redirect()->to('/provider/quotations')
                    ->with('error', 'Quotations can only be edited while the job request is open and before selection.'),
            ];
        }

        return [$quotation, $job, null];
    }

    private function validationRules(): array
    {
        return [
            'price'          => 'required|decimal|greater_than[0]|less_than_equal_to[9999999]',
            'estimated_time' => 'required|max_length[100]',
            'availability'   => 'permit_empty|max_length[120]',
            'description'    => 'permit_empty|max_length[2000]',
        ];
    }
}
