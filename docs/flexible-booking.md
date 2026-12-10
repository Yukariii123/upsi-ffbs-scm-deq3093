# Flexible facility booking

Faculty users choose a facility first, then pick a day from its availability calendar beside the booking form. The selected day opens a timeline. Dragging across it fills in the form’s start and end; the same fields can be set directly using a keyboard or on a phone.

## Rules

- One facility and one date per request, in campus time (Asia/Kuala_Lumpur). New and updated requests must leave two full calendar days before the booking. For example, a request submitted on 30 November can book 3 December or later.
- Bookable hours are 08:00–18:00 continuously, including lunch. Times snap to 15-minute boundaries; the shortest request is 15 minutes.
- A calendar date has an opening if it has at least one free 15-minute block. Pending and Approved requests block overlapping time; Rejected requests do not. Back-to-back bookings are allowed.
- Editing a pending request preserves its exact times and excludes that request from its own availability. The server rechecks conflicts when saving. The existing approval process and standalone calendar remain available.
- The standalone calendar and overview reflect quarter-hour availability. Existing booking records and links with preset slot parameters continue to work.

## Implementation and checks

1. Keep time validation and availability calculations in `app/Libraries/Schedule.php`. Use the existing transactional write path in `app/Models/BookingModel.php` and `starts_at` / `ends_at` columns, with no migration.
2. Serve a selected facility’s month in one availability request. Expose dates, times, and booking states only.
3. Render the guided form in `app/Views/bookings/` with the existing portal styles and browser JavaScript. Keep date and time fields usable without drag; stack the steps on narrow screens.
4. Run `vendor/bin/phpunit --no-coverage` and `node --input-type=module --check < public/assets/js/bookings.js`. With the local MariaDB app at `http://localhost:8080/` (`php spark serve`), verify date navigation, drag and manual entry, conflicting and adjacent ranges, edits, and standalone calendar links.
