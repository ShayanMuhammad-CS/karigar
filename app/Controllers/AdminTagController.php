<?php

namespace App\Controllers;

use App\Libraries\SlugHelper;
use App\Models\NotificationModel;
use App\Models\ProviderProfileModel;
use App\Models\TagModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

class AdminTagController extends BaseController
{
    public function index(): string
    {
        $tagModel = new TagModel();

        $filters = [
            'status' => trim((string) ($this->request->getGet('status') ?? '')),
            'type'   => trim((string) ($this->request->getGet('type') ?? '')),
            'q'      => trim((string) ($this->request->getGet('q') ?? '')),
        ];

        $stats = [
            'total'    => $tagModel->countAllResults(false),
            'approved' => (new TagModel())->where('status', 'approved')->countAllResults(),
            'pending'  => (new TagModel())->where('status', 'pending')->countAllResults(),
            'rejected' => (new TagModel())->where('status', 'rejected')->countAllResults(),
        ];

        return view('admin/tags/index', [
            'title'   => 'Tags & Suggestions — Karigar Admin',
            'tags'    => $tagModel->getAdminTags($filters),
            'filters' => $filters,
            'stats'   => $stats,
        ]);
    }

    public function create(): RedirectResponse
    {
        if (! $this->validate([
            'name'        => 'required|min_length[2]|max_length[80]',
            'type'        => 'required|in_list[general,skill,service,specialty]',
            'description' => 'permit_empty|max_length[255]',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $tagModel = new TagModel();
        $name     = trim((string) preg_replace('/\s+/', ' ', (string) $this->request->getPost('name')));
        $slug     = SlugHelper::slugify($name);

        if ($tagModel->where('slug', $slug)->first() !== null) {
            return redirect()->back()->withInput()->with('error', 'A tag with a matching name/slug already exists.');
        }

        $tagModel->insert([
            'name'        => $name,
            'slug'        => $slug,
            'type'        => (string) $this->request->getPost('type'),
            'description' => trim((string) $this->request->getPost('description')) ?: null,
            'status'      => 'approved',
            'approved_by' => (int) session()->get('user_id'),
            'approved_at' => date('Y-m-d H:i:s'),
            'usage_count' => 0,
        ]);

        return redirect()->to('/admin/tags')->with('success', 'Tag "' . $name . '" created and approved.');
    }

    public function update(int $id): RedirectResponse
    {
        $tagModel = new TagModel();
        $tag      = $tagModel->find($id);
        if (! is_array($tag)) {
            throw PageNotFoundException::forPageNotFound('Tag not found.');
        }

        if (! $this->validate([
            'name'        => 'required|min_length[2]|max_length[80]',
            'type'        => 'required|in_list[general,skill,service,specialty]',
            'description' => 'permit_empty|max_length[255]',
            'status'      => 'required|in_list[pending,approved,rejected]',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $name = trim((string) preg_replace('/\s+/', ' ', (string) $this->request->getPost('name')));
        $slug = SlugHelper::slugify($name);

        $duplicate = $tagModel->where('slug', $slug)->where('id !=', $id)->first();
        if ($duplicate !== null) {
            return redirect()->back()->withInput()->with('error', 'Another tag with a matching name/slug already exists.');
        }

        $newStatus = (string) $this->request->getPost('status');
        $data = [
            'name'        => $name,
            'slug'        => $slug,
            'type'        => (string) $this->request->getPost('type'),
            'description' => trim((string) $this->request->getPost('description')) ?: null,
            'status'      => $newStatus,
        ];

        if ($newStatus === 'approved' && $tag['status'] !== 'approved') {
            $data['approved_by'] = (int) session()->get('user_id');
            $data['approved_at'] = date('Y-m-d H:i:s');
        }

        $tagModel->update($id, $data);

        return redirect()->to('/admin/tags')->with('success', 'Tag "' . $name . '" updated.');
    }

    public function approve(int $id): RedirectResponse
    {
        $tagModel = new TagModel();
        $tag      = $tagModel->find($id);
        if (! is_array($tag)) {
            throw PageNotFoundException::forPageNotFound('Tag not found.');
        }

        if ($tag['status'] === 'approved') {
            return redirect()->back()->with('success', 'Tag "' . $tag['name'] . '" is already approved.');
        }

        $tagModel->update($id, [
            'status'      => 'approved',
            'approved_by' => (int) session()->get('user_id'),
            'approved_at' => date('Y-m-d H:i:s'),
        ]);

        // If suggested by a provider, notify them and attach the tag to their profile if not already attached
        if (! empty($tag['suggested_by'])) {
            $suggesterId = (int) $tag['suggested_by'];
            $profile = (new ProviderProfileModel())->findByUserId($suggesterId);
            if ($profile !== null) {
                $currentTagIds = $tagModel->getTagIdsForProvider((int) $profile['id']);
                if (! in_array($id, $currentTagIds, true)) {
                    $currentTagIds[] = $id;
                    $tagModel->syncProviderTags((int) $profile['id'], $currentTagIds);
                }
            }

            (new NotificationModel())->notify(
                $suggesterId,
                'Tag Suggestion Approved',
                'Your suggested tag "' . $tag['name'] . '" has been approved and is now live on Karigar.'
            );
        }

        return redirect()->back()->with('success', 'Tag "' . $tag['name'] . '" approved.');
    }

    public function reject(int $id): RedirectResponse
    {
        $tagModel = new TagModel();
        $tag      = $tagModel->find($id);
        if (! is_array($tag)) {
            throw PageNotFoundException::forPageNotFound('Tag not found.');
        }

        $tagModel->update($id, [
            'status'      => 'rejected',
            'approved_by' => (int) session()->get('user_id'),
            'approved_at' => date('Y-m-d H:i:s'),
        ]);

        if (! empty($tag['suggested_by'])) {
            (new NotificationModel())->notify(
                (int) $tag['suggested_by'],
                'Tag Suggestion Declined',
                'Your suggested tag "' . $tag['name'] . '" was not approved. Please choose from existing approved tags or suggest a more specific term.'
            );
        }

        return redirect()->back()->with('success', 'Tag "' . $tag['name'] . '" rejected.');
    }

    public function delete(int $id): RedirectResponse
    {
        $tagModel = new TagModel();
        $tag      = $tagModel->find($id);
        if (! is_array($tag)) {
            throw PageNotFoundException::forPageNotFound('Tag not found.');
        }

        $tagModel->delete($id);

        return redirect()->to('/admin/tags')->with('success', 'Tag "' . $tag['name'] . '" deleted.');
    }
}
