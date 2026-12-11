<script setup lang="ts">
import { ref, computed, watch, nextTick, onMounted, onUnmounted } from 'vue';
import AdminLayout from '@/Components/AdminLayout.vue';
import { router } from '@inertiajs/vue3';

export type ScheduleCategory =
    | 'holiday'
    | 'school_break'
    | 'dr_tai_away'
    | 'applecross_day';

export interface ClinicScheduleEvent {
    id: string;
    title: string;
    category: ScheduleCategory;
    startDate: string; // YYYY-MM-DD
    endDate: string;   // YYYY-MM-DD
    notes?: string;
}

type PrintTarget = 'summary' | 'template';

const props = withDefaults(
    defineProps<{
        initialEvents?: ClinicScheduleEvent[];
        initialYear?: number;
    }>(),
    {
        initialEvents: () => [],
        initialYear: 2025,
    }
);

const selectedYear = ref<number>(props.initialYear);
const viewMode = ref<'year' | 'month'>('year');
const focusedMonth = ref<number>(0); // 0 - 11
const activeFilter = ref<ScheduleCategory | 'all'>('all');
const selectedDateStr = ref<string>('2025-01-31');
const showAddModal = ref<boolean>(false);
const showPrintSummaryModal = ref<boolean>(false);
const openedSummaryForPrint = ref<boolean>(false);

// Print dropdown & active print mode ('summary' = existing summary, 'template' = attached reference layout)
const showPrintMenu = ref<boolean>(false);
const printMenuContainer = ref<HTMLElement | null>(null);
const activePrintTarget = ref<PrintTarget>('summary');
const renderingTemplateForPrint = ref<boolean>(false);

// Default schedule seeded directly from the Bright Smiles Orthodontics master schedule
const defaultClinicEvents: ClinicScheduleEvent[] = [
    // --- Public Holidays (WA / Australia) ---
    { id: 'hol-1', title: "New Year's Day", category: 'holiday', startDate: '2025-01-01', endDate: '2025-01-01', notes: 'Clinic Closed — Public Holiday' },
    { id: 'hol-2', title: 'Australia Day', category: 'holiday', startDate: '2025-01-27', endDate: '2025-01-27', notes: 'Clinic Closed — Public Holiday' },
    { id: 'hol-3', title: 'Labour Day', category: 'holiday', startDate: '2025-03-03', endDate: '2025-03-03', notes: 'Clinic Closed — WA Public Holiday' },
    { id: 'hol-4', title: 'Good Friday', category: 'holiday', startDate: '2025-04-18', endDate: '2025-04-18', notes: 'Clinic Closed — Easter Public Holiday' },
    { id: 'hol-5', title: 'Easter Monday', category: 'holiday', startDate: '2025-04-21', endDate: '2025-04-21', notes: 'Clinic Closed — Easter Public Holiday' },
    { id: 'hol-6', title: 'Anzac Day', category: 'holiday', startDate: '2025-04-25', endDate: '2025-04-25', notes: 'Clinic Closed — National Public Holiday' },
    { id: 'hol-7', title: 'WA Day', category: 'holiday', startDate: '2025-06-02', endDate: '2025-06-02', notes: 'Clinic Closed — Western Australia Day' },
    { id: 'hol-8', title: "King's Birthday", category: 'holiday', startDate: '2025-09-29', endDate: '2025-09-29', notes: 'Clinic Closed — WA Public Holiday' },
    { id: 'hol-9', title: 'Christmas Day', category: 'holiday', startDate: '2025-12-25', endDate: '2025-12-25', notes: 'Clinic Closed — Christmas Public Holiday' },
    { id: 'hol-10', title: 'Boxing Day', category: 'holiday', startDate: '2025-12-26', endDate: '2025-12-26', notes: 'Clinic Closed — Boxing Day Public Holiday' },

    // --- School Breaks ---
    { id: 'sb-0', title: 'Summer School Break', category: 'school_break', startDate: '2025-01-01', endDate: '2025-02-04', notes: 'Extended morning & student orthodontic blocks available' },
    { id: 'sb-1', title: 'T1 School Break (12–27 April)', category: 'school_break', startDate: '2025-04-12', endDate: '2025-04-27', notes: 'Term 1 WA School Holidays' },
    { id: 'sb-2', title: 'T2 School Break (5–20 July)', category: 'school_break', startDate: '2025-07-05', endDate: '2025-07-20', notes: 'Term 2 WA School Holidays' },
    { id: 'sb-3', title: 'T3 Break (27 Sept – 12 Oct)', category: 'school_break', startDate: '2025-09-27', endDate: '2025-10-12', notes: 'Term 3 WA School Holidays' },
    { id: 'sb-4', title: 'Summer / T4 Break (20 Dec – 5 Feb 2026)', category: 'school_break', startDate: '2025-12-20', endDate: '2026-02-05', notes: 'End-of-year school holidays extending into Feb 2026' },

    // --- Dr. Tai Away Overseas ---
    { id: 'tai-1', title: 'Dr Tai Away Overseas', category: 'dr_tai_away', startDate: '2025-04-06', endDate: '2025-04-19', notes: 'Dr. Benjamin Tai overseas — arrange locum/emergency cover' },

    // --- Proposed Applecross Days (if not Applecross -> 'Bunbury Fri') ---
    { id: 'ac-1', title: "Proposed Applecross Day (or 'Bunbury Fri')", category: 'applecross_day', startDate: '2025-01-31', endDate: '2025-01-31', notes: "If not Applecross, scheduled as 'Bunbury Fri'" },
    { id: 'ac-2', title: "Proposed Applecross Day (or 'Bunbury Fri')", category: 'applecross_day', startDate: '2025-03-07', endDate: '2025-03-07', notes: "If not Applecross, scheduled as 'Bunbury Fri'" },
    { id: 'ac-3', title: "Proposed Applecross Day (or 'Bunbury Fri')", category: 'applecross_day', startDate: '2025-04-04', endDate: '2025-04-04', notes: "If not Applecross, scheduled as 'Bunbury Fri'" },
    { id: 'ac-4', title: "Proposed Applecross Day (or 'Bunbury Fri')", category: 'applecross_day', startDate: '2025-05-02', endDate: '2025-05-02', notes: "If not Applecross, scheduled as 'Bunbury Fri'" },
    { id: 'ac-5', title: "Proposed Applecross Day (or 'Bunbury Fri')", category: 'applecross_day', startDate: '2025-06-06', endDate: '2025-06-06', notes: "If not Applecross, scheduled as 'Bunbury Fri'" },
    { id: 'ac-6', title: "Proposed Applecross Day (or 'Bunbury Fri')", category: 'applecross_day', startDate: '2025-07-04', endDate: '2025-07-04', notes: "If not Applecross, scheduled as 'Bunbury Fri'" },
    { id: 'ac-7', title: "Proposed Applecross Day (or 'Bunbury Fri')", category: 'applecross_day', startDate: '2025-08-01', endDate: '2025-08-01', notes: "If not Applecross, scheduled as 'Bunbury Fri'" },
    { id: 'ac-8', title: "Proposed Applecross Day (or 'Bunbury Fri')", category: 'applecross_day', startDate: '2025-09-05', endDate: '2025-09-05', notes: "If not Applecross, scheduled as 'Bunbury Fri'" },
    { id: 'ac-9', title: "Proposed Applecross Day (or 'Bunbury Fri')", category: 'applecross_day', startDate: '2025-10-17', endDate: '2025-10-17', notes: "If not Applecross, scheduled as 'Bunbury Fri'" },
    { id: 'ac-10', title: "Proposed Applecross Day (or 'Bunbury Fri')", category: 'applecross_day', startDate: '2025-11-07', endDate: '2025-11-07', notes: "If not Applecross, scheduled as 'Bunbury Fri'" },
    { id: 'ac-11', title: "Proposed Applecross Day (or 'Bunbury Fri')", category: 'applecross_day', startDate: '2025-12-05', endDate: '2025-12-05', notes: "If not Applecross, scheduled as 'Bunbury Fri'" },
];

