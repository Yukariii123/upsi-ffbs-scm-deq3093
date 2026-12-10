<?php

namespace App\Models;

use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Model;
use DomainException;
use RuntimeException;
use Throwable;

class BookingModel extends Model
{
    public const REJECTION_REASON_MAX_LENGTH = 500;

    protected $table = 'fms_facility_bookings';

    public function records(array $user): BaseBuilder
    {
        $query = $this->builder()->select(
            'fms_facility_bookings.*, fms_facilities.name AS facility_name, fms_facilities.faculty_code,
            fms_facilities.campus, fms_facilities.capacity, fms_facilities.equipment,
            fms_users.full_name AS requester_name, fms_users.department AS requester_department'
        )->join('fms_facilities', 'fms_facilities.code = fms_facility_bookings.facility_code')
            ->join('fms_users', 'fms_users.id = fms_facility_bookings.user_id');

        return $this->scope($query, $user);
    }

    public function summary(array $user): array
    {
        $counts = ['Pending' => 0, 'Approved' => 0, 'Rejected' => 0];
        $rows = $this->scope($this->builder(), $user)
            ->select('status, COUNT(*) AS total')->groupBy('status')->get()->getResultArray();
        foreach ($rows as $row) {
            $counts[$row['status']] = (int) $row['total'];
        }

        return ['Total' => array_sum($counts)] + $counts;
    }

    public function occupancy(array $codes, string $from, string $through, ?int $exclude = null): array
    {
        if ($codes === []) {
            return [];
        }

        $query = $this->builder()->select('facility_code, booking_date, starts_at, ends_at, status')
            ->whereIn('facility_code', $codes)->where('booking_date >=', $from)
            ->where('booking_date <=', $through)->whereIn('status', ['Pending', 'Approved']);
        if ($exclude !== null) {
            $query->where('id !=', $exclude);
        }

        return $query->get()->getResultArray();
    }

    public function pendingFor(int $id, int $userId): ?array
    {
        return $this->builder()->where(['id' => $id, 'user_id' => $userId, 'status' => 'Pending'])
            ->get()->getRowArray();
    }

    public function saveRequest(array $data, int $userId, ?int $id): int
    {
        return $this->transaction(function () use ($data, $userId, $id): int {
            if ($id !== null) {
                $this->lockPending($id, $userId);
            }
            $data['facility_code'] = $this->checkAvailability($data, $id);

            if ($id !== null) {
                $this->builder()->where('id', $id)->update($data);

                return $id;
            }

            $this->builder()->insert($data + [
                'user_id' => $userId,
                'status' => 'Pending',
                'created_at' => date('Y-m-d H:i:s'),
            ]);

            return (int) $this->db->insertID();
        });
    }

    public function deleteRequest(int $id, int $userId): bool
    {
        $this->builder()->where(['id' => $id, 'user_id' => $userId, 'status' => 'Pending'])->delete();

        return $this->db->affectedRows() === 1;
    }

    public function decide(int $id, string $decision, ?string $rejectionReason = null): void
    {
        if (! in_array($decision, ['Approved', 'Rejected'], true)) {
            throw new DomainException('Choose Approve or Reject.');
        }

        $reason = null;
        if ($decision === 'Rejected') {
            $reason = trim(str_replace(["\r\n", "\r"], "\n", $rejectionReason ?? ''));
            if (mb_strlen($reason) > self::REJECTION_REASON_MAX_LENGTH || preg_match('/\S/u', $reason) !== 1) {
                throw new DomainException('Enter a rejection reason of up to ' . self::REJECTION_REASON_MAX_LENGTH . ' characters.');
            }
        }

        $this->transaction(function () use ($id, $decision, $reason): void {
            if ($decision === 'Approved') {
                $booking = $this->lockPending($id);
                $this->checkAvailability($booking, $id, ['Approved']);
            }
            $this->builder()->where(['id' => $id, 'status' => 'Pending'])->update([
                'status'           => $decision,
                'decided_at'       => date('Y-m-d H:i:s'),
                'rejection_reason' => $reason,
            ]);
            if ($this->db->affectedRows() !== 1) {
                throw new DomainException('This pending request is no longer available for that action.');
            }
        });
    }

    private function scope(BaseBuilder $query, array $user): BaseBuilder
    {
        return $user['role'] === 'Administrator'
            ? $query
            : $query->where('fms_facility_bookings.user_id', $user['id']);
    }

    private function lockPending(int $id, ?int $userId = null): array
    {
        $table = $this->db->protectIdentifiers($this->table, true);
        $booking = $this->db->query("SELECT * FROM {$table} WHERE id = ? FOR UPDATE", [$id])->getRowArray();
        if ($booking === null || $booking['status'] !== 'Pending'
            || ($userId !== null && (int) $booking['user_id'] !== $userId)
        ) {
            throw new DomainException('This pending request is no longer available for that action.');
        }

        return $booking;
    }

    private function checkAvailability(array $booking, ?int $exclude, array $statuses = ['Approved', 'Pending']): string
    {
        $facilityTable = $this->db->protectIdentifiers('fms_facilities', true);
        // Serialize reservations for the same facility, even when there are no bookings to lock yet.
        $facility = $this->db->query(
            "SELECT code FROM {$facilityTable} WHERE code = ? FOR UPDATE",
            [$booking['facility_code']]
        )->getRowArray();
        if ($facility === null) {
            throw new DomainException('Select a facility from the directory.');
        }

        $query = $this->builder()->where([
            'facility_code' => $facility['code'],
            'booking_date'  => $booking['booking_date'],
            'starts_at <'   => $booking['ends_at'],
            'ends_at >'     => $booking['starts_at'],
        ])->whereIn('status', $statuses);
        if ($exclude !== null) {
            $query->where('id !=', $exclude);
        }
        if ($query->countAllResults() > 0) {
            throw new DomainException('This time overlaps an existing booking or pending request.');
        }

        return $facility['code'];
    }

    private function transaction(callable $write): mixed
    {
        $this->db->transException(true)->transStart();
        try {
            $result = $write();
            if (! $this->db->transComplete()) {
                throw new RuntimeException('The booking transaction failed.');
            }

            return $result;
        } catch (Throwable $error) {
            $this->db->transRollback();

            throw $error;
        }
    }
}
