/**
 * DateTimeController
 * Shared logic for the enhanced date/time picker in Create and Edit Exam modals.
 */
class DateTimeController {
    constructor(config) {
        this.config = config;
        this.controls = {
            dateInput: document.getElementById(config.dateInputId),
            timeInput: document.getElementById(config.timeInputId),
            hiddenInput: document.getElementById(config.hiddenInputId),
            clock: document.getElementById(config.clockId),
            periodToggle: document.getElementById(config.periodToggleId),
            presets: Array.from(
                document.querySelectorAll(config.presetsSelector || '[data-time-preset]')
            ),
            calendar: {
                container: document.getElementById(config.calendarContainerId),
                grid: document.getElementById(config.calendarGridId),
                label: document.getElementById(config.calendarLabelId),
                prevBtn: document.getElementById(config.calendarPrevBtnId),
                nextBtn: document.getElementById(config.calendarNextBtnId),
                cursor: new Date()
            }
        };

        if (this.controls.clock) {
            this.controls.hourHand = this.controls.clock.querySelector('[data-hand="hour"]');
            this.controls.minuteHand = this.controls.clock.querySelector('[data-hand="minute"]');
        }

        this.init();
    }

    init() {
        if (!this.controls.dateInput || !this.controls.timeInput || !this.controls.hiddenInput) {
            console.warn('[DateTimeController] Required controls not found', this.config);
            return;
        }

        this.setupDefaults();
        this.setupListeners();
        this.setupCalendar();
        this.syncAll();
    }

    setupDefaults() {
        const today = new Date();
        const year = today.getFullYear();
        const month = String(today.getMonth() + 1).padStart(2, '0');
        const day = String(today.getDate()).padStart(2, '0');

        if (this.controls.dateInput) {
            this.controls.dateInput.min = `${year}-${month}-${day}`;
            if (!this.controls.dateInput.value) {
                const defaults = this.getDefaultDateTime();
                this.controls.dateInput.value = defaults.date;
            }
        }

        if (this.controls.timeInput && !this.controls.timeInput.value) {
            const defaults = this.getDefaultDateTime();
            this.controls.timeInput.value = defaults.time;
        }
    }

    getDefaultDateTime() {
        const now = new Date();
        now.setMinutes(now.getMinutes() + 60);
        now.setSeconds(0, 0);
        const minutes = now.getMinutes();
        const snappedMinutes = Math.ceil(minutes / 15) * 15;
        now.setMinutes(snappedMinutes);

        const year = now.getFullYear();
        const month = String(now.getMonth() + 1).padStart(2, '0');
        const day = String(now.getDate()).padStart(2, '0');
        const date = `${year}-${month}-${day}`;
        const time = now.toTimeString().slice(0, 5);

        return { date, time };
    }

    setupListeners() {
        // Date Input
        if (this.controls.dateInput) {
            this.controls.dateInput.addEventListener('change', () => {
                this.enforceDateMin();
                this.syncHidden();
                this.renderInlineCalendar();
            });
        }

        // Time Input
        if (this.controls.timeInput) {
            this.controls.timeInput.addEventListener('change', () => {
                this.controls.timeInput.value = this.normalizeTimeValue(
                    this.controls.timeInput.value
                );
                this.updatePeriodButton();
                this.updateClockHands();
                this.syncHidden();
            });

            this.controls.timeInput.addEventListener('input', () => {
                this.updatePeriodButton();
                const timeValue = this.controls.timeInput.value;
                if (timeValue && this.isValidTime(timeValue)) {
                    this.controls.timeInput.classList.remove('is-invalid');
                    this.controls.timeInput.classList.add('is-valid');
                } else {
                    this.controls.timeInput.classList.remove('is-valid');
                }
            });

            this.controls.timeInput.addEventListener('keydown', (e) => {
                if (e.key === 'ArrowUp' || e.key === 'ArrowDown') {
                    e.preventDefault();
                    this.adjustTimeByKeyboard(e.key === 'ArrowUp' ? 1 : -1);
                } else if (e.key === 'Enter') {
                    e.preventDefault();
                    this.controls.timeInput.blur();
                }
            });

            this.controls.timeInput.addEventListener('blur', () => {
                const timeValue = this.controls.timeInput.value;
                if (timeValue) {
                    this.controls.timeInput.value = this.normalizeTimeValue(timeValue);
                }
                this.updatePeriodButton();
                this.syncHidden();
            });
        }

        // Period Toggle
        if (this.controls.periodToggle) {
            this.controls.periodToggle.addEventListener('click', () => {
                const period = this.controls.periodToggle.dataset.period || 'AM';
                const [hoursStr = '0', minutesStr = '00'] =
                    this.controls.timeInput.value.split(':');
                let hour = parseInt(hoursStr, 10);
                if (isNaN(hour)) hour = 0;

                if (period === 'AM') {
                    hour = (hour % 12) + 12; // switch to PM
                } else {
                    hour = hour % 12; // switch to AM
                }

                this.controls.timeInput.value = `${String(hour).padStart(2, '0')}:${minutesStr || '00'}`;
                this.updatePeriodButton();
                this.updateClockHands();
                this.syncHidden();
            });
        }

        // Presets
        this.controls.presets.forEach((preset) => {
            preset.addEventListener('click', () => {
                const time = preset.getAttribute('data-time-preset');
                if (time && this.controls.timeInput) {
                    this.controls.timeInput.value = time;
                    this.controls.timeInput.dispatchEvent(new Event('change'));
                }
            });
        });
    }