const events = ref<ClinicScheduleEvent[]>(
    props.initialEvents.length > 0 ? [...props.initialEvents] : [...defaultClinicEvents]
);

watch(
    () => props.initialEvents,
    (nextEvents) => {
        events.value = nextEvents.length > 0 ? [...nextEvents] : [...defaultClinicEvents];
    },
    { deep: true }
);

const categoryMeta: Record<
    ScheduleCategory,
    {
        label: string;
        shortLabel: string;
        badgeBg: string;
        badgeText: string;
        cellBg: string;
        cellText: string;
        dotColor: string;
        icon: string;
    }
> = {
    holiday: {
        label: 'Public Holiday',
        shortLabel: 'Holiday',
        badgeBg: 'bg-amber-100 border-amber-300',
        badgeText: 'text-amber-900',
        cellBg: 'bg-amber-200/90',
        cellText: 'text-amber-950 font-bold',
        dotColor: 'bg-amber-500',
        icon: 'fa-solid fa-sun',
    },
    school_break: {
        label: 'School Break',
        shortLabel: 'School Break',
        badgeBg: 'bg-orange-100 border-orange-300',
        badgeText: 'text-orange-900',
        cellBg: 'bg-orange-200/80',
        cellText: 'text-orange-950 font-semibold',
        dotColor: 'bg-orange-500',
        icon: 'fa-solid fa-backpack',
    },
    dr_tai_away: {
        label: 'Dr Tai Away Overseas',
        shortLabel: 'Dr Tai Away',
        badgeBg: 'bg-rose-100 border-rose-300',
        badgeText: 'text-rose-900',
        cellBg: 'bg-rose-300/85',
        cellText: 'text-rose-950 font-bold',
        dotColor: 'bg-rose-600',
        icon: 'fa-solid fa-plane-departure',
    },
    applecross_day: {
        label: "Proposed Applecross Day (or 'Bunbury Fri')",
        shortLabel: 'Applecross / Bunbury',
        badgeBg: 'bg-[#0E84D8]/15 border-[#0E84D8]',
        badgeText: 'text-[#0E84D8]',
        cellBg: 'bg-[#58C8F4]/35',
        cellText: 'text-[#0E84D8] font-extrabold',
        dotColor: 'bg-[#0E84D8]',
        icon: 'fa-solid fa-location-dot',
    },
};

const categoryOrder: ScheduleCategory[] = [
    'holiday',
    'school_break',
    'dr_tai_away',
    'applecross_day',
];

const monthNames = [
    'January', 'February', 'March', 'April', 'May', 'June',
    'July', 'August', 'September', 'October', 'November', 'December'
];

const monthShortNames = [
    'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun',
    'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'
];

const weekDaysShort = ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'];

const formatDateStr = (year: number, month: number, day: number): string => {
    const m = String(month + 1).padStart(2, '0');
    const d = String(day).padStart(2, '0');
    return `${year}-${m}-${d}`;
};

const getEventsForDate = (dateStr: string): ClinicScheduleEvent[] => {
    return events.value.filter(ev => {
        const matchesDate = dateStr >= ev.startDate && dateStr <= ev.endDate;
        const matchesFilter = activeFilter.value === 'all' || ev.category === activeFilter.value;
        return matchesDate && matchesFilter;
    });
};

const getPrimaryCellStyle = (dateStr: string) => {
    const dayEvents = getEventsForDate(dateStr);
    if (dayEvents.length === 0) {
        return {
            bgClass: 'bg-white hover:bg-[#F3F5F7]',
            textClass: 'text-slate-700',
            ringClass: '',
            hasOverlap: false,
        };
    }

    const hasApplecross = dayEvents.some(e => e.category === 'applecross_day');
    const hasDrTaiAway = dayEvents.some(e => e.category === 'dr_tai_away');
    const hasHoliday = dayEvents.some(e => e.category === 'holiday');
    const hasSchoolBreak = dayEvents.some(e => e.category === 'school_break');

    let bgClass = 'bg-white';
    let textClass = 'text-slate-800';

    if (hasDrTaiAway) {
        bgClass = categoryMeta.dr_tai_away.cellBg;
        textClass = categoryMeta.dr_tai_away.cellText;
    } else if (hasHoliday) {
        bgClass = categoryMeta.holiday.cellBg;
        textClass = categoryMeta.holiday.cellText;
    } else if (hasSchoolBreak) {
        bgClass = categoryMeta.school_break.cellBg;
        textClass = categoryMeta.school_break.cellText;
    } else if (hasApplecross) {
        bgClass = categoryMeta.applecross_day.cellBg;
        textClass = categoryMeta.applecross_day.cellText;
    }

    const ringClass = hasApplecross ? 'ring-2 ring-[#0E84D8] ring-inset' : '';

    return {
        bgClass,
        textClass,
        ringClass,
        hasOverlap: dayEvents.length > 1,
    };
};

const getMonthDaysGrid = (year: number, month: number) => {
    const firstDayIndex = new Date(year, month, 1).getDay();
    const totalDays = new Date(year, month + 1, 0).getDate();
    const prevTotalDays = new Date(year, month, 0).getDate();
    const cells: Array<{
        day: number;
        isCurrentMonth: boolean;
        dateStr: string;
        isWeekend: boolean;
    }> = [];

    for (let i = firstDayIndex - 1; i >= 0; i--) {
        const d = prevTotalDays - i;
        const prevMonth = month === 0 ? 11 : month - 1;
        const prevYear = month === 0 ? year - 1 : year;
        const dateStr = formatDateStr(prevYear, prevMonth, d);
        const dayOfWeek = new Date(prevYear, prevMonth, d).getDay();
        cells.push({
            day: d,
            isCurrentMonth: false,
            dateStr,
            isWeekend: dayOfWeek === 0 || dayOfWeek === 6,
        });
    }

    for (let d = 1; d <= totalDays; d++) {
        const dateStr = formatDateStr(year, month, d);
        const dayOfWeek = new Date(year, month, d).getDay();
        cells.push({
            day: d,
            isCurrentMonth: true,
            dateStr,
            isWeekend: dayOfWeek === 0 || dayOfWeek === 6,
        });
    }

    const totalCells = cells.length <= 35 ? 35 : 42;
    for (let d = 1; d <= totalCells - cells.length; d++) {
        const nextMonth = month === 11 ? 0 : month + 1;
        const nextYear = month === 11 ? year + 1 : year;
        const dateStr = formatDateStr(nextYear, nextMonth, d);
        const dayOfWeek = new Date(nextYear, nextMonth, d).getDay();
        cells.push({
            day: d,
            isCurrentMonth: false,
            dateStr,
            isWeekend: dayOfWeek === 0 || dayOfWeek === 6,
        });
    }

    return cells;
};

