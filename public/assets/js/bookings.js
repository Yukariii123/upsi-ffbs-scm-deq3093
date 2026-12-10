import { bookingTimeline, clock } from './booking-timeline.js';

const form = document.querySelector('.booking-form');
const faculty = document.querySelector('#booking-faculty');
const facility = document.querySelector('#booking-facility');
const date = document.querySelector('#booking-date');
const start = document.querySelector('#booking-start');
const end = document.querySelector('#booking-end');
const purpose = document.querySelector('#booking-purpose');
const facilitySpec = document.querySelector('#facility-spec');
const calendar = document.querySelector('.booking-calendar');
const calendarStatus = document.querySelector('#calendar-status');
const monthPanel = document.querySelector('#booking-month');
const monthLabel = document.querySelector('#month-label');
const monthGrid = document.querySelector('#booking-days');
const previous = document.querySelector('#previous-month');
const next = document.querySelector('#next-month');
const retry = document.querySelector('#calendar-retry');
const dayPanel = document.querySelector('#booking-day');
const dayLabel = document.querySelector('#day-label');
const rangeStatus = document.querySelector('#booking-range-status');
const counter = document.querySelector('#purpose-counter');

const facilityOptions = [...facility.options];
const earliestMonth = date.min.slice(0, 7);
const latestMonth = date.max.slice(0, 7);
const formatMonth = new Intl.DateTimeFormat('en-GB', { month: 'long', year: 'numeric', timeZone: 'UTC' });
const formatDay = new Intl.DateTimeFormat('en-GB', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric', timeZone: 'UTC' });
const asDate = value => new Date(`${value}T00:00:00Z`);
const timeline = bookingTimeline({
    open: Number(form.dataset.open),
    close: Number(form.dataset.close),
    step: Number(form.dataset.step),
    select(from, to) {
        start.value = clock(from);
        end.value = clock(to);
        updateRange();
    },
});
let month = date.value && date.validity.valid ? date.value.slice(0, 7) : earliestMonth;
let days = null;
let selectedDay = null;
let pendingRequest;

function updateRange() {
    end.setCustomValidity('');
    let message = '';
    let conflict = '';
    const from = start.valueAsNumber / 60000;
    const to = end.valueAsNumber / 60000;
    const hasRange = date.validity.valid && start.validity.valid && end.validity.valid;
    if (hasRange) {
        if (from >= to) {
            conflict = 'End time must be after start time.';
        } else if (selectedDay?.periods.some(period => period.state !== 'Available' && period.start < to && period.end > from)) {
            conflict = 'This time overlaps a booking or pending request. Choose a free range.';
        } else {
            const hours = Math.floor((to - from) / 60);
            const minutes = (to - from) % 60;
            const duration = [hours && `${hours}h`, minutes && `${minutes}m`].filter(Boolean).join(' ');
            const availability = selectedDay ? ' is available to request.' : '. Availability will be checked when you submit.';
            message = `${clock(from)}–${clock(to)} (${duration})${availability}`;
        }
    }
    end.setCustomValidity(conflict);
    rangeStatus.textContent = conflict || message;
    rangeStatus.classList.toggle('is-conflict', Boolean(conflict));
    rangeStatus.hidden = !rangeStatus.textContent;
    timeline.setSelection(hasRange && from < to ? [from, to] : null, Boolean(conflict));
}

function showSelectedDay() {
    const key = date.value;
    for (const button of monthGrid.querySelectorAll('button')) {
        const selected = button.dataset.date === key;
        button.classList.toggle('is-selected', selected);
        button.setAttribute('aria-pressed', String(selected));
    }
    const day = date.validity.valid ? days?.[key] : null;
    dayPanel.hidden = !day;
    if (day) {
        selectedDay = day;
        calendarStatus.textContent = day.counts.Available > 0
            ? 'Choose an open time on the timeline below.'
            : 'This date is fully booked. Try another date.';
        dayLabel.textContent = formatDay.format(asDate(key));
        timeline.show(day.periods);
    } else if (days) {
        const hasOpenings = Object.entries(days).some(([dayKey, availability]) => dayKey >= date.min && availability.counts.Available > 0);
        calendarStatus.textContent = hasOpenings
            ? 'Choose a date to see its timeline.'
            : 'No openings this month. Try another month or facility.';
    }
    updateRange();
}

function renderMonth() {
    const first = asDate(`${month}-01`);
    monthLabel.textContent = formatMonth.format(first);
    previous.disabled = month === earliestMonth;
    next.disabled = month === latestMonth;
    const cells = Array.from({ length: first.getUTCDay() }, () => document.createElement('span'));
    for (const [key, day] of Object.entries(days ?? {})) {
        const cell = document.createElement('button');
        const tooSoon = key < date.min;
        const available = day.counts.Available > 0;
        cell.type = 'button';
        cell.className = `cal-day ${tooSoon ? 'is-too-soon' : available ? 'has-openings' : 'no-openings'}`;
        cell.dataset.date = key;
        cell.disabled = tooSoon;
        const number = document.createElement('span');
        number.className = 'booking-day-number';
        number.textContent = Number(key.slice(-2));
        cell.append(number);
        const description = tooSoon ? 'Too soon to book' : available ? 'Has openings' : 'Fully booked';
        cell.setAttribute('aria-label', `${formatDay.format(asDate(key))}, ${description.toLowerCase()}`);
        cell.title = description;
        if (key === date.dataset.today) cell.setAttribute('aria-current', 'date');
        cells.push(cell);
    }
    monthGrid.replaceChildren(...cells);
    showSelectedDay();
}

async function loadMonth() {
    pendingRequest?.abort();
    days = null;
    retry.hidden = true;
    monthPanel.hidden = !facility.value;
    monthGrid.setAttribute('aria-busy', String(Boolean(facility.value)));
    renderMonth();
    if (!facility.value) {
        calendarStatus.textContent = 'Choose a facility to see its calendar.';
        return;
    }

    const request = new AbortController();
    pendingRequest = request;
    const url = new URL(form.dataset.availabilityUrl);
    url.searchParams.set('facility', facility.value);
    url.searchParams.set('month', month);
    if (form.dataset.editId) url.searchParams.set('edit', form.dataset.editId);
    calendarStatus.textContent = 'Checking availability…';
    try {
        const response = await fetch(url, { signal: request.signal, headers: { Accept: 'application/json' } });
        if (!response.ok) throw new Error('Could not load availability');
        const data = await response.json();
        if (request.signal.aborted) return;
        days = data.days;
        renderMonth();
    } catch (error) {
        if (request.signal.aborted) return;
        calendarStatus.textContent = 'Could not load availability. Try again or enter a date and time to submit for checking.';
        retry.hidden = false;
    } finally {
        if (!request.signal.aborted) monthGrid.setAttribute('aria-busy', 'false');
    }
}

function resetRange() {
    selectedDay = null;
    start.value = '';
    end.value = '';
}

function changeDate() {
    resetRange();
    const desired = date.value.slice(0, 7);
    if (date.validity.valid && desired !== month && facility.value) {
        month = desired;
        loadMonth();
    } else {
        showSelectedDay();
    }
}

function describeFacility() {
    facilitySpec.textContent = facility.selectedOptions[0]?.dataset.details ?? 'Select a facility to see its location and capacity.';
}

function changeFacility() {
    describeFacility();
    resetRange();
    if (date.validity.valid) month = date.value.slice(0, 7);
    loadMonth();
}

function moveMonth(offset) {
    const first = asDate(`${month}-01`);
    first.setUTCMonth(first.getUTCMonth() + offset);
    month = first.toISOString().slice(0, 7);
    loadMonth();
}

document.querySelector('#faculty-field').hidden = false;
calendar.hidden = false;
describeFacility();
faculty.addEventListener('change', () => {
    const selected = facility.value;
    facility.replaceChildren(...facilityOptions.filter(option => !option.value || !faculty.value || option.dataset.faculty === faculty.value));
    facility.value = facilityOptions.some(option => option.parentElement === facility && option.value === selected) ? selected : '';
    if (facility.value !== selected) changeFacility();
});
facility.addEventListener('change', changeFacility);
date.addEventListener('change', changeDate);
monthGrid.addEventListener('click', event => {
    const key = event.target.closest('button')?.dataset.date;
    if (!key || key === date.value) return;
    date.value = key;
    changeDate();
});
previous.addEventListener('click', () => moveMonth(-1));
next.addEventListener('click', () => moveMonth(1));
retry.addEventListener('click', loadMonth);
start.addEventListener('input', updateRange);
end.addEventListener('input', updateRange);
purpose.addEventListener('input', () => { counter.textContent = `${purpose.value.length} / 200`; });
loadMonth();
