/*
 * AI Contribution: 20%
 * Independent Contribution: 80%
 *
 * AI-assisted sections:
 * - Code review of fetch error handling during live seat refreshes.
 * - Helper logic for disabling unavailable seat buttons in the DOM.
 *
 * Independently developed:
 * - Interactive 33-seater bus seat-map rendering and selection state tracking.
 * - Dynamic fare total calculation, schedule filtering, and form validation.
 */

document.addEventListener('DOMContentLoaded', () => {
    const routeFilterForm = document.getElementById('routeFilterForm');
    const routeFilter = document.getElementById('routeFilter');
    const scheduleSelect = document.getElementById('scheduleSelect');
    const refreshBtn = document.getElementById('refreshSeatsBtn');
    const busSeatGrid = document.getElementById('busSeatGrid');
    const classLegend = document.getElementById('classLegend');
    const holdWindowBadge = document.getElementById('holdWindowBadge');
    const tripSummaryBox = document.getElementById('tripSummaryBox');
    const selectedSeatsList = document.getElementById('selectedSeatsList');
    const selectedCountEl = document.getElementById('selectedCount');
    const totalFareDisplay = document.getElementById('totalFareDisplay');
    const formScheduleId = document.getElementById('formScheduleId');
    const formSelectedSeats = document.getElementById('formSelectedSeats');
    const proceedHoldBtn = document.getElementById('proceedHoldBtn');

    // Reset schedule_id when corridor changes so stale schedule IDs never carry over
    const travelDateFilter = document.getElementById('travelDateFilter');
    function submitFilterReload() {
        if (scheduleSelect) {
            scheduleSelect.disabled = true;
        }
        const params = new URLSearchParams();
        if (routeFilter && routeFilter.value && routeFilter.value !== '0') {
            params.set('route_id', routeFilter.value);
        }
        if (travelDateFilter && travelDateFilter.value) {
            params.set('date', travelDateFilter.value);
        }
        const qs = params.toString();
        window.location.href = `${window.PST_BASE_URL}/views/book_ticket.php${qs ? '?' + qs : ''}`;
    }
    if (routeFilter && routeFilterForm) {
        routeFilter.addEventListener('change', submitFilterReload);
    }
    if (travelDateFilter && routeFilterForm) {
        travelDateFilter.addEventListener('change', submitFilterReload);
    }

    if (!scheduleSelect || !busSeatGrid) return;

    let seatCatalog = {};
    let selectedSeats = new Set();

    function sanitizeHexColor(color) {
        if (typeof color === 'string' && /^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/.test(color.trim())) {
            return color.trim();
        }
        return '#1e3a5f';
    }

    function formatPositionTag(pos) {
        if (pos === 'window') return 'WIN';
        if (pos === 'aisle') return 'AISLE';
        if (pos === 'back_row') return 'BACK';
        return '';
    }

    function setMessageBox(container, className, text) {
        container.replaceChildren();
        const box = document.createElement('div');
        box.className = className;
        box.textContent = text;
        container.appendChild(box);
    }

    function renderLegend(classes) {
        classLegend.replaceChildren();
        classes.forEach(cls => {
            const card = document.createElement('div');
            card.className = 'legend-card';
            card.style.borderLeft = `4px solid ${sanitizeHexColor(cls.badge_color)}`;

            const title = document.createElement('strong');
            title.textContent = cls.class_name || '';

            const price = document.createElement('span');
            price.style.fontWeight = '700';
            price.textContent = `GH\u20B5 ${parseFloat(cls.fare_amount || 0).toFixed(2)}`;

            const desc = document.createElement('small');
            desc.textContent = cls.description || '';

            card.append(title, price, desc);
            classLegend.appendChild(card);
        });
    }

    function updateSelectionUI() {
        const sorted = Array.from(selectedSeats).sort((a, b) => a - b);
        selectedCountEl.textContent = String(sorted.length);

        let total = 0;
        selectedSeatsList.replaceChildren();

        if (sorted.length === 0) {
            const emptyMsg = document.createElement('span');
            emptyMsg.className = 'muted';
            emptyMsg.textContent = 'No seats selected yet. Click available seats on the bus map.';
            selectedSeatsList.appendChild(emptyMsg);
        } else {
            sorted.forEach(num => {
                const info = seatCatalog[num];
                if (!info) return;
                const priceNum = parseFloat(info.seat_price || 0);
                total += priceNum;

                const pill = document.createElement('span');
                pill.className = 'seat-pill';
                pill.textContent = `Seat ${num} (${info.class_name}) — GH\u20B5 ${priceNum.toFixed(2)}`;
                selectedSeatsList.appendChild(pill);
            });
        }

        totalFareDisplay.textContent = `GH\u20B5 ${total.toFixed(2)}`;

        if (formSelectedSeats) {
            formSelectedSeats.value = sorted.join(',');
        }
        if (proceedHoldBtn) {
            proceedHoldBtn.disabled = sorted.length === 0;
        }
    }

    function createSeatButton(seatData) {
        const seatNum = parseInt(seatData.seat_number, 10);
        seatCatalog[seatNum] = seatData;

        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'seat-btn';
        btn.style.borderTop = `4px solid ${sanitizeHexColor(seatData.badge_color)}`;

        const posTag = formatPositionTag(seatData.seat_position);
        const priceFormatted = parseFloat(seatData.seat_price || 0).toFixed(2);
        const status = seatData.availability;

        if (status === 'booked') {
            btn.classList.add('seat-booked');
            btn.disabled = true;
            btn.title = `Seat ${seatNum} (${seatData.class_name}, ${posTag}) - Already Booked`;
        } else if (status === 'held') {
            btn.classList.add('seat-held');
            btn.disabled = true;
            btn.title = `Seat ${seatNum} (${seatData.class_name}, ${posTag}) - Temporarily Held`;
        } else if (status !== 'available') {
            btn.classList.add('seat-unavailable');
            btn.disabled = true;
            btn.title = `Seat ${seatNum} - Unavailable`;
        } else {
            btn.classList.add('seat-available');
            if (selectedSeats.has(seatNum)) {
                btn.classList.add('seat-selected');
            }
            btn.title = `Seat ${seatNum} | ${seatData.class_name} (${posTag}) | GH\u20B5 ${priceFormatted}`;
            btn.addEventListener('click', () => {
                if (selectedSeats.has(seatNum)) {
                    selectedSeats.delete(seatNum);
                    btn.classList.remove('seat-selected');
                } else {
                    if (selectedSeats.size >= 6) {
                        alert('You can reserve up to 6 seats per booking.');
                        return;
                    }
                    selectedSeats.add(seatNum);
                    btn.classList.add('seat-selected');
                }
                updateSelectionUI();
            });
        }

        const numEl = document.createElement('span');
        numEl.className = 'seat-num';
        numEl.textContent = String(seatNum);

        const clsEl = document.createElement('span');
        clsEl.className = 'seat-cls';
        clsEl.textContent = `${(seatData.class_name || '').substring(0, 3).toUpperCase()} \u00B7 ${posTag}`;

        btn.append(numEl, clsEl);
        return btn;
    }

    /**
     * Renders the cabin dynamically from database seat_position values:
     * - 'window' & 'aisle' seats form 2x2 rows across the center aisle
     * - 'back_row' seats form the rear bench
     */
    function renderBusLayout(seats) {
        busSeatGrid.replaceChildren();
        seatCatalog = {};

        const sortedSeats = [...seats].sort((a, b) => parseInt(a.seat_number, 10) - parseInt(b.seat_number, 10));
        const mainCabinSeats = sortedSeats.filter(s => s.seat_position !== 'back_row');
        const backRowSeats = sortedSeats.filter(s => s.seat_position === 'back_row');

        for (let i = 0; i < mainCabinSeats.length; i += 4) {
            const chunk = mainCabinSeats.slice(i, i + 4);
            const rowDiv = document.createElement('div');
            rowDiv.className = 'bus-row';

            // Left pair (up to 2 seats)
            for (let leftIdx = 0; leftIdx < 2; leftIdx++) {
                if (chunk[leftIdx]) {
                    rowDiv.appendChild(createSeatButton(chunk[leftIdx]));
                } else {
                    const spacer = document.createElement('div');
                    rowDiv.appendChild(spacer);
                }
            }

            // Center aisle
            const aisle = document.createElement('div');
            aisle.className = 'bus-aisle';
            aisle.textContent = 'AISLE';
            rowDiv.appendChild(aisle);

            // Right pair (up to 2 seats)
            for (let rightIdx = 2; rightIdx < 4; rightIdx++) {
                if (chunk[rightIdx]) {
                    rowDiv.appendChild(createSeatButton(chunk[rightIdx]));
                } else {
                    const spacer = document.createElement('div');
                    rowDiv.appendChild(spacer);
                }
            }

            busSeatGrid.appendChild(rowDiv);
        }

        if (backRowSeats.length > 0) {
            const backDiv = document.createElement('div');
            backDiv.className = 'bus-row bus-back-row';
            backDiv.style.gridTemplateColumns = `repeat(${backRowSeats.length}, 1fr)`;
            backRowSeats.forEach(seatData => {
                backDiv.appendChild(createSeatButton(seatData));
            });
            busSeatGrid.appendChild(backDiv);
        }
    }

    function renderTripSummary(sch) {
        tripSummaryBox.replaceChildren();

        const routeLine = document.createElement('p');
        const routeStrong = document.createElement('strong');
        routeStrong.textContent = `${sch.origin || ''} \u2192 ${sch.destination || ''}`;
        routeLine.appendChild(routeStrong);

        if (parseInt(sch.is_demo, 10) === 1) {
            routeLine.appendChild(document.createTextNode(' '));
            const demoBadge = document.createElement('span');
            demoBadge.className = 'badge badge-demo';
            demoBadge.textContent = 'Demo Trip';
            routeLine.appendChild(demoBadge);
        }

        const depLine = document.createElement('p');
        depLine.className = 'muted';
        depLine.textContent = `Departure: ${sch.departure_datetime || ''}`;

        const arrLine = document.createElement('p');
        arrLine.className = 'muted';
        const durText = sch.estimated_duration ? ` (${sch.estimated_duration})` : '';
        arrLine.textContent = `Est. Arrival: ${sch.estimated_arrival_datetime || ''}${durText}`;

        tripSummaryBox.append(routeLine, depLine, arrLine);
    }

    async function loadScheduleSeats(scheduleId) {
        if (!scheduleId || scheduleId <= 0) {
            setMessageBox(busSeatGrid, 'alert alert-warning', 'No active schedule selected.');
            return;
        }

        selectedSeats.clear();
        updateSelectionUI();

        if (formScheduleId) {
            formScheduleId.value = String(scheduleId);
        }

        const loadingP = document.createElement('p');
        loadingP.className = 'muted';
        loadingP.textContent = 'Refreshing live 33-seat availability...';
        busSeatGrid.replaceChildren(loadingP);

        try {
            const resp = await fetch(`${window.PST_BASE_URL}/actions/get_seats_action.php?schedule_id=${encodeURIComponent(scheduleId)}`);
            const data = await resp.json();

            if (!data.success) {
                setMessageBox(busSeatGrid, 'alert alert-error', data.error || 'Unable to load seats.');
                return;
            }

            // Ensure formScheduleId matches the schedule returned by the server
            if (formScheduleId && data.schedule && data.schedule.schedule_id) {
                formScheduleId.value = String(data.schedule.schedule_id);
            }

            if (holdWindowBadge && data.hold_minutes) {
                holdWindowBadge.textContent = `Hold Window: ${parseInt(data.hold_minutes, 10)} mins`;
            }

            if (data.schedule) {
                renderTripSummary(data.schedule);
            }

            renderLegend(data.classes || []);
            renderBusLayout(data.seats || []);
        } catch (err) {
            setMessageBox(busSeatGrid, 'alert alert-error', 'Network error loading seat map.');
        }
    }

    scheduleSelect.addEventListener('change', () => {
        const chosenId = parseInt(scheduleSelect.value, 10);
        loadScheduleSeats(chosenId);
    });

    if (refreshBtn) {
        refreshBtn.addEventListener('click', () => {
            const chosenId = parseInt(scheduleSelect.value, 10);
            loadScheduleSeats(chosenId);
        });
    }

    const activeScheduleId = parseInt(scheduleSelect.value, 10) || window.PST_INITIAL_SCHEDULE;
    if (activeScheduleId > 0) {
        loadScheduleSeats(activeScheduleId);
    }
});