const selectedDateEvents = computed(() => {
    return events.value.filter(
        ev => selectedDateStr.value >= ev.startDate && selectedDateStr.value <= ev.endDate
    );
});

const formattedSelectedDate = computed(() => {
    const [y, m, d] = selectedDateStr.value.split('-').map(Number);
    const dateObj = new Date(y, m - 1, d);
    return dateObj.toLocaleDateString('en-AU', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
});

const isSelectedWeekend = computed(() => {
    const [y, m, d] = selectedDateStr.value.split('-').map(Number);
    const day = new Date(y, m - 1, d).getDay();
    return day === 0 || day === 6;
});

const eventsForSelectedYear = computed(() => {
    const yearStart = `${selectedYear.value}-01-01`;
    const yearEnd = `${selectedYear.value}-12-31`;

    return events.value
        .filter(ev => ev.startDate <= yearEnd && ev.endDate >= yearStart)
        .filter(ev => activeFilter.value === 'all' || ev.category === activeFilter.value)
        .slice()
        .sort((a, b) => a.startDate.localeCompare(b.startDate) || a.endDate.localeCompare(b.endDate));
});

const yearSummaryStats = computed(() => {
    const yearStart = `${selectedYear.value}-01-01`;
    const yearEnd = `${selectedYear.value}-12-31`;
    const yearEvents = events.value.filter(e => e.startDate <= yearEnd && e.endDate >= yearStart);

    return {
        holidays: yearEvents.filter(e => e.category === 'holiday').length,
        applecrossDays: yearEvents.filter(e => e.category === 'applecross_day').length,
        schoolBreaks: yearEvents.filter(e => e.category === 'school_break').length,
        drTaiAway: yearEvents.filter(e => e.category === 'dr_tai_away').length,
    };
});

const yearSummaryByCategory = computed(() => {
    return categoryOrder
        .map(cat => ({
            category: cat,
            meta: categoryMeta[cat],
            items: eventsForSelectedYear.value.filter(ev => ev.category === cat),
        }))
        .filter(group => group.items.length > 0);
});

const monthlySummaryBreakdown = computed(() => {
    return monthNames.map((mName, monthIndex) => {
        const monthNum = String(monthIndex + 1).padStart(2, '0');
        const lastDay = new Date(selectedYear.value, monthIndex + 1, 0).getDate();
        const monthStart = `${selectedYear.value}-${monthNum}-01`;
        const monthEnd = `${selectedYear.value}-${monthNum}-${String(lastDay).padStart(2, '0')}`;

        const monthEvents = eventsForSelectedYear.value.filter(
            ev => ev.startDate <= monthEnd && ev.endDate >= monthStart
        );

        return {
            monthIndex,
            monthName: mName,
            events: monthEvents,
        };
    });
});

// Data helpers for the second print format (attached reference template)
const formatOrdinalDay = (day: number): string => {
    const mod100 = day % 100;
    if (mod100 >= 11 && mod100 <= 13) return `${day}th`;
    switch (day % 10) {
        case 1:
            return `${day}st`;
        case 2:
            return `${day}nd`;
        case 3:
            return `${day}rd`;
        default:
            return `${day}th`;
    }
};

const templateHolidayRows = computed(() => {
    return eventsForSelectedYear.value
        .filter(ev => ev.category === 'holiday')
        .map(ev => {
            const [, m, d] = ev.startDate.split('-').map(Number);
            return {
                id: ev.id,
                dayOrdinal: formatOrdinalDay(d),
                monthShort: monthShortNames[m - 1] ?? '',
                title: ev.title,
            };
        });
});

const formatBreakRangeForTemplate = (startDate: string, endDate: string): string => {
    const [sy, sm, sd] = startDate.split('-').map(Number);
    const [ey, em, ed] = endDate.split('-').map(Number);
    const sMonth = monthShortNames[sm - 1] ?? '';
    const eMonth = monthShortNames[em - 1] ?? '';

    if (sm === em && sy === ey) {
        return `${sd}-${formatOrdinalDay(ed)} ${sMonth}`;
    }
    if (sy === ey) {
        return `${formatOrdinalDay(sd)} ${sMonth} - ${formatOrdinalDay(ed)} ${eMonth}`;
    }
    return `${formatOrdinalDay(sd)} ${sMonth}-${formatOrdinalDay(ed)} ${eMonth} ${ey}`;
};

const templateSchoolBreakRows = computed(() => {
    return eventsForSelectedYear.value
        .filter(ev => ev.category === 'school_break')
        .map((ev, index) => {
            const baseName = ev.title.includes('T1')
                ? 'T1 School break'
                : ev.title.includes('T2')
                    ? 'T2 School break'
                    : ev.title.includes('T3')
                        ? 'T3 Break'
                        : `Break ${index + 1}`;
            return {
                id: ev.id,
                label: `${baseName} ${formatBreakRangeForTemplate(ev.startDate, ev.endDate)}`,
            };
        });
});

const hasTemplateDrTai = computed(() =>
    eventsForSelectedYear.value.some(ev => ev.category === 'dr_tai_away')
);

const hasTemplateApplecross = computed(() =>
    eventsForSelectedYear.value.some(ev => ev.category === 'applecross_day')
);

const formatDateRangeLabel = (startDate: string, endDate: string): string => {
    const parseLocal = (iso: string) => {
        const [y, m, d] = iso.split('-').map(Number);
        return new Date(y, m - 1, d);
    };

    const start = parseLocal(startDate);
    const end = parseLocal(endDate);

    if (startDate === endDate) {
        return start.toLocaleDateString('en-AU', {
            weekday: 'short',
            day: 'numeric',
            month: 'short',
            year: 'numeric',
        });
    }

    const startStr = start.toLocaleDateString('en-AU', {
        day: 'numeric',
        month: 'short',
    });
    const endStr = end.toLocaleDateString('en-AU', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });

    return `${startStr} – ${endStr}`;
};

// --- Add New Clinic Schedule Entry ---
const newEventForm = ref<{
    title: string;
    category: ScheduleCategory;
    startDate: string;
    endDate: string;
    notes: string;
}>({
    title: '',
    category: 'applecross_day',
    startDate: selectedDateStr.value,
    endDate: selectedDateStr.value,
    notes: '',
});

const openAddModal = () => {
    newEventForm.value = {
        title: '',
        category: 'applecross_day',
        startDate: selectedDateStr.value,
        endDate: selectedDateStr.value,
        notes: '',
    };
    showAddModal.value = true;
};

const addClinicEvent = () => {
    if (!newEventForm.value.title.trim()) return;

    router.post('/admin/calendar', {
        title: newEventForm.value.title.trim(),
        category: newEventForm.value.category,
        startDate: newEventForm.value.startDate,
        endDate: newEventForm.value.endDate || newEventForm.value.startDate,
        notes: newEventForm.value.notes.trim() || null,
    }, {
        preserveScroll: true,
        onSuccess: () => {
            selectedDateStr.value = newEventForm.value.startDate;
            showAddModal.value = false;
        },
    });
};

