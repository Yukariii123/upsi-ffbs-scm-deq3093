<?php use App\Libraries\Schedule; ?>
<section class="cal-card booking-calendar" aria-labelledby="calendar-step" hidden>
    <div class="cal-head booking-step">
        <span class="booking-step-number" aria-hidden="true">2</span>
        <div><h2 id="calendar-step">Find a date and time</h2><p>Bookings open from <?= $earliest->format('j M Y') ?>.</p></div>
    </div>
    <div class="booking-calendar-message">
        <p id="calendar-status" role="status">Choose a facility to see its calendar.</p>
        <button class="btn btn-outline btn-sm" id="calendar-retry" type="button" hidden>Retry</button>
    </div>
    <div id="booking-month" hidden>
        <div class="booking-month-header">
            <h3 id="month-label" aria-live="polite"></h3>
            <div class="cal-month-actions">
                <button class="cal-nav" id="previous-month" type="button" aria-label="Previous month">‹</button>
                <button class="cal-nav" id="next-month" type="button" aria-label="Next month">›</button>
            </div>
        </div>
        <div class="cal-weekdays" aria-hidden="true">
            <?php foreach (['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $weekday): ?><span><?= $weekday ?></span><?php endforeach ?>
        </div>
        <div class="cal-days" id="booking-days" role="group" aria-labelledby="month-label"></div>
        <div class="cal-foot">
            <span class="cal-key available"><i></i>Has openings</span>
            <span class="cal-key booking-no-openings"><i></i>Fully booked</span>
        </div>
    </div>
    <section class="booking-day" id="booking-day" aria-labelledby="day-label" hidden>
        <div class="booking-day-header">
            <div><h3 id="day-label"></h3><p id="timeline-help">Drag across free time, or enter start and end times in the form.</p></div>
            <output id="timeline-preview" aria-hidden="true"></output>
        </div>
        <div class="booking-timeline" aria-hidden="true">
            <div class="booking-hour-labels">
                <?php for ($hour = Schedule::OPEN; $hour <= Schedule::CLOSE; $hour += 60): ?>
                    <span><?= Schedule::clock($hour) ?></span>
                <?php endfor ?>
            </div>
            <div class="booking-track" id="booking-track">
                <div id="busy-periods"></div>
                <div class="booking-selection" id="timeline-selection" hidden></div>
            </div>
        </div>
        <p class="booking-drag-message" id="drag-message" role="status"></p>
        <div class="booking-day-key" aria-hidden="true">
            <span class="cal-key available"><i></i>Free</span>
            <span class="cal-key booked"><i></i>Booked</span>
            <span class="cal-key pending"><i></i>Pending</span>
        </div>
        <details class="booking-busy-times">
            <summary id="busy-summary">Busy times</summary>
            <ul id="busy-times"></ul>
        </details>
    </section>
</section>
