<?php

namespace App\Models;

use CodeIgniter\Model;

class BookingModel extends Model
{
    public const ACTIVE_STATUSES = ['pending', 'accepted', 'in_progress'];

    protected $table            = 'bookings';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'job_request_id',
        'quotation_id',
        'customer_id',
        'provider_id',
        'status',
        'cancellation_reason',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function hasActiveBookingForJob(int $jobRequestId): bool
    {
        return $this->where('job_request_id', $jobRequestId)
            ->whereIn('status', self::ACTIVE_STATUSES)
            ->countAllResults() > 0;
    }

    public function getCustomerBookings(int $customerId, string $statusFilter = ''): array
    {
        return $this->buildBookingListQuery($statusFilter)
            ->where('b.customer_id', $customerId)
            ->get()
            ->getResultArray();
    }

    public function getProviderBookings(int $providerId, string $statusFilter = ''): array
    {
        return $this->buildBookingListQuery($statusFilter)
            ->where('b.provider_id', $providerId)
            ->get()
            ->getResultArray();
    }

    public function getDetailedBooking(int $bookingId): ?array
    {
        $row = $this->db->table('bookings b')
            ->select(
                'b.*, '
                . 'jr.title AS job_title, jr.description AS job_description, jr.city, jr.area, jr.address, '
                . 'jr.preferred_date, jr.service_method, jr.status AS job_status, jr.expires_at AS job_expires_at, '
                . 's.name AS service_name, c.name AS category_name, '
                . 'q.price, q.estimated_time, q.availability AS quotation_availability, q.description AS quotation_description, '
                . 'cu.name AS customer_name, cu.email AS customer_email, cu.phone AS customer_phone, '
                . 'pu.name AS provider_name, pu.email AS provider_email, pu.phone AS provider_phone, '
                . 'pp.user_id AS provider_user_id, pp.verification_status'
            )
            ->join('job_requests jr', 'jr.id = b.job_request_id')
            ->join('services s', 's.id = jr.service_id')
            ->join('categories c', 'c.id = s.category_id')
            ->join('quotations q', 'q.id = b.quotation_id')
            ->join('users cu', 'cu.id = b.customer_id')
            ->join('provider_profiles pp', 'pp.id = b.provider_id')
            ->join('users pu', 'pu.id = pp.user_id')
            ->where('b.id', $bookingId)
            ->get()
            ->getRowArray();

        return is_array($row) ? $row : null;
    }

    private function buildBookingListQuery(string $statusFilter)
    {
        $builder = $this->db->table('bookings b')
            ->select(
                'b.*, jr.title AS job_title, jr.city, jr.area, jr.preferred_date, jr.service_method, '
                . 's.name AS service_name, q.price, q.estimated_time, '
                . 'cu.name AS customer_name, pu.name AS provider_name'
            )
            ->join('job_requests jr', 'jr.id = b.job_request_id')
            ->join('services s', 's.id = jr.service_id')
            ->join('quotations q', 'q.id = b.quotation_id')
            ->join('users cu', 'cu.id = b.customer_id')
            ->join('provider_profiles pp', 'pp.id = b.provider_id')
            ->join('users pu', 'pu.id = pp.user_id')
            ->orderBy('b.created_at', 'DESC')
            ->orderBy('b.id', 'DESC');

        $allowed = ['pending', 'accepted', 'declined', 'in_progress', 'completed', 'cancelled'];
        if (in_array($statusFilter, $allowed, true)) {
            $builder->where('b.status', $statusFilter);
        }

        return $builder;
    }
}