const removeEvent = (id: string) => {
    router.delete(`/admin/calendar/${id}`, {
        preserveScroll: true,
    });
};

const openYearSummaryModal = () => {
    activePrintTarget.value = 'summary';
    openedSummaryForPrint.value = false;
    showPrintSummaryModal.value = true;
};

const closeSummaryModal = () => {
    openedSummaryForPrint.value = false;
    showPrintSummaryModal.value = false;
};

const triggerPrintSummary = async () => {
    showPrintMenu.value = false;
    activePrintTarget.value = 'summary';
    renderingTemplateForPrint.value = false;
    if (!showPrintSummaryModal.value) {
        openedSummaryForPrint.value = true;
        showPrintSummaryModal.value = true;
    }
    await nextTick();
    window.print();
};

const triggerPrintTemplate = async () => {
    showPrintMenu.value = false;
    activePrintTarget.value = 'template';
    renderingTemplateForPrint.value = true;
    await nextTick();
    window.print();
};

const handleAfterPrint = () => {
    if (openedSummaryForPrint.value) {
        openedSummaryForPrint.value = false;
        showPrintSummaryModal.value = false;
    }
    renderingTemplateForPrint.value = false;
};

const handleClickOutsidePrintMenu = (event: MouseEvent) => {
    if (
        showPrintMenu.value &&
        printMenuContainer.value &&
        !printMenuContainer.value.contains(event.target as Node)
    ) {
        showPrintMenu.value = false;
    }
};

onMounted(() => {
    window.addEventListener('afterprint', handleAfterPrint);
    document.addEventListener('click', handleClickOutsidePrintMenu);
});

onUnmounted(() => {
    window.removeEventListener('afterprint', handleAfterPrint);
    document.removeEventListener('click', handleClickOutsidePrintMenu);
});
</script>