    setupCalendar() {
        const { calendar } = this.controls;
        if (!calendar.container || !calendar.grid || !calendar.label) return;

        calendar.prevBtn?.addEventListener('click', () => {
            calendar.cursor.setMonth(calendar.cursor.getMonth() - 1);
            this.renderInlineCalendar();
        });

        calendar.nextBtn?.addEventListener('click', () => {
            calendar.cursor.setMonth(calendar.cursor.getMonth() + 1);
            this.renderInlineCalendar();
        });

        this.renderInlineCalendar();
    }

    renderInlineCalendar() {
        const { calendar, dateInput } = this.controls;
        if (!calendar.container || !calendar.grid || !calendar.label) return;

        const selectedDate = dateInput?.value ? new Date(dateInput.value) : null;
        const today = new Date();
        today.setHours(0, 0, 0, 0);
        const minDate = dateInput?.min ? new Date(dateInput.min) : today;
        minDate.setHours(0, 0, 0, 0);

        // Clamp cursor to min date
        if (calendar.cursor < minDate) {
            // Only clamp if we are viewing a past month entirely
            const cursorEnd = new Date(
                calendar.cursor.getFullYear(),
                calendar.cursor.getMonth() + 1,
                0
            );
            if (cursorEnd < minDate) {
                calendar.cursor = new Date(minDate.getFullYear(), minDate.getMonth(), 1);
            }
        }

        const firstDayOfMonth = new Date(
            calendar.cursor.getFullYear(),
            calendar.cursor.getMonth(),
            1
        );
        const lastDayOfMonth = new Date(
            calendar.cursor.getFullYear(),
            calendar.cursor.getMonth() + 1,
            0
        );
        const startWeekday = firstDayOfMonth.getDay();
        const totalCells = Math.ceil((startWeekday + lastDayOfMonth.getDate()) / 7) * 7;

        calendar.label.textContent = firstDayOfMonth.toLocaleDateString('en-US', {
            month: 'long',
            year: 'numeric'
        });
        calendar.grid.innerHTML = '';

        for (let cellIndex = 0; cellIndex < totalCells; cellIndex++) {
            const cellDate = new Date(firstDayOfMonth);
            cellDate.setDate(cellDate.getDate() + cellIndex - startWeekday);

            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'inline-calendar-day btn btn-light';
            button.textContent = String(cellDate.getDate());

            const isCurrentMonth = cellDate.getMonth() === firstDayOfMonth.getMonth();
            if (!isCurrentMonth) button.classList.add('is-muted');

            const isToday = cellDate.toDateString() === today.toDateString();
            if (isToday) button.classList.add('is-today');

            const isSelected =
                selectedDate && cellDate.toDateString() === selectedDate.toDateString();
            if (isSelected) button.classList.add('is-selected');

            if (cellDate < minDate || !isCurrentMonth) {
                button.classList.add('disabled');
                button.disabled = true;
            } else {
                button.addEventListener('click', () => {
                    const year = cellDate.getFullYear();
                    const month = String(cellDate.getMonth() + 1).padStart(2, '0');
                    const day = String(cellDate.getDate()).padStart(2, '0');
                    if (this.controls.dateInput) {
                        this.controls.dateInput.value = `${year}-${month}-${day}`;
                        this.controls.dateInput.dispatchEvent(new Event('change'));
                    }
                    this.renderInlineCalendar();
                });
            }

            calendar.grid.appendChild(button);
        }
    }

    enforceDateMin() {
        if (
            this.controls.dateInput &&
            this.controls.dateInput.value < this.controls.dateInput.min
        ) {
            this.controls.dateInput.value = this.controls.dateInput.min;
        }
    }

