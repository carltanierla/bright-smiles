<script setup lang="ts">
import { ref, computed } from 'vue';
import AdminLayout from '@/Components/AdminLayout.vue';
import { router } from '@inertiajs/vue3';

export type ScheduleCategory =
    | 'holiday'
    | 'school_break'
    | 'dr_kim_pang'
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

    // --- Proposed Dates with Dr. Kim Pang ---
    { id: 'kp-1', title: 'Proposed Dates with Dr Kim Pang', category: 'dr_kim_pang', startDate: '2025-03-05', endDate: '2025-03-07' },
    { id: 'kp-2', title: 'Proposed Dates with Dr Kim Pang', category: 'dr_kim_pang', startDate: '2025-03-12', endDate: '2025-03-14' },
    { id: 'kp-3', title: 'Proposed Dates with Dr Kim Pang', category: 'dr_kim_pang', startDate: '2025-03-26', endDate: '2025-03-28' },
    { id: 'kp-4', title: 'Proposed Dates with Dr Kim Pang', category: 'dr_kim_pang', startDate: '2025-04-02', endDate: '2025-04-04' },
    { id: 'kp-5', title: 'Proposed Dates with Dr Kim Pang', category: 'dr_kim_pang', startDate: '2025-04-23', endDate: '2025-04-24' },
    { id: 'kp-6', title: 'Proposed Dates with Dr Kim Pang', category: 'dr_kim_pang', startDate: '2025-04-30', endDate: '2025-05-02' },
    { id: 'kp-7', title: 'Proposed Dates with Dr Kim Pang', category: 'dr_kim_pang', startDate: '2025-05-07', endDate: '2025-05-09' },
    { id: 'kp-8', title: 'Proposed Dates with Dr Kim Pang', category: 'dr_kim_pang', startDate: '2025-05-14', endDate: '2025-05-16' },
    { id: 'kp-9', title: 'Proposed Dates with Dr Kim Pang', category: 'dr_kim_pang', startDate: '2025-05-28', endDate: '2025-05-30' },
    { id: 'kp-10', title: 'Proposed Dates with Dr Kim Pang', category: 'dr_kim_pang', startDate: '2025-06-04', endDate: '2025-06-06' },
    { id: 'kp-11', title: 'Proposed Dates with Dr Kim Pang', category: 'dr_kim_pang', startDate: '2025-06-11', endDate: '2025-06-13' },
    { id: 'kp-12', title: 'Proposed Dates with Dr Kim Pang', category: 'dr_kim_pang', startDate: '2025-06-25', endDate: '2025-06-27' },
    { id: 'kp-13', title: 'Proposed Dates with Dr Kim Pang', category: 'dr_kim_pang', startDate: '2025-07-02', endDate: '2025-07-04' },
    { id: 'kp-14', title: 'Proposed Dates with Dr Kim Pang', category: 'dr_kim_pang', startDate: '2025-07-09', endDate: '2025-07-11' },
    { id: 'kp-15', title: 'Proposed Dates with Dr Kim Pang', category: 'dr_kim_pang', startDate: '2025-07-23', endDate: '2025-07-25' },
    { id: 'kp-16', title: 'Proposed Dates with Dr Kim Pang', category: 'dr_kim_pang', startDate: '2025-07-30', endDate: '2025-08-01' },
    { id: 'kp-17', title: 'Proposed Dates with Dr Kim Pang', category: 'dr_kim_pang', startDate: '2025-08-06', endDate: '2025-08-08' },
    { id: 'kp-18', title: 'Proposed Dates with Dr Kim Pang', category: 'dr_kim_pang', startDate: '2025-08-27', endDate: '2025-08-29' },
    { id: 'kp-19', title: 'Proposed Dates with Dr Kim Pang', category: 'dr_kim_pang', startDate: '2025-09-03', endDate: '2025-09-05' },
    { id: 'kp-20', title: 'Proposed Dates with Dr Kim Pang', category: 'dr_kim_pang', startDate: '2025-09-10', endDate: '2025-09-12' },
    { id: 'kp-21', title: 'Proposed Dates with Dr Kim Pang', category: 'dr_kim_pang', startDate: '2025-09-24', endDate: '2025-09-26' },
    { id: 'kp-22', title: 'Proposed Dates with Dr Kim Pang', category: 'dr_kim_pang', startDate: '2025-10-01', endDate: '2025-10-03' },
    { id: 'kp-23', title: 'Proposed Dates with Dr Kim Pang', category: 'dr_kim_pang', startDate: '2025-10-08', endDate: '2025-10-10' },
    { id: 'kp-24', title: 'Proposed Dates with Dr Kim Pang', category: 'dr_kim_pang', startDate: '2025-10-15', endDate: '2025-10-17' },
    { id: 'kp-25', title: 'Proposed Dates with Dr Kim Pang', category: 'dr_kim_pang', startDate: '2025-10-29', endDate: '2025-10-31' },
    { id: 'kp-26', title: 'Proposed Dates with Dr Kim Pang', category: 'dr_kim_pang', startDate: '2025-11-05', endDate: '2025-11-07' },
    { id: 'kp-27', title: 'Proposed Dates with Dr Kim Pang', category: 'dr_kim_pang', startDate: '2025-11-12', endDate: '2025-11-14' },
    { id: 'kp-28', title: 'Proposed Dates with Dr Kim Pang', category: 'dr_kim_pang', startDate: '2025-11-26', endDate: '2025-11-28' },
    { id: 'kp-29', title: 'Proposed Dates with Dr Kim Pang', category: 'dr_kim_pang', startDate: '2025-12-03', endDate: '2025-12-05' },
    { id: 'kp-30', title: 'Proposed Dates with Dr Kim Pang', category: 'dr_kim_pang', startDate: '2025-12-10', endDate: '2025-12-12' },
    { id: 'kp-31', title: 'Proposed Dates with Dr Kim Pang', category: 'dr_kim_pang', startDate: '2025-12-24', endDate: '2025-12-24' },
    { id: 'kp-32', title: 'Proposed Dates with Dr Kim Pang', category: 'dr_kim_pang', startDate: '2025-12-31', endDate: '2025-12-31' },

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
    dr_kim_pang: {
        label: 'Proposed Dates with Dr Kim Pang',
        shortLabel: 'Dr Kim Pang',
        badgeBg: 'bg-emerald-100 border-emerald-300',
        badgeText: 'text-emerald-900',
        cellBg: 'bg-emerald-200/85',
        cellText: 'text-emerald-950 font-semibold',
        dotColor: 'bg-emerald-600',
        icon: 'fa-solid fa-user-doctor',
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

const monthNames = [
    'January', 'February', 'March', 'April', 'May', 'June',
    'July', 'August', 'September', 'October', 'November', 'December'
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
    const hasDrKim = dayEvents.some(e => e.category === 'dr_kim_pang');
    const hasSchoolBreak = dayEvents.some(e => e.category === 'school_break');

    let bgClass = 'bg-white';
    let textClass = 'text-slate-800';

    // Priority color layering matching the master schedule matrix
    if (hasDrTaiAway) {
        bgClass = categoryMeta.dr_tai_away.cellBg;
        textClass = categoryMeta.dr_tai_away.cellText;
    } else if (hasHoliday) {
        bgClass = categoryMeta.holiday.cellBg;
        textClass = categoryMeta.holiday.cellText;
    } else if (hasDrKim && hasSchoolBreak) {
        // Blended olive/emerald-amber gradient when Dr Kim Pang works during School Break
        bgClass = 'bg-gradient-to-br from-emerald-200 to-orange-200';
        textClass = 'text-slate-900 font-bold';
    } else if (hasDrKim) {
        bgClass = categoryMeta.dr_kim_pang.cellBg;
        textClass = categoryMeta.dr_kim_pang.cellText;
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

const yearSummaryStats = computed(() => {
    const yearPrefix = String(selectedYear.value);
    const yearEvents = events.value.filter(
        e => e.startDate.startsWith(yearPrefix) || e.endDate.startsWith(yearPrefix)
    );
    return {
        holidays: yearEvents.filter(e => e.category === 'holiday').length,
        drKimBlocks: yearEvents.filter(e => e.category === 'dr_kim_pang').length,
        applecrossDays: yearEvents.filter(e => e.category === 'applecross_day').length,
        schoolBreaks: yearEvents.filter(e => e.category === 'school_break').length,
    };
});

// --- Add New Clinic Schedule Entry ---
const newEventForm = ref<{
    title: string;
    category: ScheduleCategory;
    startDate: string;
    endDate: string;
    notes: string;
}>({
    title: '',
    category: 'dr_kim_pang',
    startDate: selectedDateStr.value,
    endDate: selectedDateStr.value,
    notes: '',
});

const openAddModal = () => {
    newEventForm.value = {
        title: '',
        category: 'dr_kim_pang',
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

const printCalendar = () => {
    window.print();
};
</script>

<template>
    <AdminLayout>
        <div class="mx-auto max-w-[1600px] space-y-6 font-['Montserrat',sans-serif]">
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

                        <button
                            @click="printCalendar"
                            class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-bold text-slate-700 transition hover:border-[#1FA8F0] hover:text-[#0E84D8]"
                        >
                            <i class="fa-solid fa-print"></i>
                            <span>Print</span>
                        </button>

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
                <div class="mt-5 grid grid-cols-2 gap-3 border-t border-slate-100 pt-5 sm:grid-cols-4">
                    <div class="rounded-2xl border border-[#58C8F4]/30 bg-[#F3F5F7]/70 p-3.5">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Dr Kim Pang Blocks</p>
                        <p class="mt-1 text-xl font-extrabold text-emerald-700">{{ yearSummaryStats.drKimBlocks }} <span class="text-xs font-medium text-slate-500">sessions</span></p>
                    </div>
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
                            <!-- Month Header -->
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

                            <!-- Day Headers -->
                            <div class="grid grid-cols-7 border-b border-slate-100 bg-[#F3F5F7] py-1 text-center text-[10px] font-bold text-slate-500">
                                <div v-for="wd in weekDaysShort" :key="wd">{{ wd }}</div>
                            </div>

                            <!-- Month Day Cells -->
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
                                    <!-- Overlap Indicator Dot -->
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
                    <!-- Selected Day Detail Card -->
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

                    <!-- Quick Reference: Public Holidays & School Breaks List -->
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

                        <!-- Applecross / Bunbury Friday Policy Note -->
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

        <!-- Add Schedule Block Modal -->
        <div
            v-if="showAddModal"
            @click="showAddModal = false"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs"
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
                            <option value="dr_kim_pang">Proposed Dates with Dr Kim Pang</option>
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
                            placeholder="e.g. Dr Kim Pang Clinic Session"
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