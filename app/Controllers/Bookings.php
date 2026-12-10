<?php

namespace App\Controllers;

use App\Libraries\Schedule;
use App\Models\BookingModel;
use App\Models\FacilityModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use DateTimeImmutable;
use DomainException;

class Bookings extends BaseController
{
    public function index(): string|RedirectResponse
    {
        // Keep links to the form from before it moved off the history page working.
        $prefill = array_filter(
            $this->request->getGet(['facility', 'date', 'start', 'end', 'slot', 'edit']),
            static fn ($value) => is_string($value) && trim($value) !== ''
        );
        if ($prefill !== []) {
            return redirect()->to(site_url('bookings/new') . '?' . http_build_query($prefill));
        }

        return $this->workspace('bookings/index', 'Booking history', $this->table());
    }

    public function show(int $id): string
    {
        return $this->workspace('bookings/detail', 'Booking #BK-' . $id, ['booking' => $this->visibleBooking($id)]);
    }

    public function form(): string
    {
        $user = $this->portalUser();
        $bookings = model(BookingModel::class);
        $facilities = model(FacilityModel::class)->orderBy('faculty_code')->orderBy('name')->findAll();
        $today = new DateTimeImmutable('today');
        $earliest = Schedule::earliestBookingDate($today);
        $editing = null;
        $edit = $this->queryString('edit');
        if ($edit !== '') {
            $id = filter_var($edit, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $editing = $id ? $bookings->pendingFor($id, (int) $user['id']) : null;
            if ($editing === null) {
                throw PageNotFoundException::forPageNotFound();
            }
        }

        [$presetStart, $presetEnd] = Schedule::SLOTS[$this->queryString('slot')] ?? ['', ''];
        $start = $editing['starts_at'] ?? ($this->queryString('start') ?: $presetStart);
        $end = $editing['ends_at'] ?? ($this->queryString('end') ?: $presetEnd);
        $form = [
            'facility' => old('facility', $editing['facility_code'] ?? $this->queryString('facility'), false),
            'date'     => old('date', $editing['booking_date'] ?? $this->queryString('date'), false),
            'start'    => old('start', substr($start, 0, 5), false),
            'end'      => old('end', substr($end, 0, 5), false),
            'purpose'  => old('purpose', $editing['purpose'] ?? '', false),
        ];
        $form = array_map(static fn ($value) => is_string($value) ? $value : '', $form);

        $page = $editing === null ? 'New booking' : 'Edit booking';

        return $this->workspace('bookings/form', $page, compact('form', 'facilities', 'today', 'earliest', 'editing'));
    }

    public function approvals(): string
    {
        $faculties = array_column(model(FacilityModel::class)->orderBy('faculty_code')->findAll(), 'faculty_name', 'faculty_code');
        $view = $this->queryString('view');
        $history = $view === 'history'
            || ($view === '' && in_array($this->queryString('status'), ['Approved', 'Rejected'], true));

        return $this->workspace('bookings/approvals', 'Booking approvals', compact('faculties') + $this->table($history ? 'history' : 'queue'));
    }

    public function save(?int $id = null): RedirectResponse
    {
        $user = $this->portalUser();
        $facility = $this->request->getPost('facility');
        $date = $this->request->getPost('date');
        $start = $this->request->getPost('start');
        $end = $this->request->getPost('end');
        $slot = $this->request->getPost('slot');
        if ($start === null && $end === null && is_string($slot) && isset(Schedule::SLOTS[$slot])) {
            [$start, $end] = array_map(static fn ($time) => substr($time, 0, 5), Schedule::SLOTS[$slot]);
        }
        $purpose = $this->request->getPost('purpose');
        $purpose = is_string($purpose) ? trim($purpose) : '';
        $back = site_url('bookings/new') . ($id !== null ? '?edit=' . $id : '');

        if (! is_string($facility) || $facility === '' || strlen($facility) > 24
            || ! is_string($date) || Schedule::day($date) === null
            || $purpose === '' || mb_strlen($purpose) > 200
        ) {
            return redirect()->to($back)->withInput()->with('error', 'Choose a facility and date, and enter a purpose of up to 200 characters.');
        }
        $earliest = Schedule::earliestBookingDate();
        if ($date < $earliest->format('Y-m-d')) {
            return redirect()->to($back)->withInput()->with(
                'error', 'Leave two full days before your booking. The earliest date you can book is ' . $earliest->format('j M Y') . '.'
            );
        }

        if (! Schedule::validRange($start, $end)) {
            return redirect()->to($back)->withInput()->with('error',
                'Choose a start and end time between 08:00 and 18:00, at least 15 minutes apart and on a quarter hour.');
        }

        $bookings = model(BookingModel::class);
        try {
            $reference = $bookings->saveRequest([
                'facility_code' => $facility,
                'booking_date'  => $date,
                'starts_at'     => $start . ':00',
                'ends_at'       => $end . ':00',
                'purpose'       => $purpose,
            ], (int) $user['id'], $id);
        } catch (DomainException $error) {
            if ($id !== null && $bookings->pendingFor($id, (int) $user['id']) === null) {
                return redirect()->to(site_url('bookings'))->with('error', $error->getMessage());
            }

            return redirect()->to($back)->withInput()->with('error', $error->getMessage());
        }

        $message = $id === null
            ? "Booking #BK-{$reference} submitted for approval."
            : "Booking #BK-{$reference} updated.";
        $target = $id === null ? 'bookings/' . $reference : 'bookings';

        return redirect()->to(site_url($target))->with('success', $message);
    }

    public function delete(int $id): RedirectResponse
    {
        $deleted = model(BookingModel::class)->deleteRequest($id, (int) $this->portalUser()['id']);

        return $deleted
            ? redirect()->to(site_url('bookings'))->with('success', "Pending booking #BK-{$id} deleted.")
            : redirect()->to(site_url('bookings'))->with('error', 'You can only delete your own pending requests.');
    }

    public function rejectionForm(int $id): string|RedirectResponse
    {
        $booking = model(BookingModel::class)->records($this->portalUser())
            ->where(['fms_facility_bookings.id' => $id, 'fms_facility_bookings.status' => 'Pending'])
            ->get()->getRowArray();
        $back = $this->approvalUrl('approvals');
        if ($booking === null) {
            return redirect()->to($back)->with('error', 'This pending request is no longer available for that action.');
        }

        return $this->workspace('bookings/reject', 'Reject booking', [
            'booking' => $booking,
            'action'  => $this->approvalUrl("approvals/{$id}/decision"),
            'back'    => $back,
        ]);
    }

    public function decide(int $id): RedirectResponse
    {
        $decision = $this->request->getPost('decision');
        $reason = $this->request->getPost('rejection_reason');
        $back = $this->approvalUrl('approvals');
        try {
            model(BookingModel::class)->decide($id, is_string($decision) ? $decision : '', is_string($reason) ? $reason : null);
        } catch (DomainException $error) {
            if ($decision === 'Rejected') {
                return redirect()->to($this->approvalUrl("approvals/{$id}/reject"))
                    ->withInput()->with('error', $error->getMessage());
            }

            return redirect()->to($back)->with('error', $error->getMessage());
        }

        return redirect()->to($back)->with('success', "Booking #BK-{$id} marked as {$decision}.");
    }

    public function slip(int $id): string|RedirectResponse
    {
        $booking = $this->visibleBooking($id);
        if ($booking['status'] !== 'Approved') {
            return redirect()->to(site_url('bookings/' . $id));
        }

        return view('bookings/slip', [
            'booking' => $booking,
            'page' => 'Requisition slip #BK-' . $id,
        ]);
    }

    private function approvalUrl(string $path): string
    {
        $query = $this->request->getUri()->getQuery(['only' => ['q', 'faculty', 'sort', 'page']]);

        return site_url($path) . ($query === '' ? '' : '?' . $query);
    }

    private function table(?string $approvalView = null): array
    {
        $search = mb_substr($this->queryString('q'), 0, 100);
        $statuses = match ($approvalView) {
            'queue' => ['Pending'],
            'history' => ['Approved', 'Rejected'],
            default => ['Pending', 'Approved', 'Rejected'],
        };
        $status = $this->queryString('status');
        $faculty = $this->queryString('faculty');
        $query = model(BookingModel::class)->records($this->portalUser());

        if (count($statuses) === 1 || ! in_array($status, $statuses, true)) {
            $status = '';
        }
        if ($status !== '') {
            $query->where('fms_facility_bookings.status', $status);
        } elseif ($approvalView !== null) {
            $query->whereIn('fms_facility_bookings.status', $statuses);
        }
        if ($approvalView !== null && $faculty !== '') {
            $query->where('fms_facilities.faculty_code', $faculty);
        }
        if ($search !== '') {
            $query->groupStart()->like('fms_facilities.name', $search)->orLike('purpose', $search)
                ->orLike('booking_date', $search);
            if ($approvalView !== null) {
                $query->orLike('fms_users.full_name', $search);
            }
            if (preg_match('/^(?:#?bk-)?(\d+)$/iD', $search, $parts)) {
                $query->orLike('fms_facility_bookings.id', $parts[1]);
            }
            $query->groupEnd();
        }

        if ($approvalView === null) {
            $records = $query->orderBy('fms_facility_bookings.created_at', 'DESC')
                ->orderBy('fms_facility_bookings.id', 'DESC')->get()->getResultArray();

            return compact('records', 'search', 'status', 'statuses', 'approvalView');
        }

        $sortOptions = [
            'newest' => ['Submitted: newest first', 'fms_facility_bookings.created_at', 'DESC'],
            'oldest' => ['Submitted: oldest first', 'fms_facility_bookings.created_at', 'ASC'],
            'date-asc' => ['Booking date: earliest first', 'fms_facility_bookings.booking_date', 'ASC'],
            'date-desc' => ['Booking date: latest first', 'fms_facility_bookings.booking_date', 'DESC'],
            'facility' => ['Facility: A–Z', 'fms_facilities.name', 'ASC'],
            'requester' => ['Requester: A–Z', 'fms_users.full_name', 'ASC'],
        ];
        $sort = $this->queryString('sort');
        $sort = isset($sortOptions[$sort]) ? $sort : 'newest';
        [, $column, $direction] = $sortOptions[$sort];

        $perPage = 10;
        $total = $query->countAllResults(false);
        $lastPage = max(1, (int) ceil($total / $perPage));
        $currentPage = min($lastPage, max(1, (int) $this->queryString('page')));
        $offset = ($currentPage - 1) * $perPage;

        $query->orderBy($column, $direction);
        if ($column === 'fms_facility_bookings.booking_date') {
            $query->orderBy('fms_facility_bookings.starts_at', $direction);
        }
        $records = $query->orderBy('fms_facility_bookings.id', $direction)
            ->get($perPage, $offset)->getResultArray();

        return compact(
            'records', 'search', 'status', 'statuses', 'approvalView', 'faculty', 'sort', 'sortOptions',
            'total', 'currentPage', 'lastPage', 'offset'
        );
    }

    private function visibleBooking(int $id): array
    {
        $booking = model(BookingModel::class)->records($this->portalUser())
            ->where('fms_facility_bookings.id', $id)->get()->getRowArray();

        return $booking ?? throw PageNotFoundException::forPageNotFound();
    }
}
