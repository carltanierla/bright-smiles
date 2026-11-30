<script setup lang="ts">
import { ref, computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

interface TaskItem {
    id: number;
    title: string;
    description?: string;
    status: string;
    due_date?: string;
    task_type?: string;
    completed_at?: string;
    created_at?: string;
    updated_at?: string;
    assigned_to?: string;
    priority?: string;
}

const props = withDefaults(
    defineProps<{
        tasks?: TaskItem[];
    }>(),
    {
        tasks: () => [],
    }
);

const page = usePage();

const isActiveRoute = (path: string) => {
    return page.url.startsWith(path);
};

const allTasks = computed(() => {
    if (props.tasks && props.tasks.length > 0) {
        return props.tasks;
    }
    return (page.props.tasks as TaskItem[]) || [];
});

const showTodayModal = ref(false);
const showCalendarModal = ref(false);
const todayDateStr = new Date().toISOString().split('T')[0];
const selectedDateStr = ref(todayDateStr);

// --- Task Type Tabs & Assignee Filter for Checklist ---
const activeChecklistTab = ref<'daily' | 'weekly' | 'monthly'>('daily');
const selectedAssigneeFilter = ref('all');

const uniqueAssignees = computed(() => {
    const set = new Set<string>();
    allTasks.value.forEach(t => {
        set.add(t.assigned_to && t.assigned_to.trim() !== '' ? t.assigned_to : 'Unassigned');
    });
    return Array.from(set);
});

const tabFilteredTasks = computed(() => {
    return allTasks.value.filter(task => {
        const type = task.task_type || 'daily';
        const matchesType = type === activeChecklistTab.value;
        const assignee = task.assigned_to && task.assigned_to.trim() !== '' ? task.assigned_to : 'Unassigned';
        const matchesAssignee = selectedAssigneeFilter.value === 'all' || assignee === selectedAssigneeFilter.value;
        return matchesType && matchesAssignee;
    });
});

const groupedTasksByAssignee = computed(() => {
    const groups: Record<string, TaskItem[]> = {};
    tabFilteredTasks.value.forEach(task => {
        const assignee = task.assigned_to && task.assigned_to.trim() !== '' ? task.assigned_to : 'Unassigned';
        if (!groups[assignee]) {
            groups[assignee] = [];
        }
        groups[assignee].push(task);
    });
    return groups;
});

// --- Productivity Tracker Metrics ---
const dailyTasks = computed(() => allTasks.value.filter(t => (t.task_type || 'daily') === 'daily'));
const dailyCompleted = computed(() => dailyTasks.value.filter(t => t.status === 'completed').length);
const dailyPercentage = computed(() => dailyTasks.value.length ? Math.round((dailyCompleted.value / dailyTasks.value.length) * 100) : 0);

const weeklyTasks = computed(() => allTasks.value.filter(t => t.task_type === 'weekly'));
const weeklyCompleted = computed(() => weeklyTasks.value.filter(t => t.status === 'completed').length);
const weeklyPercentage = computed(() => weeklyTasks.value.length ? Math.round((weeklyCompleted.value / weeklyTasks.value.length) * 100) : 0);

const monthlyTasks = computed(() => allTasks.value.filter(t => t.task_type === 'monthly'));
const monthlyCompleted = computed(() => monthlyTasks.value.filter(t => t.status === 'completed').length);
const monthlyPercentage = computed(() => monthlyTasks.value.length ? Math.round((monthlyCompleted.value / monthlyTasks.value.length) * 100) : 0);

// --- Separated Task Categories for Productivity Widget ---
const inProgressTasks = computed(() => allTasks.value.filter(task => task.status === 'in_progress'));
const ongoingTasks = computed(() => allTasks.value.filter(task => task.status === 'todo' || task.status === 'review'));
const pastDueTasks = computed(() => allTasks.value.filter(task => task.due_date && task.due_date < todayDateStr && task.status !== 'completed'));
const completedTodayTasks = computed(() => {
    return allTasks.value.filter(task => {
        if (task.status !== 'completed') return false;
        const completedDateStr = task.completed_at ? task.completed_at.split('T')[0] : null;
        return completedDateStr === todayDateStr || (!task.completed_at && task.updated_at?.startsWith(todayDateStr));
    });
});

const totalFilteredTasksCount = computed(() => {
    return inProgressTasks.value.length + ongoingTasks.value.length + pastDueTasks.value.length + completedTodayTasks.value.length;
});

// --- Export Functions ---
const exportAsExcel = async () => {
    if (!(window as any).XLSX) {
        await new Promise((resolve, reject) => {
            const script = document.createElement('script');
            script.src = 'https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js';
            script.onload = resolve;
            script.onerror = reject;
            document.head.appendChild(script);
        });
    }

    const XLSX = (window as any).XLSX;
    const tasksToExport = tabFilteredTasks.value;

    const exportData = tasksToExport.map(task => ({
        'ID': task.id,
        'Task Title': task.title || '',
        'Task Type': (task.task_type || 'daily').toUpperCase(),
        'Status': (task.status || '').replace('_', ' ').toUpperCase(),
        'Priority': (task.priority || 'medium').toUpperCase(),
        'Assigned To': task.assigned_to || 'Unassigned',
        'Created Date': task.created_at ? task.created_at.replace('T', ' ').split('.')[0] : '',
        'Due Date': task.due_date || '',
        'Completed Date': task.completed_at ? task.completed_at.replace('T', ' ').split('.')[0] : '',
        'Description': task.description || ''
    }));

    const worksheet = XLSX.utils.json_to_sheet(exportData);
    const workbook = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(workbook, worksheet, `${activeChecklistTab.value.toUpperCase()} Tasks`);
    XLSX.writeFile(workbook, `Tasks-Report-${activeChecklistTab.value}-${todayDateStr}.xlsx`);
};

const exportAsImage = async () => {
    if (!(window as any).html2canvas) {
        await new Promise((resolve, reject) => {
            const script = document.createElement('script');
            script.src = 'https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js';
            script.onload = resolve;
            script.onerror = reject;
            document.head.appendChild(script);
        });
    }

    const element = document.getElementById('todays-tasks-printable-area');
    if (!element) return;

    try {
        const canvas = await (window as any).html2canvas(element, { scale: 2, useCORS: true, backgroundColor: '#ffffff' });
        const image = canvas.toDataURL('image/png');
        const link = document.createElement('a');
        link.href = image;
        link.download = 'Todays-Tasks-Checklist-' + todayDateStr + '.png';
        link.click();
    } catch (error) {
        console.error('Failed to export image:', error);
    }
};

const printOrPdf = () => {
    const printWindow = window.open('', '_blank', 'width=900,height=700');
    if (!printWindow) return;

    const activeTabTitle = activeChecklistTab.value.toUpperCase();
    const assigneeTitle = selectedAssigneeFilter.value === 'all' ? 'All Users & Admins' : selectedAssigneeFilter.value;
    const reportDate = new Date().toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' });

    const tasksHtml = tabFilteredTasks.value.map((t, index) => `
        <tr>
            <td style="padding: 10px; border-bottom: 1px solid #e5e7eb; font-size: 12px; color: #374151;">${index + 1}</td>
            <td style="padding: 10px; border-bottom: 1px solid #e5e7eb; font-size: 12px; font-weight: bold; color: #111827;">${t.title}</td>
            <td style="padding: 10px; border-bottom: 1px solid #e5e7eb; font-size: 12px; color: #4b5563;">${t.assigned_to || 'Unassigned'}</td>
            <td style="padding: 10px; border-bottom: 1px solid #e5e7eb; font-size: 12px;">
                <span style="padding: 3px 8px; border-radius: 4px; font-size: 10px; font-weight: bold; text-transform: uppercase; background: ${t.status === 'completed' ? '#d1fae5; color: #065f46;' : '#e0f2fe; color: #0E84D8;'}">
                    ${t.status.replace('_', ' ')}
                </span>
            </td>
            <td style="padding: 10px; border-bottom: 1px solid #e5e7eb; font-size: 12px; text-transform: uppercase; color: #4b5563;">${t.priority || 'medium'}</td>
            <td style="padding: 10px; border-bottom: 1px solid #e5e7eb; font-size: 12px; color: #4b5563;">${t.created_at ? t.created_at.replace('T', ' ').split('.')[0] : 'N/A'}</td>
            <td style="padding: 10px; border-bottom: 1px solid #e5e7eb; font-size: 12px; color: #4b5563;">${t.due_date || 'N/A'}</td>
            <td style="padding: 10px; border-bottom: 1px solid #e5e7eb; font-size: 12px; color: #4b5563;">${t.completed_at ? t.completed_at.replace('T', ' ').split('.')[0] : 'Pending'}</td>
        </tr>
    `).join('');

    printWindow.document.write(`
        <!DOCTYPE html>
        <html>
        <head>
            <title>Task Productivity & Checklist Report</title>
            <style>
                body { font-family: 'Montserrat', 'Segoe UI', sans-serif; margin: 0; padding: 30px; color: #1f2937; background: #ffffff; }
                .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #0E84D8; padding-bottom: 15px; margin-bottom: 25px; }
                .logo-title h1 { margin: 0; font-size: 22px; color: #0E84D8; font-weight: 800; }
                .logo-title p { margin: 4px 0 0 0; font-size: 13px; color: #6b7280; }
                .meta-info { text-align: right; font-size: 12px; color: #4b5563; }
                .meta-info strong { color: #111827; }
                .summary-card { background: #F3F5F7; border-radius: 8px; padding: 15px; margin-bottom: 20px; display: flex; justify-content: space-between; font-size: 13px; }
                table { width: 100%; border-collapse: collapse; margin-top: 10px; }
                th { background: #0E84D8; color: #ffffff; text-align: left; padding: 10px; font-size: 11px; text-transform: uppercase; letter-spacing: 0.05em; }
                tr:nth-child(even) { background: #f9fafb; }
                .footer { margin-top: 30px; text-align: center; font-size: 11px; color: #9ca3af; border-top: 1px solid #e5e7eb; padding-top: 15px; }
            </style>
        </head>
        <body>
            <div class="header">
                <div class="logo-title">
                    <h1>Bright Smiles Orthodontics</h1>
                    <p>Task Productivity Tracker & Checklist Report</p>
                </div>
                <div class="meta-info">
                    <p><strong>Report Date:</strong> ${reportDate}</p>
                    <p><strong>Task Category:</strong> ${activeTabTitle}</p>
                </div>
            </div>
            <div class="summary-card">
                <div><strong>Assignee Filter:</strong> ${assigneeTitle}</div>
                <div><strong>Total Tasks:</strong> ${tabFilteredTasks.value.length}</div>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Task Title</th>
                        <th>Assigned To</th>
                        <th>Status</th>
                        <th>Priority</th>
                        <th>Created Date</th>
                        <th>Due Date</th>
                        <th>Completed Date</th>
                    </tr>
                </thead>
                <tbody>
                    ${tasksHtml || '<tr><td colspan="8" style="text-align: center; padding: 20px; color: #9ca3af;">No tasks available for this filter.</td></tr>'}
                </tbody>
            </table>
            <div class="footer">
                <p>Bright Smiles Orthodontics Management System &copy; ${new Date().getFullYear()} | Confidential Admin Report</p>
            </div>
        </body>
        </html>
    `);
    printWindow.document.close();
    printWindow.focus();
    setTimeout(() => { printWindow.print(); }, 500);
};

// --- Calendar State ---
const today = new Date();
const currentMonth = ref(today.getMonth());
const currentYear = ref(today.getFullYear());
const modalMonth = ref(today.getMonth());
const modalYear = ref(today.getFullYear());

const monthNames = [
    'January', 'February', 'March', 'April', 'May', 'June',
    'July', 'August', 'September', 'October', 'November', 'December'
];

const currentMonthYear = computed(() => monthNames[currentMonth.value] + ' ' + currentYear.value);
const modalMonthYear = computed(() => monthNames[modalMonth.value] + ' ' + modalYear.value);

const calendarDays = computed(() => {
    const year = currentYear.value;
    const month = currentMonth.value;
    const firstDayIndex = new Date(year, month, 1).getDay();
    const totalDays = new Date(year, month + 1, 0).getDate();
    const prevTotalDays = new Date(year, month, 0).getDate();
    const days = [];

    for (let i = firstDayIndex - 1; i >= 0; i--) {
        days.push({ day: prevTotalDays - i, isCurrentMonth: false, dateObj: new Date(year, month - 1, prevTotalDays - i) });
    }
    for (let i = 1; i <= totalDays; i++) {
        days.push({ day: i, isCurrentMonth: true, dateObj: new Date(year, month, i) });
    }
    const totalCells = days.length <= 35 ? 35 : 42;
    for (let i = 1; i <= totalCells - days.length; i++) {
        days.push({ day: i, isCurrentMonth: false, dateObj: new Date(year, month + 1, i) });
    }
    return days;
});

const modalCalendarDays = computed(() => {
    const year = modalYear.value;
    const month = modalMonth.value;
    const firstDayIndex = new Date(year, month, 1).getDay();
    const totalDays = new Date(year, month + 1, 0).getDate();
    const prevTotalDays = new Date(year, month, 0).getDate();
    const days = [];

    for (let i = firstDayIndex - 1; i >= 0; i--) {
        const dateObj = new Date(year, month - 1, prevTotalDays - i);
        days.push({ day: prevTotalDays - i, isCurrentMonth: false, dateString: dateObj.toISOString().split('T')[0] });
    }
    for (let i = 1; i <= totalDays; i++) {
        const dateObj = new Date(year, month, i);
        days.push({ day: i, isCurrentMonth: true, dateString: dateObj.toISOString().split('T')[0] });
    }
    const totalCells = days.length <= 35 ? 35 : 42;
    for (let i = 1; i <= totalCells - days.length; i++) {
        const dateObj = new Date(year, month + 1, i);
        days.push({ day: i, isCurrentMonth: false, dateString: dateObj.toISOString().split('T')[0] });
    }
    return days;
});

const prevMonth = () => { if (currentMonth.value === 0) { currentMonth.value = 11; currentYear.value--; } else { currentMonth.value--; } };
const nextMonth = () => { if (currentMonth.value === 11) { currentMonth.value = 0; currentYear.value++; } else { currentMonth.value++; } };
const prevModalMonth = () => { if (modalMonth.value === 0) { modalMonth.value = 11; modalYear.value--; } else { modalMonth.value--; } };
const nextModalMonth = () => { if (modalMonth.value === 11) { modalMonth.value = 0; modalYear.value++; } else { modalMonth.value++; } };

const isToday = (dateObj: Date) => {
    const d = new Date();
    return dateObj.getDate() === d.getDate() && dateObj.getMonth() === d.getMonth() && dateObj.getFullYear() === d.getFullYear();
};

const getTasksForDate = (dateStr: string) => allTasks.value.filter(task => task.due_date === dateStr);
const selectedDateTasks = computed(() => getTasksForDate(selectedDateStr.value));
</script>

<template>
    <div class="flex h-screen w-full overflow-hidden bg-[#F3F5F7] font-['Montserrat',sans-serif]">
        <!-- Sidebar Navigation -->
        <aside class="flex w-64 flex-col border-r border-slate-200/80 bg-white shadow-sm">
            <!-- Brand Header -->
            <div class="flex h-16 items-center justify-center border-b border-slate-100 px-4">
                <img
                    src="/images/BrightSmiles.png"
                    onerror="this.onerror=null;this.src='https://static.wixstatic.com/media/dd7742_f822f1d52c2e4135bdab54e19596ee94~mv2.jpg/v1/crop/x_0,y_126,w_1192,h_288/fill/w_466,h_112,al_c,q_80,usm_0.66_1.00_0.01,enc_avif,quality_auto/Bright%20Smiles%20Orthodontic%20Service_JPG.jpg';"
                    alt="Bright Smiles Orthodontics"
                    class="h-9 w-auto object-contain"
                />
            </div>

            <!-- Navigation Links -->
            <nav class="flex-1 space-y-1.5 overflow-y-auto p-3.5">
                <Link
                    href="/admin/dashboard"
                    :class="[
                        'flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm transition-all duration-200',
                        isActiveRoute('/admin/dashboard')
                            ? 'bg-gradient-to-r from-[#0E84D8] to-[#1FA8F0] font-semibold text-white shadow-md shadow-[#0E84D8]/25'
                            : 'font-medium text-slate-600 hover:bg-[#0E84D8]/10 hover:text-[#0E84D8]'
                    ]"
                >
                    <i class="fa-brands fa-wpforms w-4 text-center"></i>
                    <span>Online Form</span>
                </Link>

                <Link
                    href="/admin/payments"
                    :class="[
                        'flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm transition-all duration-200',
                        isActiveRoute('/admin/payments')
                            ? 'bg-gradient-to-r from-[#0E84D8] to-[#1FA8F0] font-semibold text-white shadow-md shadow-[#0E84D8]/25'
                            : 'font-medium text-slate-600 hover:bg-[#0E84D8]/10 hover:text-[#0E84D8]'
                    ]"
                >
                    <i class="fa-brands fa-stripe w-4 text-center"></i>
                    <span>Online Payments</span>
                </Link>

                <Link
                    href="/admin/patient-tracker"
                    :class="[
                        'flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm transition-all duration-200',
                        isActiveRoute('/admin/patient-tracker')
                            ? 'bg-gradient-to-r from-[#0E84D8] to-[#1FA8F0] font-semibold text-white shadow-md shadow-[#0E84D8]/25'
                            : 'font-medium text-slate-600 hover:bg-[#0E84D8]/10 hover:text-[#0E84D8]'
                    ]"
                >
                    <i class="fa-solid fa-hospital-user w-4 text-center"></i>
                    <span>Patient Tracker</span>
                </Link>

                <Link
                    href="/admin/tasks"
                    :class="[
                        'flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm transition-all duration-200',
                        isActiveRoute('/admin/tasks')
                            ? 'bg-gradient-to-r from-[#0E84D8] to-[#1FA8F0] font-semibold text-white shadow-md shadow-[#0E84D8]/25'
                            : 'font-medium text-slate-600 hover:bg-[#0E84D8]/10 hover:text-[#0E84D8]'
                    ]"
                >
                    <i class="fa-solid fa-list-check w-4 text-center"></i>
                    <span>Tasks</span>
                </Link>

                <!-- Clinic Schedule Calendar Navigation Item -->
                <Link
                    href="/admin/calendar"
                    :class="[
                        'flex items-center justify-between rounded-xl px-3.5 py-2.5 text-sm transition-all duration-200',
                        isActiveRoute('/admin/calendar')
                            ? 'bg-gradient-to-r from-[#0E84D8] to-[#1FA8F0] font-semibold text-white shadow-md shadow-[#0E84D8]/25'
                            : 'font-medium text-slate-600 hover:bg-[#0E84D8]/10 hover:text-[#0E84D8]'
                    ]"
                >
                    <div class="flex items-center gap-3">
                        <i class="fa-solid fa-calendar-week w-4 text-center"></i>
                        <span>Calendar</span>
                    </div>
                    <span
                        :class="[
                            'rounded-full px-1.5 py-0.5 text-[10px] font-bold',
                            isActiveRoute('/admin/calendar')
                                ? 'bg-white/20 text-white'
                                : 'bg-[#0E84D8]/10 text-[#0E84D8]'
                        ]"
                    >
                        Clinic
                    </span>
                </Link>

                <Link
                    href="/admin/monthly-recall"
                    :class="[
                        'flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm transition-all duration-200',
                        isActiveRoute('/admin/monthly-recall')
                            ? 'bg-gradient-to-r from-[#0E84D8] to-[#1FA8F0] font-semibold text-white shadow-md shadow-[#0E84D8]/25'
                            : 'font-medium text-slate-600 hover:bg-[#0E84D8]/10 hover:text-[#0E84D8]'
                    ]"
                >
                    <i class="fa-solid fa-calendar-days w-4 text-center"></i>
                    <span>Monthly Recall List</span>
                </Link>

                <Link
                    href="/admin/skills-courses"
                    :class="[
                        'flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm transition-all duration-200',
                        isActiveRoute('/admin/skills-courses')
                            ? 'bg-gradient-to-r from-[#0E84D8] to-[#1FA8F0] font-semibold text-white shadow-md shadow-[#0E84D8]/25'
                            : 'font-medium text-slate-600 hover:bg-[#0E84D8]/10 hover:text-[#0E84D8]'
                    ]"
                >
                    <i class="fa-solid fa-graduation-cap w-4 text-center"></i>
                    <span>Skills & Courses</span>
                </Link>

                <!-- NEW: KPI Monitoring & Performance Management Navigation Item -->
                <Link
                    href="/admin/kpi-monitoring"
                    :class="[
                        'flex items-center justify-between rounded-xl px-3.5 py-2.5 text-sm transition-all duration-200',
                        isActiveRoute('/admin/kpi-monitoring')
                            ? 'bg-gradient-to-r from-[#0E84D8] to-[#1FA8F0] font-semibold text-white shadow-md shadow-[#0E84D8]/25'
                            : 'font-medium text-slate-600 hover:bg-[#0E84D8]/10 hover:text-[#0E84D8]'
                    ]"
                >
                    <div class="flex items-center gap-3">
                        <i class="fa-solid fa-chart-line w-4 text-center"></i>
                        <span>KPI Monitoring</span>
                    </div>
                    <span
                        :class="[
                            'rounded-full px-1.5 py-0.5 text-[10px] font-bold',
                            isActiveRoute('/admin/kpi-monitoring')
                                ? 'bg-white/20 text-white'
                                : 'bg-[#0E84D8]/10 text-[#0E84D8]'
                        ]"
                    >
                        NCR
                    </span>
                </Link>

                <!-- Time-In / Time-Out Navigation Item -->
                <Link
                    href="/admin/time-clock"
                    :class="[
                        'flex items-center justify-between rounded-xl px-3.5 py-2.5 text-sm transition-all duration-200',
                        isActiveRoute('/admin/time-clock')
                            ? 'bg-gradient-to-r from-[#0E84D8] to-[#1FA8F0] font-semibold text-white shadow-md shadow-[#0E84D8]/25'
                            : 'font-medium text-slate-600 hover:bg-[#0E84D8]/10 hover:text-[#0E84D8]'
                    ]"
                >
                    <div class="flex items-center gap-3">
                        <i class="fa-solid fa-clock w-4 text-center"></i>
                        <span>Time-In / Time-Out</span>
                    </div>
                    <span
                        :class="[
                            'h-2 w-2 rounded-full',
                            isActiveRoute('/admin/time-clock') ? 'bg-white animate-pulse' : 'bg-[#1FA8F0]'
                        ]"
                    ></span>
                </Link>
            </nav>

            <!-- Task Productivity Box -->
            <div class="border-t border-slate-100 p-3.5">
                <div @click="showTodayModal = true" class="group relative cursor-pointer rounded-2xl border border-[#58C8F4]/40 bg-gradient-to-br from-[#0E84D8]/5 to-[#58C8F4]/10 p-3 transition hover:border-[#0E84D8]/50">
                    <div class="mb-2 flex items-center justify-between">
                        <span class="text-xs font-bold text-[#0E84D8]">Task Productivity</span>
                        <span class="rounded-full bg-[#0E84D8] px-2 py-0.5 text-[10px] font-bold text-white">{{ totalFilteredTasksCount }}</span>
                    </div>
                    <div class="h-32 overflow-y-auto pr-1 space-y-2 text-xs">
                        <div v-if="inProgressTasks.length > 0">
                            <p class="text-[10px] font-bold text-[#0E84D8] uppercase mb-1">In Progress ({{ inProgressTasks.length }}):</p>
                            <div v-for="task in inProgressTasks" :key="'ip-'+task.id" class="rounded-lg bg-white p-1.5 text-xs border border-[#58C8F4]/30 mb-1 shadow-2xs">
                                <p class="font-semibold text-slate-800 truncate">{{ task.title }}</p>
                            </div>
                        </div>
                        <div v-if="ongoingTasks.length > 0">
                            <p class="text-[10px] font-bold text-amber-600 uppercase mb-1">Ongoing ({{ ongoingTasks.length }}):</p>
                            <div v-for="task in ongoingTasks" :key="'og-'+task.id" class="rounded-lg bg-white p-1.5 text-xs border border-amber-100 mb-1 shadow-2xs">
                                <p class="font-semibold text-slate-800 truncate">{{ task.title }}</p>
                            </div>
                        </div>
                        <div v-if="pastDueTasks.length > 0">
                            <p class="text-[10px] font-bold text-rose-600 uppercase mb-1">Past Due ({{ pastDueTasks.length }}):</p>
                            <div v-for="task in pastDueTasks" :key="'pd-'+task.id" class="rounded-lg bg-white p-1.5 text-xs border border-rose-100 mb-1 shadow-2xs">
                                <p class="font-semibold text-slate-800 truncate">{{ task.title }}</p>
                            </div>
                        </div>
                        <div v-if="completedTodayTasks.length > 0">
                            <p class="text-[10px] font-bold text-emerald-600 uppercase mb-1">Done Today ({{ completedTodayTasks.length }}):</p>
                            <div v-for="task in completedTodayTasks" :key="'ct-'+task.id" class="rounded-lg bg-white p-1.5 text-xs border border-emerald-100 mb-1 shadow-2xs">
                                <p class="font-semibold truncate line-through text-slate-400">{{ task.title }}</p>
                            </div>
                        </div>
                        <div v-if="totalFilteredTasksCount === 0" class="text-center text-slate-400 py-2">
                            No active tasks.
                        </div>
                    </div>
                </div>
            </div>

            <!-- Mini Sidebar Calendar -->
            <div class="border-t border-slate-100 p-3.5">
                <div @click="showCalendarModal = true" class="rounded-2xl border border-slate-200/80 bg-[#F3F5F7]/70 p-3 cursor-pointer transition hover:border-[#1FA8F0]">
                    <div class="mb-2 flex items-center justify-between">
                        <span class="text-xs font-bold text-slate-800">{{ currentMonthYear }}</span>
                        <div class="flex gap-1" @click.stop>
                            <button @click="prevMonth" class="p-1 text-slate-500 hover:bg-white rounded">‹</button>
                            <button @click="nextMonth" class="p-1 text-slate-500 hover:bg-white rounded">›</button>
                        </div>
                    </div>
                    <div class="grid grid-cols-7 gap-1 text-center text-xs">
                        <div
                            v-for="(item, index) in calendarDays"
                            :key="index"
                            :class="[
                                'flex h-6 w-6 items-center justify-center rounded-full mx-auto text-[11px]',
                                !item.isCurrentMonth ? 'text-slate-300' : 'text-slate-700',
                                isToday(item.dateObj) ? 'bg-[#0E84D8] font-bold text-white shadow-xs' : ''
                            ]"
                        >
                            {{ item.day }}
                        </div>
                    </div>
                </div>
            </div>
        </aside>

        <!-- Main Content Area -->
        <main class="flex-1 overflow-y-auto bg-[#F3F5F7] p-6">
            <slot />
        </main>

        <!-- Task Checklist Modal -->
        <div v-if="showTodayModal" @click="showTodayModal = false" class="fixed inset-0 z-50 overflow-hidden bg-slate-900/40 backdrop-blur-xs">
            <div class="absolute inset-y-0 right-0 flex max-w-full pl-10">
                <div @click.stop class="w-screen max-w-xl transform bg-white shadow-2xl flex flex-col">
                    <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4 bg-gradient-to-r from-[#0E84D8]/10 to-[#58C8F4]/10">
                        <h2 class="text-base font-bold text-slate-900">Task Productivity Tracker & Checklist</h2>
                        <div class="flex items-center gap-2">
                            <button @click="exportAsExcel" type="button" class="flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700">Export Excel</button>
                            <button @click="exportAsImage" type="button" class="rounded-lg bg-white border border-slate-200 px-2 py-1.5 text-xs font-semibold text-slate-700">Image</button>
                            <button @click="printOrPdf" type="button" class="rounded-lg bg-[#0E84D8] px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-[#1FA8F0]">Print</button>
                            <button @click="showTodayModal = false" class="text-slate-400 hover:text-slate-600">✕</button>
                        </div>
                    </div>

                    <div id="todays-tasks-printable-area" class="flex-1 overflow-y-auto p-6 space-y-6 bg-white">
                        <div class="grid grid-cols-3 gap-3">
                            <div class="rounded-xl border border-slate-200 bg-[#F3F5F7] p-3">
                                <div class="flex justify-between text-[10px] font-bold text-[#0E84D8]"><span>DAILY</span><span>{{ dailyPercentage }}%</span></div>
                                <div class="text-sm font-extrabold text-slate-900 mt-1">{{ dailyCompleted }}/{{ dailyTasks.length }}</div>
                                <div class="mt-2 h-1.5 w-full bg-slate-200 rounded-full overflow-hidden"><div class="h-full bg-[#0E84D8]" :style="{ width: `${dailyPercentage}%` }"></div></div>
                            </div>
                            <div class="rounded-xl border border-slate-200 bg-[#F3F5F7] p-3">
                                <div class="flex justify-between text-[10px] font-bold text-[#1FA8F0]"><span>WEEKLY</span><span>{{ weeklyPercentage }}%</span></div>
                                <div class="text-sm font-extrabold text-slate-900 mt-1">{{ weeklyCompleted }}/{{ weeklyTasks.length }}</div>
                                <div class="mt-2 h-1.5 w-full bg-slate-200 rounded-full overflow-hidden"><div class="h-full bg-[#1FA8F0]" :style="{ width: `${weeklyPercentage}%` }"></div></div>
                            </div>
                            <div class="rounded-xl border border-slate-200 bg-[#F3F5F7] p-3">
                                <div class="flex justify-between text-[10px] font-bold text-[#58C8F4]"><span>MONTHLY</span><span>{{ monthlyPercentage }}%</span></div>
                                <div class="text-sm font-extrabold text-slate-900 mt-1">{{ monthlyCompleted }}/{{ monthlyTasks.length }}</div>
                                <div class="mt-2 h-1.5 w-full bg-slate-200 rounded-full overflow-hidden"><div class="h-full bg-[#58C8F4]" :style="{ width: `${monthlyPercentage}%` }"></div></div>
                            </div>
                        </div>

                        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 border-b border-slate-200 pb-3">
                            <div class="flex gap-2">
                                <button @click="activeChecklistTab = 'daily'" :class="['rounded-lg px-3.5 py-1.5 text-xs font-semibold', activeChecklistTab === 'daily' ? 'bg-[#0E84D8] text-white' : 'bg-white text-slate-600 border']">Daily</button>
                                <button @click="activeChecklistTab = 'weekly'" :class="['rounded-lg px-3.5 py-1.5 text-xs font-semibold', activeChecklistTab === 'weekly' ? 'bg-[#0E84D8] text-white' : 'bg-white text-slate-600 border']">Weekly</button>
                                <button @click="activeChecklistTab = 'monthly'" :class="['rounded-lg px-3.5 py-1.5 text-xs font-semibold', activeChecklistTab === 'monthly' ? 'bg-[#0E84D8] text-white' : 'bg-white text-slate-600 border']">Monthly</button>
                            </div>
                            <div class="flex items-center gap-2 w-full sm:w-auto">
                                <span class="text-xs font-medium text-slate-500 shrink-0">Filter User/Admin:</span>
                                <select v-model="selectedAssigneeFilter" class="rounded-lg border border-slate-300 py-1.5 pl-3 pr-8 text-xs font-semibold text-slate-700 bg-white focus:border-[#0E84D8] focus:ring-1 focus:ring-[#0E84D8] w-full sm:w-auto">
                                    <option value="all">All Users & Admins</option>
                                    <option v-for="assignee in uniqueAssignees" :key="assignee" :value="assignee">{{ assignee }}</option>
                                </select>
                            </div>
                        </div>

                        <div class="space-y-4">
                            <div v-for="(tasks, assigneeName) in groupedTasksByAssignee" :key="assigneeName" class="rounded-xl border border-[#58C8F4]/30 bg-[#0E84D8]/5 p-4 shadow-2xs">
                                <div class="flex items-center justify-between border-b border-[#58C8F4]/20 pb-2 mb-3">
                                    <h3 class="text-xs font-bold uppercase text-[#0E84D8] flex items-center gap-2">
                                        <span class="flex h-6 w-6 items-center justify-center rounded-full bg-[#0E84D8] text-white font-bold text-[10px]">
                                            {{ String(assigneeName).charAt(0).toUpperCase() }}
                                        </span>
                                        {{ assigneeName }}
                                    </h3>
                                    <span class="rounded-full bg-[#0E84D8]/15 px-2.5 py-0.5 text-[10px] font-bold text-[#0E84D8]">
                                        {{ tasks.length }} task(s)
                                    </span>
                                </div>
                                <div class="space-y-3">
                                    <div v-for="task in tasks" :key="task.id" class="flex items-start gap-3 rounded-xl border border-slate-200 bg-white p-3.5 shadow-xs">
                                        <input type="checkbox" :checked="task.status === 'completed'" disabled class="mt-1 h-4 w-4 text-[#0E84D8]" />
                                        <div class="flex-1 space-y-1.5">
                                            <div class="flex justify-between items-start">
                                                <h4 class="text-sm font-bold text-slate-900">{{ task.title }}</h4>
                                                <span :class="['rounded px-2 py-0.5 text-[10px] font-bold uppercase', task.status === 'completed' ? 'bg-emerald-100 text-emerald-700' : 'bg-[#1FA8F0]/15 text-[#0E84D8]']">
                                                    {{ task.status.replace('_', ' ') }}
                                                </span>
                                            </div>
                                            <p v-if="task.description" class="text-xs text-slate-500">{{ task.description }}</p>
                                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 pt-2 border-t border-slate-100 text-[11px] text-slate-600">
                                                <div><span class="font-semibold text-slate-400">Created:</span> {{ task.created_at ? task.created_at.replace('T', ' ').split('.')[0] : 'N/A' }}</div>
                                                <div><span class="font-semibold text-slate-400">Due:</span> {{ task.due_date || 'No due date' }}</div>
                                                <div><span class="font-semibold text-slate-400">Completed:</span> {{ task.completed_at ? task.completed_at.replace('T', ' ').split('.')[0] : 'Pending' }}</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div v-if="Object.keys(groupedTasksByAssignee).length === 0" class="text-center text-slate-400 py-8 text-xs">
                                No tasks found matching the selected filter.
                            </div>
                        </div>
                    </div>

                    <div class="border-t border-slate-200 px-6 py-4 bg-[#F3F5F7] flex justify-end">
                        <button @click="showTodayModal = false" class="rounded-lg bg-[#0E84D8] px-4 py-2 text-sm font-semibold text-white hover:bg-[#1FA8F0]">Close</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Full Month Calendar Modal -->
        <div v-if="showCalendarModal" @click="showCalendarModal = false" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div @click.stop class="bg-white rounded-2xl shadow-2xl w-full max-w-5xl overflow-hidden flex flex-col max-h-[90vh]">
                <div class="flex items-center justify-between px-6 py-4 bg-gradient-to-r from-[#0E84D8]/10 to-[#58C8F4]/10 border-b border-slate-200">
                    <h2 class="text-lg font-bold text-slate-900">Monthly Calendar & Task Schedule</h2>
                    <button @click="showCalendarModal = false" class="text-slate-400 hover:text-slate-600 font-bold">✕</button>
                </div>
                <div class="p-6 overflow-y-auto flex-1 grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div class="md:col-span-2 flex flex-col">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-base font-bold text-slate-800">{{ modalMonthYear }}</h3>
                            <div class="flex gap-1">
                                <button @click="prevModalMonth" class="px-3 py-1 border rounded text-xs font-semibold hover:bg-slate-100">Prev</button>
                                <button @click="nextModalMonth" class="px-3 py-1 border rounded text-xs font-semibold hover:bg-slate-100">Next</button>
                            </div>
                        </div>
                        <div class="grid grid-cols-7 gap-2 flex-1">
                            <div
                                v-for="(item, index) in modalCalendarDays"
                                :key="index"
                                @click="selectedDateStr = item.dateString"
                                :class="[
                                    'min-h-[85px] p-2 rounded-xl border cursor-pointer transition flex flex-col justify-between',
                                    selectedDateStr === item.dateString ? 'border-[#0E84D8] bg-[#0E84D8]/5 shadow-xs ring-1 ring-[#0E84D8]' : 'border-slate-200 hover:bg-slate-50'
                                ]"
                            >
                                <div class="flex justify-between items-center">
                                    <span :class="['text-xs font-bold', item.isCurrentMonth ? 'text-slate-800' : 'text-slate-300']">{{ item.day }}</span>
                                    <span v-if="getTasksForDate(item.dateString).length > 0" class="h-2 w-2 rounded-full bg-[#0E84D8]"></span>
                                </div>
                                <div class="text-[10px] text-slate-500 truncate">
                                    <span v-if="getTasksForDate(item.dateString).length > 0" class="font-semibold text-[#0E84D8]">
                                        {{ getTasksForDate(item.dateString).length }} task(s)
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-[#F3F5F7] p-4 flex flex-col">
                        <h3 class="text-sm font-bold text-slate-900 border-b border-slate-200 pb-2 mb-3 flex items-center justify-between">
                            <span>Tasks for {{ selectedDateStr }}</span>
                            <span class="rounded-full bg-[#0E84D8] px-2 py-0.5 text-[10px] text-white">{{ selectedDateTasks.length }}</span>
                        </h3>
                        <div class="flex-1 overflow-y-auto space-y-2.5 pr-1">
                            <div v-for="task in selectedDateTasks" :key="task.id" class="rounded-xl bg-white border border-slate-200 p-3 shadow-2xs space-y-1">
                                <div class="flex items-start justify-between gap-2">
                                    <h4 class="text-xs font-bold text-slate-900">{{ task.title }}</h4>
                                    <span :class="['rounded px-1.5 py-0.5 text-[9px] font-bold uppercase shrink-0', task.status === 'completed' ? 'bg-emerald-100 text-emerald-700' : task.status === 'in_progress' ? 'bg-[#1FA8F0]/15 text-[#0E84D8]' : 'bg-amber-100 text-amber-700']">
                                        {{ task.status.replace('_', ' ') }}
                                    </span>
                                </div>
                                <p v-if="task.description" class="text-[11px] text-slate-500 line-clamp-2">{{ task.description }}</p>
                                <div class="flex justify-between items-center text-[10px] text-slate-400 pt-1 border-t border-slate-100">
                                    <span>Assignee: {{ task.assigned_to || 'Unassigned' }}</span>
                                    <span class="uppercase font-semibold text-[#0E84D8]">{{ task.task_type || 'daily' }}</span>
                                </div>
                            </div>
                            <div v-if="selectedDateTasks.length === 0" class="flex flex-col items-center justify-center h-48 text-center text-slate-400 text-xs">
                                No tasks scheduled for this date.
                            </div>
                        </div>
                    </div>
                </div>
                <div class="border-t border-slate-200 px-6 py-4 bg-[#F3F5F7] flex justify-end">
                    <button @click="showCalendarModal = false" class="rounded-lg bg-[#0E84D8] px-4 py-2 text-sm font-semibold text-white hover:bg-[#1FA8F0]">Close</button>
                </div>
            </div>
        </div>
    </div>
</template>