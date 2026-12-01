/** Heure proposée quand on dépose ou crée un élément sur un jour entier (vue mois). */
const DEFAULT_TIME = '18:00:00';

/**
 * Les dates circulent en « heure murale » (Y-m-d\TH:i:s, sans fuseau) : FullCalendar travaille en UTC
 * forcé, ce qui conserve l'heure telle quelle entre le serveur (Europe/Paris) et l'affichage.
 */
function wallClock(date) {
    return date.toISOString().slice(0, 19);
}

function dayWithDefaultTime(date) {
    return `${wallClock(date).slice(0, 10)}T${DEFAULT_TIME}`;
}

/**
 * Calendrier éditorial : chargement des déclinaisons datées, glisser-déposer pour replanifier,
 * dépôt des éléments « à programmer », création rapide en cliquant un jour.
 */
export function editorialCalendar({ eventsUrl, storeUrl, csrfToken, now }) {
    let calendar = null;

    const request = async (url, method, body) => {
        const response = await fetch(url, {
            method,
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify(body),
        });
        const data = await response.json().catch(() => ({}));

        if (!response.ok) {
            const error = new Error(data.message ?? 'La requête a échoué.');
            error.errors = data.errors ?? {};
            throw error;
        }

        return data;
    };

    return {
        platforms: [],
        status: '',
        notice: '',
        modalOpen: false,
        saving: false,
        errors: {},
        form: {},

        async init() {
            const { Calendar, Draggable, dayGridPlugin, frLocale, interactionPlugin, listPlugin, timeGridPlugin } = await import('./fullcalendar');
            const isSmall = window.matchMedia('(max-width: 767px)').matches;

            calendar = new Calendar(this.$refs.calendar, {
                plugins: [dayGridPlugin, timeGridPlugin, listPlugin, interactionPlugin],
                locale: frLocale,
                timeZone: 'UTC',
                now,
                initialView: isSmall ? 'listMonth' : 'dayGridMonth',
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: isSmall ? 'listMonth,timeGridDay' : 'dayGridMonth,timeGridWeek,listMonth',
                },
                height: 'auto',
                nowIndicator: true,
                dayMaxEvents: 4,
                eventDurationEditable: false,
                droppable: true,
                slotMinTime: '06:00:00',
                defaultTimedEventDuration: '00:30',
                eventTimeFormat: { hour: '2-digit', minute: '2-digit', hour12: false },
                events: (info, success, failure) => this.fetchEvents(info, success, failure),
                eventContent: (arg) => this.renderEvent(arg),
                eventDidMount: ({ event, el }) => {
                    el.title = `${event.title} — ${event.extendedProps.platform} · ${event.extendedProps.statusLabel}`;
                },
                eventDrop: (info) => this.move(info.event, info.event.allDay ? dayWithDefaultTime(info.event.start) : wallClock(info.event.start), info.revert),
                eventReceive: (info) => this.receive(info),
                dateClick: (info) => this.openModal(info.allDay ? dayWithDefaultTime(info.date) : wallClock(info.date)),
            });

            calendar.render();

            if (this.$refs.unscheduled) {
                new Draggable(this.$refs.unscheduled, {
                    itemSelector: '[data-variant]',
                    eventData: (el) => ({
                        id: el.dataset.variant,
                        title: el.dataset.title,
                        create: true,
                        extendedProps: { rescheduleUrl: el.dataset.url },
                    }),
                });
            }

            this.$watch('platforms', () => calendar.refetchEvents());
            this.$watch('status', () => calendar.refetchEvents());
        },

        destroy() {
            calendar?.destroy();
        },

        async fetchEvents(info, success, failure) {
            const params = new URLSearchParams({ start: info.startStr.slice(0, 10), end: info.endStr.slice(0, 10) });
            this.platforms.forEach((slug) => params.append('platforms[]', slug));

            if (this.status) {
                params.append('statuses[]', this.status);
            }

            try {
                const response = await fetch(`${eventsUrl}?${params}`, { headers: { Accept: 'application/json' } });

                if (!response.ok) {
                    throw new Error();
                }

                success(await response.json());
            } catch (error) {
                this.flash('Impossible de charger le calendrier.');
                failure(error);
            }
        },

        renderEvent({ event, timeText, view }) {
            const wrapper = document.createElement('div');
            wrapper.className = 'flex min-w-0 items-center gap-1.5 overflow-hidden';

            if (view.type.startsWith('list')) {
                wrapper.innerHTML = '<span class="font-medium text-ink"></span><span class="text-ink-subtle"></span>';
                wrapper.children[0].textContent = event.title;
                wrapper.children[1].textContent = `· ${event.extendedProps.platform} · ${event.extendedProps.statusLabel}`;

                return { domNodes: [wrapper] };
            }

            wrapper.innerHTML = '<span class="numeric shrink-0 text-ink-subtle"></span><span class="fc-event-title-text truncate font-medium text-ink"></span>';
            wrapper.children[0].textContent = timeText;
            wrapper.children[1].textContent = event.title;

            return { domNodes: [wrapper] };
        },

        async move(event, scheduledAt, revert) {
            try {
                await request(event.extendedProps.rescheduleUrl, 'PATCH', { scheduled_at: scheduledAt });
                calendar.refetchEvents();
                this.flash('Date mise à jour.');
            } catch (error) {
                revert();
                this.flash(error.message);
            }
        },

        async receive({ event, draggedEl }) {
            const scheduledAt = event.allDay ? dayWithDefaultTime(event.start) : wallClock(event.start);
            const url = event.extendedProps.rescheduleUrl;
            event.remove();

            try {
                await request(url, 'PATCH', { scheduled_at: scheduledAt });
                draggedEl.remove();
                calendar.refetchEvents();
                this.flash('Ajouté au calendrier.');
            } catch (error) {
                this.flash(error.message);
            }
        },

        openModal(scheduledAt) {
            this.errors = {};
            this.form = {
                video_id: '',
                new_video_title: '',
                social_platform_id: this.$refs.defaultPlatform?.value ?? '',
                status: 'scheduled',
                scheduled_at: scheduledAt.slice(0, 16),
            };
            this.modalOpen = true;
        },

        async save() {
            this.saving = true;
            this.errors = {};

            try {
                await request(storeUrl, 'POST', {
                    ...this.form,
                    video_id: this.form.video_id === 'new' ? null : this.form.video_id || null,
                    new_video_title: this.form.video_id === 'new' ? this.form.new_video_title : null,
                });
                this.modalOpen = false;
                calendar.refetchEvents();
                this.flash('Ajouté au calendrier.');
            } catch (error) {
                this.errors = error.errors;

                if (Object.keys(this.errors).length === 0) {
                    this.flash(error.message);
                }
            } finally {
                this.saving = false;
            }
        },

        flash(message) {
            this.notice = message;
            clearTimeout(this.noticeTimer);
            this.noticeTimer = setTimeout(() => (this.notice = ''), 3500);
        },
    };
}