<template>
    <AdminLayout>
        <div class="mx-auto max-w-[1600px] space-y-6 font-['Montserrat',sans-serif]">
            <!-- Interactive Screen Workspace (Hidden when printing) -->
            <div class="no-print space-y-6">
                <!-- Top Brand Header Card -->
                <div class="relative overflow-hidden rounded-3xl border border-[#58C8F4]/30 bg-white p-6 shadow-sm">
                    <div class="pointer-events-none absolute -right-16 -top-16 h-56 w-56 rounded-full bg-gradient-to-br from-[#0E84D8]/10 to-[#58C8F4]/20 blur-2xl"></div>

                    <div class="relative flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
                        <div class="space-y-1">
                            <div class="inline-flex items-center gap-2 rounded-full bg-[#0E84D8]/10 px-3 py-1 text-xs font-bold text-[#0E84D8]">
                                <i class="fa-solid fa-calendar-check"></i>
                                <span>Bright Smiles Orthodontics • Annual Clinic Roster</span>
                            </div>
                            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">
                                Clinic Schedule & Doctor Availability ({{ selectedYear }})
                            </h1>
                            <p class="text-xs font-medium text-slate-500 sm:text-sm">
                                22 Stirling St, Bunbury WA 6230 • Clinic Hours: Mon–Fri 08:30–17:00 (Sat–Sun Closed)
                            </p>
                        </div>

                        <!-- Controls Bar -->
                        <div class="flex flex-wrap items-center gap-2.5">
                            <!-- Year Selector -->
                            <div class="flex items-center rounded-xl border border-slate-200 bg-[#F3F5F7] p-1">
                                <button
                                    @click="selectedYear--"
                                    class="rounded-lg px-2.5 py-1.5 text-xs font-bold text-slate-600 transition hover:bg-white hover:text-[#0E84D8]"
                                >
                                    <i class="fa-solid fa-chevron-left"></i>
                                </button>
                                <span class="px-3 text-sm font-extrabold text-[#0E84D8]">{{ selectedYear }}</span>
                                <button
                                    @click="selectedYear++"
                                    class="rounded-lg px-2.5 py-1.5 text-xs font-bold text-slate-600 transition hover:bg-white hover:text-[#0E84D8]"
                                >
                                    <i class="fa-solid fa-chevron-right"></i>
                                </button>
                            </div>

                            <!-- View Switcher -->
                            <div class="flex items-center rounded-xl border border-slate-200 bg-[#F3F5F7] p-1">
                                <button
                                    @click="viewMode = 'year'"
                                    :class="[
                                        'rounded-lg px-3 py-1.5 text-xs font-bold transition',
                                        viewMode === 'year'
                                            ? 'bg-gradient-to-r from-[#0E84D8] to-[#1FA8F0] text-white shadow-xs'
                                            : 'text-slate-600 hover:text-[#0E84D8]'
                                    ]"
                                >
                                    Full Year (12M)
                                </button>
                                <button
                                    @click="viewMode = 'month'"
                                    :class="[
                                        'rounded-lg px-3 py-1.5 text-xs font-bold transition',
                                        viewMode === 'month'
                                            ? 'bg-gradient-to-r from-[#0E84D8] to-[#1FA8F0] text-white shadow-xs'
                                            : 'text-slate-600 hover:text-[#0E84D8]'
                                    ]"
                                >
                                    Month Detail
                                </button>
                            </div>

                            <!-- Unchanged {year} Summary Button -->
                            <button
                                @click="openYearSummaryModal"
                                class="inline-flex items-center gap-2 rounded-xl border border-[#0E84D8]/30 bg-[#0E84D8]/5 px-3.5 py-2 text-xs font-bold text-[#0E84D8] transition hover:bg-[#0E84D8]/15"
                            >
                                <i class="fa-solid fa-file-lines"></i>
                                <span>{{ selectedYear }} Summary</span>
                            </button>

                            <!-- Edited Print {year} Button with 2 Distinct Print Options -->
                            <div ref="printMenuContainer" class="relative">
                                <button
                                    type="button"
                                    @click="showPrintMenu = !showPrintMenu"
                                    class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-bold text-slate-700 transition hover:border-[#1FA8F0] hover:text-[#0E84D8]"
                                >
                                    <i class="fa-solid fa-print"></i>
                                    <span>Print {{ selectedYear }}</span>
                                    <i class="fa-solid fa-chevron-down text-[10px] opacity-70"></i>
                                </button>

                                <div
                                    v-if="showPrintMenu"
                                    class="absolute right-0 z-30 mt-1.5 w-60 overflow-hidden rounded-2xl border border-slate-200 bg-white p-1.5 shadow-xl"
                                >
                                    <button
                                        type="button"
                                        @click="triggerPrintSummary"
                                        class="flex w-full items-start gap-2.5 rounded-xl px-3 py-2 text-left transition hover:bg-[#F3F5F7]"
                                    >
                                        <i class="fa-solid fa-list-check mt-0.5 text-xs text-[#0E84D8]"></i>
                                        <div>
                                            <div class="text-xs font-bold text-slate-800">Print {{ selectedYear }} Summary</div>
                                            <div class="text-[10px] text-slate-500">Full category & monthly breakdown</div>
                                        </div>
                                    </button>

                                    <button
                                        type="button"
                                        @click="triggerPrintTemplate"
                                        class="mt-0.5 flex w-full items-start gap-2.5 rounded-xl px-3 py-2 text-left transition hover:bg-[#F3F5F7]"
                                    >
                                        <i class="fa-solid fa-calendar-days mt-0.5 text-xs text-emerald-600"></i>
                                        <div>
                                            <div class="text-xs font-bold text-slate-800">Print {{ selectedYear }} Grid Sheet</div>
                                            <div class="text-[10px] text-slate-500">12-month visual grid & color key</div>
                                        </div>
                                    </button>
                                </div>
                            </div>

                            <button
                                @click="openAddModal"
                                class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-[#0E84D8] to-[#1FA8F0] px-4 py-2 text-xs font-bold text-white shadow-md shadow-[#0E84D8]/25 transition hover:opacity-95"
                            >
                                <i class="fa-solid fa-plus"></i>
                                <span>Add Schedule Block</span>
                            </button>
                        </div>
                    </div>

                    <!-- Summary KPI Strip -->
                    <div class="mt-5 grid grid-cols-1 gap-3 border-t border-slate-100 pt-5 sm:grid-cols-3">
                        <div class="rounded-2xl border border-[#58C8F4]/30 bg-[#F3F5F7]/70 p-3.5">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Applecross / Bunbury Fri</p>
                            <p class="mt-1 text-xl font-extrabold text-[#0E84D8]">{{ yearSummaryStats.applecrossDays }} <span class="text-xs font-medium text-slate-500">Fridays</span></p>
                        </div>
                        <div class="rounded-2xl border border-[#58C8F4]/30 bg-[#F3F5F7]/70 p-3.5">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">WA Public Holidays</p>
                            <p class="mt-1 text-xl font-extrabold text-amber-700">{{ yearSummaryStats.holidays }} <span class="text-xs font-medium text-slate-500">days</span></p>
                        </div>
                        <div class="rounded-2xl border border-[#58C8F4]/30 bg-[#F3F5F7]/70 p-3.5">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">School Holiday Periods</p>
                            <p class="mt-1 text-xl font-extrabold text-orange-700">{{ yearSummaryStats.schoolBreaks }} <span class="text-xs font-medium text-slate-500">terms</span></p>
                        </div>
                    </div>
                </div>

                <!-- Interactive Legend & Category Filter Pills -->
                <div class="flex flex-wrap items-center gap-2 rounded-2xl border border-slate-200/80 bg-white p-3.5 shadow-2xs">
                    <span class="mr-1 text-xs font-bold uppercase tracking-wider text-slate-400">Filter Legend:</span>

                    <button
                        @click="activeFilter = 'all'"
                        :class="[
                            'rounded-xl border px-3 py-1.5 text-xs font-bold transition',
                            activeFilter === 'all'
                                ? 'border-[#0E84D8] bg-[#0E84D8] text-white shadow-xs'
                                : 'border-slate-200 bg-[#F3F5F7] text-slate-600 hover:border-[#1FA8F0]'
                        ]"
                    >
                        All Schedules
                    </button>

                    <button
                        v-for="(meta, key) in categoryMeta"
                        :key="key"
                        @click="activeFilter = activeFilter === key ? 'all' : (key as ScheduleCategory)"
                        :class="[
                            'inline-flex items-center gap-2 rounded-xl border px-3 py-1.5 text-xs font-bold transition',
                            meta.badgeBg,
                            meta.badgeText,
                            activeFilter === key ? 'ring-2 ring-[#0E84D8] ring-offset-1' : 'opacity-90 hover:opacity-100'
                        ]"
                    >
                        <span :class="['h-2.5 w-2.5 rounded-full', meta.dotColor]"></span>
                        <span>{{ meta.label }}</span>
                    </button>
                </div>

                <!-- Main Workspace: Calendar Grid (Left) + Day & Reference Inspector (Right) -->
                <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
                    <!-- Left 8/9 Columns: Calendar Display -->
                    <div class="xl:col-span-8 2xl:col-span-9">
                        <!-- FULL YEAR 12-MONTH MATRIX VIEW -->
                        <div v-if="viewMode === 'year'" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            <div
                                v-for="(mName, mIndex) in monthNames"
                                :key="mName"
                                class="overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-2xs transition hover:border-[#58C8F4]"
                            >
                                <div class="flex items-center justify-between bg-gradient-to-r from-[#0E84D8] to-[#1FA8F0] px-3.5 py-2 text-white">
                                    <span class="text-sm font-extrabold tracking-wide">{{ mName }}</span>
                                    <button
                                        @click="focusedMonth = mIndex; viewMode = 'month'"
                                        class="rounded-md bg-white/15 px-2 py-0.5 text-[10px] font-bold hover:bg-white/25"
                                        title="Zoom into month"
                                    >
                                        Expand
                                    </button>
                                </div>

                                <div class="grid grid-cols-7 border-b border-slate-100 bg-[#F3F5F7] py-1 text-center text-[10px] font-bold text-slate-500">
                                    <div v-for="wd in weekDaysShort" :key="wd">{{ wd }}</div>
                                </div>

                                <div class="grid grid-cols-7 gap-px bg-slate-100 p-px">
                                    <button
                                        v-for="(cell, idx) in getMonthDaysGrid(selectedYear, mIndex)"
                                        :key="idx"
                                        type="button"
                                        @click="selectedDateStr = cell.dateStr"
                                        :class="[
                                            'relative flex h-8 items-center justify-center text-xs transition focus:outline-none',
                                            !cell.isCurrentMonth
                                                ? 'bg-slate-50/70 text-slate-300'
                                                : [
                                                      getPrimaryCellStyle(cell.dateStr).bgClass,
                                                      getPrimaryCellStyle(cell.dateStr).textClass,
                                                      getPrimaryCellStyle(cell.dateStr).ringClass,
                                                  ],
                                            selectedDateStr === cell.dateStr
                                                ? 'z-10 ring-2 ring-slate-900 font-extrabold'
                                                : ''
                                        ]"
                                    >
                                        <span>{{ cell.day }}</span>
                                        <span
                                            v-if="cell.isCurrentMonth && getPrimaryCellStyle(cell.dateStr).hasOverlap"
                                            class="absolute right-1 top-1 h-1.5 w-1.5 rounded-full bg-slate-900/70"
                                        ></span>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- FOCUSED SINGLE MONTH VIEW -->
                        <div v-else class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                            <div class="flex items-center justify-between bg-gradient-to-r from-[#0E84D8] to-[#1FA8F0] px-6 py-4 text-white">
                                <div class="flex items-center gap-3">
                                    <button
                                        @click="focusedMonth = focusedMonth === 0 ? 11 : focusedMonth - 1"
                                        class="rounded-xl bg-white/15 px-3 py-1.5 text-xs font-bold hover:bg-white/25"
                                    >
                                        ‹ Prev
                                    </button>
                                    <h2 class="text-lg font-extrabold">{{ monthNames[focusedMonth] }} {{ selectedYear }}</h2>
                                    <button
                                        @click="focusedMonth = focusedMonth === 11 ? 0 : focusedMonth + 1"
                                        class="rounded-xl bg-white/15 px-3 py-1.5 text-xs font-bold hover:bg-white/25"
                                    >
                                        Next ›
                                    </button>
                                </div>
                                <button
                                    @click="viewMode = 'year'"
                                    class="rounded-xl bg-white px-3.5 py-1.5 text-xs font-bold text-[#0E84D8] shadow-xs"
                                >
                                    Back to Full Year
                                </button>
                            </div>

                            <div class="grid grid-cols-7 border-b border-slate-200 bg-[#F3F5F7] py-2.5 text-center text-xs font-bold text-slate-600">
                                <div v-for="wd in ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday']" :key="wd">
                                    {{ wd }}
                                </div>
                            </div>

                            <div class="grid grid-cols-7 gap-px bg-slate-200">
                                <div
                                    v-for="(cell, idx) in getMonthDaysGrid(selectedYear, focusedMonth)"
                                    :key="idx"
                                    @click="selectedDateStr = cell.dateStr"
                                    :class="[
                                        'min-h-[105px] cursor-pointer p-2 transition',
                                        !cell.isCurrentMonth ? 'bg-slate-50 text-slate-300' : 'bg-white hover:bg-[#F3F5F7]/70',
                                        selectedDateStr === cell.dateStr ? 'ring-2 ring-inset ring-[#0E84D8] bg-[#0E84D8]/5' : ''
                                    ]"
                                >
                                    <div class="flex items-center justify-between">
                                        <span
                                            :class="[
                                                'flex h-6 w-6 items-center justify-center rounded-full text-xs font-bold',
                                                selectedDateStr === cell.dateStr ? 'bg-[#0E84D8] text-white' : ''
                                            ]"
                                        >
                                            {{ cell.day }}
                                        </span>
                                        <span v-if="cell.isWeekend && cell.isCurrentMonth" class="text-[10px] font-semibold text-slate-400">
                                            Closed
                                        </span>
                                    </div>

                                    <div v-if="cell.isCurrentMonth" class="mt-1.5 space-y-1">
                                        <div
                                            v-for="ev in getEventsForDate(cell.dateStr)"
                                            :key="ev.id"
                                            :class="[
                                                'truncate rounded-md border px-1.5 py-0.5 text-[10px] font-bold',
                                                categoryMeta[ev.category].badgeBg,
                                                categoryMeta[ev.category].badgeText
                                            ]"
                                        >
                                            {{ categoryMeta[ev.category].shortLabel }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column: Selected Date Inspector & Clinic Reference Sidebar -->
                    <div class="space-y-5 xl:col-span-4 2xl:col-span-3">
                        <div class="rounded-3xl border border-[#58C8F4]/40 bg-white p-5 shadow-sm">
                            <div class="flex items-start justify-between gap-2 border-b border-slate-100 pb-3.5">
                                <div>
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-[#0E84D8]">Selected Date</span>
                                    <h3 class="mt-0.5 text-base font-extrabold text-slate-900">{{ formattedSelectedDate }}</h3>
                                    <p class="mt-0.5 text-xs font-medium text-slate-500">
                                        {{ isSelectedWeekend ? 'Clinic Closed (Weekend)' : 'Standard Clinic Hours: 08:30 – 17:00' }}
                                    </p>
                                </div>
                                <button
                                    @click="openAddModal"
                                    class="rounded-xl bg-[#0E84D8]/10 px-2.5 py-1.5 text-xs font-bold text-[#0E84D8] transition hover:bg-[#0E84D8] hover:text-white"
                                >
                                    + Event
                                </button>
                            </div>

                            <div class="mt-4 space-y-3">
                                <div
                                    v-for="ev in selectedDateEvents"
                                    :key="ev.id"
                                    :class="[
                                        'rounded-2xl border p-3.5 transition',
                                        categoryMeta[ev.category].badgeBg
                                    ]"
                                >
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="flex items-center gap-2">
                                            <i :class="[categoryMeta[ev.category].icon, categoryMeta[ev.category].badgeText]"></i>
                                            <span :class="['text-xs font-extrabold', categoryMeta[ev.category].badgeText]">
                                                {{ ev.title }}
                                            </span>
                                        </div>
                                        <button
                                            @click="removeEvent(ev.id)"
                                            class="text-xs text-slate-500 hover:text-rose-600"
                                            title="Remove schedule entry"
                                        >
                                            ✕
                                        </button>
                                    </div>
                                    <p class="mt-1 text-[11px] font-semibold text-slate-700">
                                        {{ ev.startDate === ev.endDate ? ev.startDate : `${ev.startDate} → ${ev.endDate}` }}
                                    </p>
                                    <p v-if="ev.notes" class="mt-1 text-[11px] text-slate-600">
                                        {{ ev.notes }}
                                    </p>
                                </div>

                                <div
                                    v-if="selectedDateEvents.length === 0"
                                    class="rounded-2xl border border-dashed border-slate-200 bg-[#F3F5F7]/60 p-5 text-center"
                                >
                                    <p class="text-xs font-semibold text-slate-600">Regular Bunbury Clinic Day</p>
                                    <p class="mt-1 text-[11px] text-slate-400">
                                        No special holiday, break, or doctor override recorded for this date.
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm">
                            <h3 class="text-sm font-extrabold text-slate-900">Key Dates & Term Breaks</h3>
                            <p class="mt-0.5 text-[11px] text-slate-500">Click any item to jump directly to that date.</p>

                            <div class="mt-3.5 max-h-[380px] space-y-2 overflow-y-auto pr-1">
                                <button
                                    v-for="item in events.filter(e => ['holiday', 'school_break', 'dr_tai_away'].includes(e.category))"
                                    :key="item.id"
                                    type="button"
                                    @click="selectedDateStr = item.startDate; focusedMonth = Number(item.startDate.split('-')[1]) - 1"
                                    :class="[
                                        'flex w-full items-center justify-between rounded-xl border px-3 py-2 text-left text-xs transition hover:brightness-95',
                                        categoryMeta[item.category].badgeBg,
                                        categoryMeta[item.category].badgeText
                                    ]"
                                >
                                    <span class="font-bold">{{ item.title }}</span>
                                    <span class="shrink-0 text-[10px] font-semibold opacity-80">{{ item.startDate }}</span>
                                </button>
                            </div>

                            <div class="mt-4 rounded-2xl border-2 border-[#0E84D8] bg-[#58C8F4]/15 p-3.5">
                                <div class="flex items-center gap-2 text-xs font-extrabold text-[#0E84D8]">
                                    <i class="fa-solid fa-circle-info"></i>
                                    <span>Applecross / Bunbury Friday Rule</span>
                                </div>
                                <p class="mt-1 text-[11px] font-medium leading-relaxed text-slate-700">
                                    Highlighted Fridays indicate <strong>Proposed Applecross Days</strong>. If not operating at Applecross, the clinic defaults to <strong>‘Bunbury Fri’</strong>.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Print Option 1: Unchanged Whole-Year Summary Schedule -->
            <div
                v-if="showPrintSummaryModal"
                @click="closeSummaryModal"
                class="print-modal-backdrop fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs"
            >
                <div
                    @click.stop
                    class="print-summary-sheet max-h-[90vh] w-full max-w-5xl overflow-y-auto rounded-3xl bg-white p-6 shadow-2xl sm:p-8"
                >
                    <!-- Modal Action Header (Hidden in Print) -->
                    <div class="no-print mb-6 flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                        <div>
                            <span class="text-[11px] font-bold uppercase tracking-wider text-[#0E84D8]">Print Preview</span>
                            <h2 class="text-lg font-extrabold text-slate-900">
                                {{ selectedYear }} Annual Clinic Summary Schedule
                            </h2>
                        </div>
                        <div class="flex items-center gap-2">
                            <button
                                @click="triggerPrintSummary"
                                class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-[#0E84D8] to-[#1FA8F0] px-4 py-2 text-xs font-bold text-white shadow-md shadow-[#0E84D8]/25"
                            >
                                <i class="fa-solid fa-print"></i>
                                <span>Print Summary</span>
                            </button>
                            <button
                                @click="closeSummaryModal"
                                class="rounded-xl border border-slate-200 px-3.5 py-2 text-xs font-bold text-slate-600 hover:bg-slate-50"
                            >
                                Close
                            </button>
                        </div>
                    </div>

                    <!-- Summary Header -->
                    <div class="border-b-2 border-[#0E84D8] pb-4">
                        <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-end">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wider text-[#0E84D8]">
                                    Bright Smiles Orthodontics • Whole-Year Summary
                                </p>
                                <h1 class="mt-1 text-2xl font-extrabold text-slate-900">
                                    Annual Clinic Schedule Summary — {{ selectedYear }}
                                </h1>
                                <p class="mt-0.5 text-xs text-slate-600">
                                    22 Stirling St, Bunbury WA 6230 • Standard Hours: Mon–Fri 08:30–17:00 (Sat–Sun Closed)
                                </p>
                            </div>
                            <div class="text-xs font-semibold text-slate-500">
                                Filter: <span class="font-bold text-slate-800">{{ activeFilter === 'all' ? 'All Categories' : categoryMeta[activeFilter].label }}</span>
                            </div>
                        </div>

                        <!-- Annual Totals -->
                        <div class="mt-4 grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                            <div class="rounded-xl border border-[#58C8F4] bg-[#58C8F4]/15 p-2.5">
                                <p class="text-[10px] font-bold uppercase text-[#0E84D8]">Applecross / Bunbury</p>
                                <p class="text-base font-extrabold text-[#0E84D8]">{{ yearSummaryStats.applecrossDays }} Fridays</p>
                            </div>
                            <div class="rounded-xl border border-amber-200 bg-amber-50/70 p-2.5">
                                <p class="text-[10px] font-bold uppercase text-amber-800">Public Holidays</p>
                                <p class="text-base font-extrabold text-amber-950">{{ yearSummaryStats.holidays }} days</p>
                            </div>
                            <div class="rounded-xl border border-orange-200 bg-orange-50/70 p-2.5">
                                <p class="text-[10px] font-bold uppercase text-orange-800">School Breaks</p>
                                <p class="text-base font-extrabold text-orange-950">{{ yearSummaryStats.schoolBreaks }} periods</p>
                            </div>
                            <div class="rounded-xl border border-rose-200 bg-rose-50/70 p-2.5">
                                <p class="text-[10px] font-bold uppercase text-rose-800">Dr Tai Away</p>
                                <p class="text-base font-extrabold text-rose-950">{{ yearSummaryStats.drTaiAway }} leave</p>
                            </div>
                        </div>
                    </div>

                    <!-- Section 1: Category-Grouped Whole-Year Summary -->
                    <div class="mt-6 space-y-5">
                        <h3 class="text-sm font-extrabold uppercase tracking-wider text-slate-800">
                            1. Whole-Year Schedule by Category ({{ selectedYear }})
                        </h3>

                        <div
                            v-for="group in yearSummaryByCategory"
                            :key="group.category"
                            class="break-inside-avoid rounded-2xl border border-slate-200 p-4"
                        >
                            <div class="mb-2.5 flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <span :class="['h-3 w-3 rounded-full', group.meta.dotColor]"></span>
                                    <h4 class="text-sm font-extrabold text-slate-900">{{ group.meta.label }}</h4>
                                </div>
                                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-bold text-slate-700">
                                    {{ group.items.length }} {{ group.items.length === 1 ? 'entry' : 'entries' }}
                                </span>
                            </div>

                            <div class="grid grid-cols-1 gap-1.5 sm:grid-cols-2 lg:grid-cols-3">
                                <div
                                    v-for="ev in group.items"
                                    :key="ev.id"
                                    class="rounded-lg border border-slate-100 bg-slate-50/70 px-3 py-2 text-xs"
                                >
                                    <div class="font-bold text-slate-900">
                                        {{ formatDateRangeLabel(ev.startDate, ev.endDate) }}
                                    </div>
                                    <div class="text-[11px] font-medium text-slate-600">{{ ev.title }}</div>
                                    <div v-if="ev.notes" class="mt-0.5 text-[10px] text-slate-500">{{ ev.notes }}</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Section 2: Month-by-Month Chronological Summary -->
                    <div class="mt-7 space-y-3">
                        <h3 class="text-sm font-extrabold uppercase tracking-wider text-slate-800">
                            2. Month-by-Month Chronological Overview ({{ selectedYear }})
                        </h3>

                        <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                            <div
                                v-for="m in monthlySummaryBreakdown"
                                :key="m.monthIndex"
                                class="break-inside-avoid rounded-2xl border border-slate-200 p-3.5"
                            >
                                <div class="flex items-center justify-between border-b border-slate-100 pb-1.5">
                                    <span class="text-xs font-extrabold text-[#0E84D8]">{{ m.monthName }} {{ selectedYear }}</span>
                                    <span class="text-[10px] font-bold text-slate-400">{{ m.events.length }} items</span>
                                </div>

                                <ul v-if="m.events.length > 0" class="mt-2 space-y-1.5 text-xs">
                                    <li
                                        v-for="ev in m.events"
                                        :key="ev.id"
                                        class="flex items-start justify-between gap-2"
                                    >
                                        <span class="font-semibold text-slate-800">
                                            <span :class="['mr-1.5 inline-block h-2 w-2 rounded-full', categoryMeta[ev.category].dotColor]"></span>
                                            {{ ev.title }}
                                        </span>
                                        <span class="shrink-0 text-[11px] font-medium text-slate-500">
                                            {{ formatDateRangeLabel(ev.startDate, ev.endDate) }}
                                        </span>
                                    </li>
                                </ul>
                                <p v-else class="mt-2 text-[11px] italic text-slate-400">
                                    Regular Bunbury clinic schedule — no special blocks recorded.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="mt-6 rounded-xl bg-slate-50 p-3 text-[11px] text-slate-600">
                        <strong>Note:</strong> Proposed Applecross Days are scheduled as <strong>‘Bunbury Fri’</strong> if not operating at Applecross.
                    </div>
                </div>
            </div>

            <!-- Print Option 2: Attached Reference Grid Sheet (Only visible when printing with target 'template') -->
            <div
                v-if="renderingTemplateForPrint"
                class="template-print-sheet bg-white text-slate-950"
            >
                <h1 class="mb-3 text-center text-2xl font-extrabold tracking-tight text-slate-950">
                    {{ selectedYear }}
                </h1>

                <div class="template-print-grid grid grid-cols-12 items-start gap-4">
                    <!-- Left: 3x4 Mini Calendar Grid -->
                    <div class="col-span-7 grid grid-cols-3 gap-2.5">
                        <div
                            v-for="(mName, mIndex) in monthNames"
                            :key="mName"
                            class="border border-slate-300 bg-white"
                        >
                            <div class="border-b border-slate-300 bg-[#D9E6F5] py-0.5 text-center text-[11px] font-bold text-slate-950">
                                {{ mName }}
                            </div>
                            <div class="grid grid-cols-7 border-b border-slate-200 bg-white py-0.5 text-center text-[9px] font-bold text-slate-900">
                                <div v-for="wd in weekDaysShort" :key="wd">{{ wd }}</div>
                            </div>
                            <div class="grid grid-cols-7">
                                <div
                                    v-for="(cell, idx) in getMonthDaysGrid(selectedYear, mIndex)"
                                    :key="idx"
                                    :class="[
                                        'flex h-5 items-center justify-center border-[0.5px] border-slate-200/80 text-[9px] leading-none',
                                        !cell.isCurrentMonth
                                            ? 'bg-white text-transparent'
                                            : [
                                                  getPrimaryCellStyle(cell.dateStr).bgClass,
                                                  getPrimaryCellStyle(cell.dateStr).textClass,
                                                  getPrimaryCellStyle(cell.dateStr).hasOverlap
                                                      ? 'outline outline-1 -outline-offset-1 outline-slate-700'
                                                      : '',
                                              ]
                                    ]"
                                >
                                    <span>{{ cell.day }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right: Color-Coded Key & Date Blocks Matching Attached Template -->
                    <div class="col-span-5 space-y-3">
                        <div v-if="templateHolidayRows.length > 0" class="space-y-1">
                            <div
                                v-for="hol in templateHolidayRows"
                                :key="hol.id"
                                class="bg-[#FDE68A] px-2.5 py-1 text-[11px] font-bold text-slate-950"
                            >
                                <span>{{ hol.dayOrdinal }}</span>
                                <span class="mx-1">{{ hol.monthShort }}</span>
                                <span class="font-semibold">– {{ hol.title }}</span>
                            </div>
                        </div>

                        <div v-if="templateSchoolBreakRows.length > 0" class="space-y-1">
                            <div
                                v-for="sb in templateSchoolBreakRows"
                                :key="sb.id"
                                class="bg-[#F6C399] px-2.5 py-1 text-[11px] font-bold text-slate-950"
                            >
                                {{ sb.label }}
                            </div>
                        </div>

                        <div
                            v-if="hasTemplateApplecross"
                            class="border-2 border-[#0E84D8] bg-[#8CC5EE] px-2.5 py-1.5 text-[11px] font-bold text-slate-950"
                        >
                            Proposed Applecross Days if not Applecross ‘Bunbury Fri’
                        </div>

                        <div v-if="hasTemplateDrTai" class="grid grid-cols-1 gap-2.5">
                            <div
                                class="flex min-h-[54px] flex-col items-center justify-center bg-[#D97A7A] px-3 py-2 text-center text-[11px] font-semibold leading-snug text-slate-950"
                            >
                                <span>Dr Tai Away</span>
                                <span>overseas</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Add Schedule Block Modal -->
        <div
            v-if="showAddModal"
            @click="showAddModal = false"
            class="no-print fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs"
        >
            <div @click.stop class="w-full max-w-md overflow-hidden rounded-3xl bg-white shadow-2xl">
                <div class="flex items-center justify-between bg-gradient-to-r from-[#0E84D8] to-[#1FA8F0] px-6 py-4 text-white">
                    <h3 class="text-base font-extrabold">Add Clinic Schedule Block</h3>
                    <button @click="showAddModal = false" class="text-white/80 hover:text-white">✕</button>
                </div>

                <form @submit.prevent="addClinicEvent" class="space-y-4 p-6">
                    <div>
                        <label class="block text-xs font-bold text-slate-700">Schedule Category</label>
                        <select
                            v-model="newEventForm.category"
                            class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-800 focus:border-[#0E84D8] focus:ring-1 focus:ring-[#0E84D8]"
                        >
                            <option value="applecross_day">Proposed Applecross Day (or 'Bunbury Fri')</option>
                            <option value="dr_tai_away">Dr Tai Away Overseas</option>
                            <option value="holiday">Public Holiday</option>
                            <option value="school_break">School Break</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700">Title / Label</label>
                        <input
                            v-model="newEventForm.title"
                            type="text"
                            required
                            placeholder="e.g. Proposed Applecross Day"
                            class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-medium text-slate-800 focus:border-[#0E84D8] focus:ring-1 focus:ring-[#0E84D8]"
                        />
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700">Start Date</label>
                            <input
                                v-model="newEventForm.startDate"
                                type="date"
                                required
                                class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-medium text-slate-800 focus:border-[#0E84D8]"
                            />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700">End Date</label>
                            <input
                                v-model="newEventForm.endDate"
                                type="date"
                                required
                                class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-medium text-slate-800 focus:border-[#0E84D8]"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700">Notes (Optional)</label>
                        <textarea
                            v-model="newEventForm.notes"
                            rows="2"
                            placeholder="Location details, locum coverage, or session notes..."
                            class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-medium text-slate-800 focus:border-[#0E84D8]"
                        ></textarea>
                    </div>

                    <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
                        <button
                            type="button"
                            @click="showAddModal = false"
                            class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-50"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            class="rounded-xl bg-gradient-to-r from-[#0E84D8] to-[#1FA8F0] px-5 py-2 text-xs font-bold text-white shadow-md shadow-[#0E84D8]/25"
                        >
                            Save to Calendar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AdminLayout>
</template>

<style scoped>
@media print {
    :global(html),
    :global(body) {
        background: #ffffff !important;
        margin: 0 !important;
        padding: 0 !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    :global(body *) {
        visibility: hidden !important;
    }

    .no-print {
        display: none !important;
    }

    .print-modal-backdrop,
    .print-modal-backdrop * {
        visibility: visible !important;
    }

    .print-modal-backdrop {
        position: static !important;
        inset: auto !important;
        background: transparent !important;
        backdrop-filter: none !important;
        padding: 0 !important;
        display: block !important;
    }

    .print-summary-sheet {
        position: absolute !important;
        left: 0 !important;
        top: 0 !important;
        max-height: none !important;
        max-width: 100% !important;
        width: 100% !important;
        overflow: visible !important;
        border-radius: 0 !important;
        box-shadow: none !important;
        padding: 0 !important;
        background: #ffffff !important;
    }

    .template-print-sheet,
    .template-print-sheet * {
        visibility: visible !important;
    }

    .template-print-sheet {
        position: absolute !important;
        left: 0 !important;
        top: 0 !important;
        width: 100% !important;
        padding: 8px 12px !important;
        background: #ffffff !important;
    }
}
</style>