    syncHidden() {
        if (this.controls.dateInput?.value && this.controls.timeInput?.value) {
            this.controls.hiddenInput.value = `${this.controls.dateInput.value} ${this.controls.timeInput.value}`;
        } else if (this.controls.hiddenInput) {
            this.controls.hiddenInput.value = '';
        }

        // Dispatch change event so listeners (like draft savers) can react
        if (this.controls.hiddenInput) {
            this.controls.hiddenInput.dispatchEvent(new Event('change', { bubbles: true }));
            this.controls.hiddenInput.dispatchEvent(new Event('input', { bubbles: true }));
        }
    }

    syncAll() {
        this.updatePeriodButton();
        this.updateClockHands();
        this.syncHidden();
        this.renderInlineCalendar();
    }

    updatePeriodButton() {
        if (!this.controls.periodToggle || !this.controls.timeInput?.value) return;

        const timeValue = this.controls.timeInput.value;
        const cleanValue = timeValue.replace(/[^0-9:]/g, '');
        let hour = 0;

        if (cleanValue.includes(':')) {
            hour = parseInt(cleanValue.split(':')[0], 10) || 0;
        } else if (cleanValue.length > 2) {
            hour = parseInt(cleanValue.substring(0, 2), 10) || 0;
        } else {
            hour = parseInt(cleanValue, 10) || 0;
        }

        const isPM = hour >= 12;
        this.controls.periodToggle.dataset.period = isPM ? 'PM' : 'AM';
        this.controls.periodToggle.textContent = isPM ? 'PM' : 'AM';
    }

    updateClockHands() {
        if (!this.controls.hourHand || !this.controls.minuteHand || !this.controls.timeInput?.value)
            return;

        const timeValue = this.controls.timeInput.value;
        const cleanValue = timeValue.replace(/[^0-9:]/g, '');
        let hours = 0;
        let minutes = 0;

        if (cleanValue.includes(':')) {
            const [hourStr, minuteStr] = cleanValue.split(':');
            hours = parseInt(hourStr, 10) || 0;
            minutes = parseInt(minuteStr, 10) || 0;
        } else {
            // Basic fallback
            hours = parseInt(cleanValue, 10) || 0;
        }

        const hourRotation = (hours % 12) * 30 + minutes * 0.5;
        const minuteRotation = minutes * 6;

        this.controls.hourHand.style.transform = `translateX(-50%) rotate(${hourRotation}deg)`;
        this.controls.minuteHand.style.transform = `translateX(-50%) rotate(${minuteRotation}deg)`;
    }

    normalizeTimeValue(val) {
        if (!val) return '';
        // Ensure HH:MM format
        if (val.match(/^\d{2}:\d{2}$/)) return val;
        // Basic normalization if needed
        return val;
    }

    isValidTime(val) {
        return /^([0-1]?[0-9]|2[0-3]):[0-5][0-9]$/.test(val);
    }

    adjustTimeByKeyboard(minutesDelta) {
        if (!this.controls.timeInput?.value) return;
        const [hoursStr, minutesStr] = this.controls.timeInput.value.split(':');
        let hours = parseInt(hoursStr, 10);
        let mins = parseInt(minutesStr, 10);

        mins += minutesDelta;
        if (mins >= 60) {
            hours += Math.floor(mins / 60);
            mins = mins % 60;
        } else if (mins < 0) {
            hours -= Math.ceil(Math.abs(mins) / 60);
            mins = 60 - (Math.abs(mins) % 60);
            if (mins === 60) mins = 0;
        }
        hours = ((hours % 24) + 24) % 24;

        this.controls.timeInput.value = `${String(hours).padStart(2, '0')}:${String(mins).padStart(2, '0')}`;
        this.syncAll();
    }

    setDateTime(dateTimeString) {
        if (!dateTimeString) {
            if (this.controls.hiddenInput) this.controls.hiddenInput.value = '';
            return;
        }

        const normalized = dateTimeString.replace('T', ' ').trim();
        const parts = normalized.split(' ');

        if (parts.length >= 2) {
            if (this.controls.dateInput) this.controls.dateInput.value = parts[0];
            if (this.controls.timeInput) {
                this.controls.timeInput.value = this.normalizeTimeValue(parts[1].slice(0, 5));
            }
            this.syncAll();
        }
    }

    reset() {
        const { date, time } = this.getDefaultDateTime();

        if (this.controls.dateInput) this.controls.dateInput.value = date;
        if (this.controls.timeInput) this.controls.timeInput.value = time;

        this.syncAll();
    }
}
