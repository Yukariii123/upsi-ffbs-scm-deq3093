export function clock(minutes) {
    return `${String(Math.floor(minutes / 60)).padStart(2, '0')}:${String(minutes % 60).padStart(2, '0')}`;
}

export function bookingTimeline({ open, close, step, select }) {
    const track = document.querySelector('#booking-track');
    const blocks = document.querySelector('#busy-periods');
    const busyList = document.querySelector('#busy-times');
    const busySummary = document.querySelector('#busy-summary');
    const selection = document.querySelector('#timeline-selection');
    const preview = document.querySelector('#timeline-preview');
    const message = document.querySelector('#drag-message');
    let periods = [];
    let savedRange = null;
    let savedConflict = false;
    let drag = null;

    const percent = minutes => `${100 * minutes / (close - open)}%`;
    const timeLabel = (start, end) => `${clock(start)}–${clock(end)}`;

    function place(element, start, end) {
        element.style.top = percent(start - open);
        element.style.height = percent(end - start);
    }

    function draw(range, conflict = false) {
        selection.hidden = !range;
        selection.classList.toggle('is-conflict', conflict);
        preview.textContent = range ? timeLabel(...range) : '';
        if (range) place(selection, ...range);
    }

    function show(nextPeriods) {
        periods = nextPeriods;
        drag = null;
        message.textContent = '';
        const bars = [];
        const entries = [];
        for (const { start, end, state } of periods) {
            if (state === 'Available') continue;
            const bar = document.createElement('div');
            bar.className = `booking-busy ${state.toLowerCase()}`;
            if (end - start >= 45) bar.textContent = `${state} · ${timeLabel(start, end)}`;
            place(bar, start, end);
            bars.push(bar);
            const entry = document.createElement('li');
            entry.textContent = `${timeLabel(start, end)} · ${state}`;
            entries.push(entry);
        }
        blocks.replaceChildren(...bars);
        busyList.replaceChildren(...entries);
        busySummary.textContent = entries.length ? `Busy times (${entries.length})` : 'No busy times';
        busySummary.parentElement.open = false;
    }

    function setSelection(range, conflict) {
        savedRange = range;
        savedConflict = conflict;
        if (!drag) draw(range, conflict);
    }

    function point(event) {
        const rect = track.getBoundingClientRect();
        return (event.clientY - rect.top) / rect.height * (close - open) / step;
    }

    function rangeAt(event) {
        const edge = Math.min(close, Math.max(open, open + Math.round(point(event)) * step));
        const { anchor, free, y } = drag;
        const backwards = event.clientY < y && edge <= anchor;
        const range = backwards
            ? [Math.max(free.start, edge), anchor + step]
            : [anchor, Math.min(free.end, Math.max(anchor + step, edge))];
        return { range, hitBusy: edge < free.start || edge > free.end };
    }

    track.addEventListener('pointerdown', event => {
        if (event.button !== 0 || !event.isPrimary || drag) return;
        const anchor = Math.min(close - step, open + Math.max(0, Math.floor(point(event))) * step);
        const free = periods.find(period => period.state === 'Available' && anchor >= period.start && anchor < period.end);
        if (!free) {
            message.textContent = 'Start in a free part of the timeline.';
            return;
        }
        event.preventDefault();
        message.textContent = '';
        drag = { pointer: event.pointerId, y: event.clientY, anchor, free };
        track.setPointerCapture(event.pointerId);
        draw([anchor, anchor + step]);
    });
    track.addEventListener('pointermove', event => {
        if (drag?.pointer === event.pointerId) draw(rangeAt(event).range);
    });
    track.addEventListener('pointerup', event => {
        if (drag?.pointer !== event.pointerId) return;
        const { range, hitBusy } = rangeAt(event);
        drag = null;
        select(...range);
        if (hitBusy) message.textContent = 'Your selection stopped at a busy period.';
    });
    track.addEventListener('lostpointercapture', event => {
        if (drag?.pointer !== event.pointerId) return;
        drag = null;
        draw(savedRange, savedConflict);
    });

    return { show, setSelection };
}
