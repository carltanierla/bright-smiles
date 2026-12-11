<script setup lang="ts">
import { ref, computed, watch, onMounted, onUnmounted } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Components/AdminLayout.vue';

interface StaffMember {
    id: number;
    name: string;
    role: string;
    avatar_initials: string;
    pin?: string;
    status: 'clocked_in' | 'on_break' | 'clocked_out';
    clock_in_time?: string | null;
    break_start_time?: string | null;
    total_hours_today?: string;
}

interface TimeLog {
    id: number;
    staff_id: number;
    staff_name: string;
    role: string;
    date: string;
    time_in: string;
    break_duration: string;
    time_out: string | null;
    total_hours: string;
    status: 'On Time' | 'Late' | 'Active' | 'Completed' | 'Leave';
    notes?: string;
}

interface LeaveApplicationItem {
    id: number;
    admin_id: number;
    leave_type: string;
    start_date: string;
    end_date: string;
    start_time?: string | null;
    end_time?: string | null;
    total_days: number;
    total_hours?: number;
    is_half_day: boolean;
    reason: string;
    attachment_path?: string;
    status: 'pending' | 'approved' | 'rejected';
    admin_remarks?: string;
    staff?: { id: number; name: string; email: string; role: string };
    reviewer?: { id: number; name: string };
    created_at: string;
}

interface TimesheetEntryRow {
    id: number;
    date: string;
    clock_in: string;
    break_out: string;
    break_in: string;
    clock_out: string;
    total_hours: number;
}

interface TimesheetRecord {
    id: number;
    admin_id: number;
    role: 'user' | 'admin' | 'superadmin' | string;
    employee_name: string;
    payroll_period_start: string;
    payroll_period_end: string;
    payroll_date: string;
    bank_name: string;
    account_number: string;
    hourly_rate: number;
    position: string;
    logged_hours?: number;
    total_hours_worked: number;
    regular_pay?: number;
    overtime_hours: number;
    overtime_pay?: number;
    gross_pay: number;
    bonus: number;
    deductions: number;
    net_pay: number;
    prepared_by: string;
    approved_by: string;
    entries: TimesheetEntryRow[];
}

interface CurrentUserInfo {
    id: number;
    name: string;
    role: 'user' | 'admin' | 'superadmin' | string;
}

const props = withDefaults(
    defineProps<{
        currentUser?: CurrentUserInfo;
        staffAccounts?: { id: number; name: string; email: string; role: string }[];
        staffList?: StaffMember[];
        timeLogs?: TimeLog[];
        leaveApplications?: LeaveApplicationItem[];
        timesheets?: TimesheetRecord[];
    }>(),
    {
        currentUser: () => ({ id: 1, name: 'Dr. Benjamin Tai', role: 'superadmin' }),
        staffAccounts: () => [],
        staffList: () => [
            { id: 1, name: 'Dr. Benjamin Tai', role: 'superadmin', avatar_initials: 'BT', status: 'clocked_in', clock_in_time: '08:22 AM', total_hours_today: '04h 18m' },
            { id: 2, name: 'Sarah Jenkins', role: 'user', avatar_initials: 'SJ', status: 'clocked_in', clock_in_time: '08:28 AM', total_hours_today: '04h 12m' },
            { id: 3, name: 'Chloe Miller', role: 'admin', avatar_initials: 'CM', status: 'on_break', clock_in_time: '08:30 AM', break_start_time: '12:15 PM', total_hours_today: '03h 45m' },
            { id: 4, name: 'Liam O’Connor', role: 'user', avatar_initials: 'LO', status: 'clocked_out', clock_in_time: null, total_hours_today: '00h 00m' },
        ],
        timeLogs: () => [],
        leaveApplications: () => [],
        timesheets: () => [],
    }
);

const activeTab = ref<'attendance' | 'leave' | 'timesheet'>('attendance');

// Role helper: only admin / superadmin can view floor status, hourly rates, and create payroll timesheets
const isPrivileged = computed(() => ['admin', 'superadmin'].includes(props.currentUser.role));

const buildStaffRoster = (): StaffMember[] => {
    const statusMap = new Map<number, StaffMember>();
    for (const s of props.staffList) {
        statusMap.set(s.id, { ...s });
    }

    if (props.staffAccounts && props.staffAccounts.length > 0) {
        return props.staffAccounts.map(acc => {
            const existing = statusMap.get(acc.id);
            const initials = acc.name
                .split(' ')
                .filter(Boolean)
                .map(p => p[0]?.toUpperCase())
                .slice(0, 2)
                .join('') || 'ST';

            return {
                id: acc.id,
                name: acc.name,
                role: acc.role,
                avatar_initials: existing?.avatar_initials || initials,
                status: existing?.status || 'clocked_out',
                clock_in_time: existing?.clock_in_time ?? null,
                break_start_time: existing?.break_start_time ?? null,
                total_hours_today: existing?.total_hours_today || '00h 00m',
            };
        });
    }

    return [...props.staffList];
};

const localStaff = ref<StaffMember[]>(buildStaffRoster());
const localLogs = ref<TimeLog[]>([...props.timeLogs]);

watch(
    () => [props.staffAccounts, props.staffList, props.timeLogs],
    () => {
        localStaff.value = buildStaffRoster();
        localLogs.value = [...props.timeLogs];
    },
    { deep: true }
);

const currentUserStaff = computed<StaffMember>(() => {
    const found = localStaff.value.find(s => s.id === props.currentUser.id);
    if (found) return found;

    const initials = props.currentUser.name
        .split(' ')
        .filter(Boolean)
        .map(p => p[0]?.toUpperCase())
        .slice(0, 2)
        .join('') || 'ME';

    return {
        id: props.currentUser.id,
        name: props.currentUser.name,
        role: props.currentUser.role,
        avatar_initials: initials,
        status: 'clocked_out',
        clock_in_time: null,
        total_hours_today: '00h 00m',
    };
});

const selectedTimesheetStaffId = ref<number | 'all'>('all');

const visibleTimesheets = computed(() => {
    if (!isPrivileged.value) {
        return props.timesheets.filter(t => t.admin_id === props.currentUser.id);
    }
    if (selectedTimesheetStaffId.value !== 'all') {
        return props.timesheets.filter(t => t.admin_id === selectedTimesheetStaffId.value);
    }
    return props.timesheets;
});

const totalPayrollGross = computed(() =>
    visibleTimesheets.value.reduce((sum, s) => sum + (Number(s.gross_pay) || 0), 0)
);

const totalPayrollNet = computed(() =>
    visibleTimesheets.value.reduce((sum, s) => sum + (Number(s.net_pay) || 0), 0)
);

// Live Clock
const now = ref(new Date());
let timerInterval: ReturnType<typeof setInterval> | null = null;

onMounted(() => {
    timerInterval = setInterval(() => {
        now.value = new Date();
    }, 1000);
});

onUnmounted(() => {
    if (timerInterval) clearInterval(timerInterval);
});

const formattedTime = computed(() => {
    return now.value.toLocaleTimeString('en-AU', {
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: true,
    });
});

const formattedDate = computed(() => {
    return now.value.toLocaleDateString('en-AU', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
});

const shiftNote = ref('');
const searchQuery = ref('');
const statusFilter = ref<'all' | 'clocked_in' | 'on_break' | 'clocked_out'>('all');
const toastMessage = ref<string | null>(null);

const triggerToast = (msg: string) => {
    toastMessage.value = msg;
    setTimeout(() => {
        toastMessage.value = null;
    }, 3500);
};

const checkIfLate = (dateObj: Date): 'On Time' | 'Late' => {
    const hours = dateObj.getHours();
    const minutes = dateObj.getMinutes();
    if (hours > 8 || (hours === 8 && minutes > 35)) {
        return 'Late';
    }
    return 'On Time';
};

const handleClockAction = (action: 'in' | 'break_start' | 'break_end' | 'out') => {
    const staff = currentUserStaff.value;
    if (!staff) return;

    const currentTimeStr = now.value.toLocaleTimeString('en-US', {
        hour: '2-digit',
        minute: '2-digit',
        hour12: true,
    });
    const todayStr = now.value.toISOString().split('T')[0];

    if (action === 'in') {
        staff.status = 'clocked_in';
        staff.clock_in_time = currentTimeStr;
        const punctuality = checkIfLate(now.value);

        localLogs.value.unshift({
            id: Date.now(),
            staff_id: staff.id,
            staff_name: staff.name,
            role: staff.role,
            date: todayStr,
            time_in: currentTimeStr,
            break_duration: '0m',
            time_out: null,
            total_hours: 'Active Shift',
            status: punctuality,
            notes: shiftNote.value || undefined,
        });

        triggerToast(`${staff.name} clocked IN at ${currentTimeStr}`);
    } else if (action === 'break_start') {
        staff.status = 'on_break';
        staff.break_start_time = currentTimeStr;
        triggerToast(`${staff.name} started a break at ${currentTimeStr}`);
    } else if (action === 'break_end') {
        staff.status = 'clocked_in';
        staff.break_start_time = null;
        triggerToast(`${staff.name} returned from break at ${currentTimeStr}`);
    } else if (action === 'out') {
        staff.status = 'clocked_out';
        const openLog = localLogs.value.find(l => l.staff_id === staff.id && !l.time_out);
        if (openLog) {
            openLog.time_out = currentTimeStr;
            openLog.total_hours = staff.total_hours_today || '08h 30m';
            openLog.status = 'Completed';
            if (shiftNote.value) openLog.notes = shiftNote.value;
        }
        staff.clock_in_time = null;
        triggerToast(`${staff.name} clocked OUT at ${currentTimeStr}`);
    }

    router.post('/admin/time-clock/punch', {
        action,
        notes: shiftNote.value || undefined,
    }, {
        preserveScroll: true,
    });

    shiftNote.value = '';
};

const activeStaffCount = computed(() => localStaff.value.filter(s => s.status === 'clocked_in').length);
const onBreakCount = computed(() => localStaff.value.filter(s => s.status === 'on_break').length);
const clockedOutCount = computed(() => localStaff.value.filter(s => s.status === 'clocked_out').length);

const filteredFloorStaff = computed(() => {
    if (statusFilter.value === 'all') return localStaff.value;
    return localStaff.value.filter(s => s.status === statusFilter.value);
});

const filteredLogs = computed(() => {
    return localLogs.value.filter(log => {
        const matchesSearch =
            log.staff_name.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
            log.role.toLowerCase().includes(searchQuery.value.toLowerCase());
        if (!matchesSearch) return false;
        if (statusFilter.value === 'all') return true;
        const staffObj = localStaff.value.find(s => s.id === log.staff_id);
        return staffObj?.status === statusFilter.value;
    });
});

const exportTimesheetCsv = () => {
    const headers = ['Staff Name', 'Role', 'Date', 'Time In', 'Break', 'Time Out', 'Total Hours', 'Punctuality', 'Notes'];
    const rows = filteredLogs.value.map(l => [
        `"${l.staff_name}"`,
        `"${l.role}"`,
        l.date,
        l.time_in,
        l.break_duration,
        l.time_out || 'Active',
        l.total_hours,
        l.status,
        `"${l.notes || ''}"`,
    ]);
    const csvContent = 'data:text/csv;charset=utf-8,' + [headers.join(','), ...rows.map(e => e.join(','))].join('\n');
    const link = document.createElement('a');
    link.setAttribute('href', encodeURI(csvContent));
    link.setAttribute('download', `BrightSmiles-Timesheet-${now.value.toISOString().split('T')[0]}.csv`);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
};

// --- Leave Application Form Handling (Hourly Based) ---
const showLeaveModal = ref(false);
const leaveForm = useForm({
    leave_type: 'Vacation Leave',
    start_date: new Date().toISOString().split('T')[0],
    end_date: new Date().toISOString().split('T')[0],
    start_time: '09:00',
    end_time: '13:00',
    is_half_day: false,
    reason: '',
    attachment: null as File | null,
});

const computedLeaveHours = computed(() => {
    if (!leaveForm.start_date || !leaveForm.end_date || !leaveForm.start_time || !leaveForm.end_time) return 0;
    const d1 = new Date(leaveForm.start_date + 'T00:00:00');
    const d2 = new Date(leaveForm.end_date + 'T00:00:00');
    const dayDiff = Math.max(1, Math.round((d2.getTime() - d1.getTime()) / (1000 * 60 * 60 * 24)) + 1);

    const [sh, sm] = leaveForm.start_time.split(':').map(Number);
    const [eh, em] = leaveForm.end_time.split(':').map(Number);
    let startMins = sh * 60 + sm;
    let endMins = eh * 60 + em;
    if (endMins <= startMins) endMins += 24 * 60;

    const hoursPerDay = Math.max(0, (endMins - startMins) / 60);
    return Number((hoursPerDay * dayDiff).toFixed(2));
});

const submitLeaveForm = () => {
    leaveForm.post('/admin/leave-applications', {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            showLeaveModal.value = false;
            leaveForm.reset();
            triggerToast('Hourly leave application submitted successfully.');
        },
    });
};

const updateLeaveStatus = (leaveId: number, status: 'approved' | 'rejected', remarks?: string) => {
    router.patch(`/admin/leave-applications/${leaveId}/status`, {
        status,
        admin_remarks: remarks,
    }, {
        preserveScroll: true,
        onSuccess: () => triggerToast(`Leave application ${status}.`),
    });
};

const deleteLeaveApplication = (leaveId: number) => {
    if (confirm('Are you sure you want to cancel/delete this leave application?')) {
        router.delete(`/admin/leave-applications/${leaveId}`, {
            preserveScroll: true,
            onSuccess: () => triggerToast('Leave application removed.'),
        });
    }
};

// --- Payroll Timesheet Creation Form (Admin / Superadmin) ---
const showTimesheetModal = ref(false);
const todayIso = new Date().toISOString().split('T')[0];

const timesheetForm = useForm({
    admin_id: props.staffAccounts[0]?.id || props.currentUser.id,
    payroll_start: todayIso,
    payroll_end: todayIso,
    payroll_date: todayIso,
    bank_name: '',
    account_number: '',
    hourly_rate: 15.0,
    position: 'Staff',
    overtime_hours: 0,
    bonus: 0,
    deductions: 0,
    prepared_by: props.currentUser.name,
    approved_by: 'Dr. Benjamin Tai',
});

const previewLoggedHours = computed(() => {
    const start = timesheetForm.payroll_start;
    const end = timesheetForm.payroll_end;
    const empId = Number(timesheetForm.admin_id);
    if (!start || !end || !empId) return 0;

    return Number(
        localLogs.value
            .filter(l => Number(l.staff_id) === empId && l.date >= start && l.date <= end)
            .reduce((acc, l) => {
                const parsed = parseFloat(String(l.total_hours).replace('h', ''));
                return acc + (Number.isNaN(parsed) ? 0 : parsed);
            }, 0)
            .toFixed(2)
    );
});

const previewGrossPay = computed(() => {
    const rate = Number(timesheetForm.hourly_rate) || 0;
    const otHrs = Number(timesheetForm.overtime_hours) || 0;
    return Number((previewLoggedHours.value * rate + otHrs * rate * 1.5).toFixed(2));
});

const previewNetPay = computed(() => {
    const bonus = Number(timesheetForm.bonus) || 0;
    const deductions = Number(timesheetForm.deductions) || 0;
    return Number((previewGrossPay.value + bonus - deductions).toFixed(2));
});

const submitTimesheetForm = () => {
    timesheetForm.post('/admin/timesheets', {
        preserveScroll: true,
        onSuccess: () => {
            showTimesheetModal.value = false;
            timesheetForm.reset('bank_name', 'account_number', 'overtime_hours', 'bonus', 'deductions');
            triggerToast('Payroll timesheet saved to database.');
        },
    });
};

const formatCurrency = (val: number) => {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
        minimumFractionDigits: 2,
    }).format(val || 0);
};

const escapeHtml = (value: unknown) => {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
};

const printTimesheet = (sheet: TimesheetRecord) => {
    const printWindow = window.open('', '_blank', 'width=960,height=720');
    if (!printWindow) {
        triggerToast('Please allow pop-ups in your browser to print the timesheet.');
        return;
    }

    const entriesRowsHtml =
        sheet.entries && sheet.entries.length > 0
            ? sheet.entries
                  .map(entry => {
                      const isLeave = String(entry.clock_in || '').toUpperCase().includes('LEAVE');
                      return `
                          <tr>
                              <td>${escapeHtml(entry.date)}</td>
                              <td class="${isLeave ? 'leave-cell' : ''}">${escapeHtml(entry.clock_in)}</td>
                              <td>${escapeHtml(entry.break_out)}</td>
                              <td>${escapeHtml(entry.break_in)}</td>
                              <td>${escapeHtml(entry.clock_out)}</td>
                              <td class="bold">${escapeHtml(entry.total_hours)}</td>
                          </tr>
                      `;
                  })
                  .join('')
            : `
                <tr>
                    <td colspan="6" class="empty-row">No daily shift rows recorded for this payroll period.</td>
                </tr>
            `;

    const hourlyRateRowHtml = isPrivileged.value
        ? `
            <div class="pay-row">
                <span>Hourly Rate</span>
                <span class="mono bold blue">${escapeHtml(formatCurrency(sheet.hourly_rate))}</span>
            </div>
        `
        : '';

    const hourlyRateHeaderHtml = isPrivileged.value
        ? `
            <div class="info-row">
                <span class="label blue">Hourly Rate (Admin/Superadmin)</span>
                <span class="mono bold">${escapeHtml(formatCurrency(sheet.hourly_rate))}</span>
            </div>
        `
        : '';

    const overtimePayHtml =
        isPrivileged.value && sheet.overtime_pay !== undefined
            ? `<div class="ot-pay">OT Pay: ${escapeHtml(formatCurrency(sheet.overtime_pay))}</div>`
            : '';

    const html = `
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8" />
            <title>Timesheet - ${escapeHtml(sheet.employee_name)}</title>
            <style>
                * { box-sizing: border-box; }
                body {
                    font-family: Arial, Helvetica, sans-serif;
                    color: #0f172a;
                    margin: 0;
                    padding: 24px;
                    background: #ffffff;
                }
                .sheet-container {
                    max-width: 900px;
                    margin: 0 auto;
                    border: 1px solid #cbd5e1;
                    border-radius: 12px;
                    overflow: hidden;
                }
                .header-top {
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                    background: #1D6FB8;
                    color: #ffffff;
                    padding: 12px 16px;
                    border-bottom: 1px solid rgba(255, 255, 255, 0.25);
                }
                .header-top .title-group {
                    display: flex;
                    align-items: center;
                    gap: 12px;
                }
                .header-top .label {
                    font-size: 12px;
                    font-weight: 700;
                    opacity: 0.9;
                }
                .header-top .emp-name {
                    font-size: 18px;
                    font-weight: 700;
                }
                .role-badge {
                    font-size: 10px;
                    text-transform: uppercase;
                    background: rgba(255, 255, 255, 0.2);
                    padding: 2px 8px;
                    border-radius: 4px;
                    margin-left: 8px;
                }
                .rate-pill {
                    font-size: 12px;
                    font-family: monospace;
                    background: rgba(52, 211, 153, 0.2);
                    border: 1px solid rgba(167, 243, 208, 0.5);
                    padding: 4px 10px;
                    border-radius: 999px;
                }
                .period-bar {
                    display: grid;
                    grid-template-columns: repeat(5, 1fr);
                    background: #1D6FB8;
                    color: #ffffff;
                    font-size: 12px;
                    font-weight: 600;
                    padding: 8px 16px;
                    gap: 8px;
                }
                .two-col {
                    display: grid;
                    grid-template-columns: 1fr 1fr;
                    border-bottom: 1px solid #e2e8f0;
                    font-size: 12px;
                }
                .col-left {
                    border-right: 1px solid #e2e8f0;
                    padding: 14px 16px;
                    text-align: center;
                }
                .col-right {
                    padding: 14px 16px;
                    text-align: center;
                }
                .info-row {
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                    margin-bottom: 6px;
                }
                .label {
                    color: #475569;
                    font-weight: 600;
                }
                .blue {
                    color: #1D6FB8;
                    font-weight: 700;
                }
                .bold {
                    font-weight: 700;
                }
                .mono {
                    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
                }
                .pay-box {
                    background: #DCEAF7;
                    padding: 14px 16px;
                }
                .pay-row {
                    display: flex;
                    justify-content: space-between;
                    padding: 3px 0;
                    font-size: 12px;
                    font-weight: 600;
                    color: #1e293b;
                }
                .deduction {
                    color: #be123c;
                }
                .net-row {
                    border-top: 1px solid #cbd5e1;
                    margin-top: 6px;
                    padding-top: 6px;
                    font-weight: 700;
                }
                .net-val {
                    color: #047857;
                    font-weight: 800;
                }
                .ot-box {
                    display: flex;
                    flex-direction: column;
                    align-items: center;
                    justify-content: center;
                    padding: 14px 16px;
                    gap: 4px;
                }
                .ot-pay {
                    font-size: 11px;
                    font-family: monospace;
                    color: #1D6FB8;
                }
                .sign-bar {
                    display: grid;
                    grid-template-columns: 1fr 1fr 1fr;
                    padding: 12px 16px;
                    border-bottom: 1px solid #cbd5e1;
                    font-size: 12px;
                    align-items: start;
                }
                .sign-right {
                    text-align: right;
                }
                .section-banner {
                    background: #1D6FB8;
                    color: #ffffff;
                    text-align: center;
                    font-size: 12px;
                    font-weight: 700;
                    padding: 6px 12px;
                }
                table {
                    width: 100%;
                    border-collapse: collapse;
                    font-size: 12px;
                    text-align: center;
                }
                thead th {
                    background: #F3F5F7;
                    color: #334155;
                    font-weight: 700;
                    padding: 8px 10px;
                    border-bottom: 1px solid #e2e8f0;
                }
                tbody td {
                    padding: 7px 10px;
                    border-bottom: 1px solid #f1f5f9;
                    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
                    color: #334155;
                }
                .leave-cell {
                    background: #fde68a;
                    font-weight: 700;
                    color: #0f172a;
                }
                .empty-row {
                    font-family: Arial, Helvetica, sans-serif;
                    color: #94a3b8;
                    padding: 18px;
                }
                tfoot td {
                    background: #1D6FB8;
                    color: #ffffff;
                    font-weight: 700;
                    padding: 8px 12px;
                }
                .total-label {
                    text-align: right;
                    text-transform: uppercase;
                }
                @media print {
                    body { padding: 0; }
                    .sheet-container { border: none; border-radius: 0; max-width: 100%; }
                }
            </style>
        </head>
        <body>
            <div class="sheet-container">
                <div class="header-top">
                    <div class="title-group">
                        <span class="label">Employee Name:</span>
                        <span class="emp-name">
                            ${escapeHtml(sheet.employee_name)}
                            <span class="role-badge">${escapeHtml(sheet.role)}</span>
                        </span>
                    </div>
                    ${
                        isPrivileged.value
                            ? `<span class="rate-pill">Rate: ${escapeHtml(formatCurrency(sheet.hourly_rate))}/hr</span>`
                            : ''
                    }
                </div>

                <div class="period-bar">
                    <div>Payroll Period:</div>
                    <div class="mono">${escapeHtml(sheet.payroll_period_start)}</div>
                    <div class="mono">${escapeHtml(sheet.payroll_period_end)}</div>
                    <div>Payroll Date</div>
                    <div class="mono">${escapeHtml(sheet.payroll_date)}</div>
                </div>

                <div class="two-col">
                    <div class="col-left">
                        <div class="info-row">
                            <span class="label">Payment Details</span>
                            <span class="bold">${escapeHtml(sheet.bank_name)}</span>
                        </div>
                        <div class="mono">${escapeHtml(sheet.account_number)}</div>
                    </div>
                    <div class="col-right">
                        ${hourlyRateHeaderHtml}
                        <div class="blue">Position</div>
                        <div class="bold">${escapeHtml(sheet.position)}</div>
                    </div>
                </div>

                <div class="two-col">
                    <div class="pay-box">
                        <div class="pay-row">
                            <span>Total Hours Worked</span>
                            <span class="mono">${escapeHtml(sheet.total_hours_worked)} hrs</span>
                        </div>
                        ${hourlyRateRowHtml}
                        <div class="pay-row">
                            <span>Gross Pay</span>
                            <span class="mono">${escapeHtml(formatCurrency(sheet.gross_pay))}</span>
                        </div>
                        <div class="pay-row">
                            <span>Bonus</span>
                            <span class="mono">${escapeHtml(formatCurrency(sheet.bonus))}</span>
                        </div>
                        <div class="pay-row">
                            <span>Deductions</span>
                            <span class="mono deduction">-${escapeHtml(formatCurrency(sheet.deductions))}</span>
                        </div>
                        <div class="pay-row net-row">
                            <span>Net Pay</span>
                            <span class="mono net-val">${escapeHtml(formatCurrency(sheet.net_pay))}</span>
                        </div>
                    </div>
                    <div class="ot-box">
                        <span class="label">Overtime (1.5x)</span>
                        <span class="mono bold">${escapeHtml(sheet.overtime_hours)} hrs</span>
                        ${overtimePayHtml}
                    </div>
                </div>

                <div class="sign-bar">
                    <div><span class="label">Prepared By</span></div>
                    <div class="bold">${escapeHtml(sheet.prepared_by)}</div>
                    <div class="sign-right">
                        <div class="label">Approved By:</div>
                        <div class="bold" style="margin-top: 4px;">Managing Director : ${escapeHtml(sheet.approved_by)}</div>
                    </div>
                </div>

                <div class="section-banner">Time Sheets</div>

                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Clock In</th>
                            <th>Break Out</th>
                            <th>Break In</th>
                            <th>Clock Out</th>
                            <th>Total Hours</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${entriesRowsHtml}
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="4"></td>
                            <td class="total-label">Total of Hours</td>
                            <td class="mono">${escapeHtml(sheet.total_hours_worked)}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <script>
                window.onload = function () {
                    window.focus();
                    window.print();
                };
            <\/script>
        </body>
        </html>
    `;

    printWindow.document.open();
    printWindow.document.write(html);
    printWindow.document.close();
};
</script>

<template>
    <AdminLayout>
        <div class="mx-auto max-w-7xl space-y-6 pb-10">
            <!-- Toast Notification -->
            <transition
                enter-active-class="transition duration-300 ease-out"
                enter-from-class="transform -translate-y-4 opacity-0"
                enter-to-class="transform translate-y-0 opacity-100"
                leave-active-class="transition duration-200 ease-in"
                leave-from-class="opacity-100"
                leave-to-class="opacity-0"
            >
                <div
                    v-if="toastMessage"
                    class="fixed top-5 right-6 z-50 flex items-center gap-3 rounded-2xl bg-[#0E84D8] px-5 py-3.5 text-sm font-semibold text-white shadow-xl shadow-[#0E84D8]/30"
                >
                    <i class="fa-solid fa-circle-check text-[#58C8F4] text-lg"></i>
                    <span>{{ toastMessage }}</span>
                </div>
            </transition>

            <!-- Hero Brand Banner & Live Clock -->
            <div class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-[#0E84D8] via-[#1FA8F0] to-[#58C8F4] p-7 text-white shadow-lg shadow-[#0E84D8]/20">
                <div class="pointer-events-none absolute -right-12 -top-12 h-56 w-56 rounded-full border-[14px] border-white/15"></div>
                <div class="pointer-events-none absolute right-10 -bottom-16 h-44 w-44 rounded-full border-[10px] border-white/10"></div>

                <div class="relative z-10 flex flex-col justify-between gap-6 lg:flex-row lg:items-center">
                    <div class="space-y-2">
                        <div class="inline-flex items-center gap-2 rounded-full bg-white/15 px-3.5 py-1 text-xs font-semibold backdrop-blur-xs">
                            <span class="h-2 w-2 rounded-full bg-emerald-300 animate-ping"></span>
                            <span>Bright Smiles Orthodontics • Clinic Hours: 08:30 – 17:00</span>
                        </div>
                        <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">
                            Staff Attendance, Timesheets & Leave
                        </h1>
                        <p class="text-sm text-white/90 font-normal">
                            Hourly leave requests, payroll timesheet generation, and staff attendance tracking.
                        </p>
                    </div>

                    <div class="flex flex-col items-start rounded-2xl border border-white/25 bg-white/15 px-6 py-4 backdrop-blur-md lg:items-end">
                        <span class="text-xs font-semibold uppercase tracking-widest text-white/80">
                            {{ formattedDate }}
                        </span>
                        <div class="mt-1 font-mono text-3xl font-extrabold tracking-tight sm:text-4xl">
                            {{ formattedTime }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Top Navigation Tabs -->
            <div class="flex flex-wrap items-center gap-3 border-b border-slate-200 pb-3">
                <button
                    @click="activeTab = 'attendance'"
                    :class="[
                        'flex items-center gap-2.5 rounded-2xl px-5 py-3 text-xs font-bold transition shadow-xs',
                        activeTab === 'attendance'
                            ? 'bg-[#0E84D8] text-white shadow-[#0E84D8]/30'
                            : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50'
                    ]"
                >
                    <i class="fa-solid fa-clock-rotate-left text-sm"></i>
                    <span>Time-in / Time-out</span>
                </button>

                <button
                    @click="activeTab = 'leave'"
                    :class="[
                        'flex items-center gap-2.5 rounded-2xl px-5 py-3 text-xs font-bold transition shadow-xs',
                        activeTab === 'leave'
                            ? 'bg-[#0E84D8] text-white shadow-[#0E84D8]/30'
                            : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50'
                    ]"
                >
                    <i class="fa-solid fa-calendar-days text-sm"></i>
                    <span>Leave application</span>
                    <span v-if="leaveApplications.filter(l => l.status === 'pending').length > 0" class="ml-1.5 flex h-5 w-5 items-center justify-center rounded-full bg-amber-400 text-[10px] text-slate-900 font-extrabold">
                        {{ leaveApplications.filter(l => l.status === 'pending').length }}
                    </span>
                </button>

                <button
                    @click="activeTab = 'timesheet'"
                    :class="[
                        'flex items-center gap-2.5 rounded-2xl px-5 py-3 text-xs font-bold transition shadow-xs',
                        activeTab === 'timesheet'
                            ? 'bg-[#0E84D8] text-white shadow-[#0E84D8]/30'
                            : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50'
                    ]"
                >
                    <i class="fa-solid fa-file-invoice-dollar text-sm"></i>
                    <span>Timesheet & Payroll</span>
                </button>
            </div>

            <!-- TAB 1: TIME-IN / TIME-OUT ATTENDANCE TERMINAL -->
            <div v-if="activeTab === 'attendance'" class="space-y-6">
                <div v-if="isPrivileged" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="flex items-center justify-between rounded-2xl border border-slate-200/70 bg-white p-5 shadow-2xs">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">On Duty Now</p>
                            <p class="mt-1 text-2xl font-extrabold text-[#0E84D8]">{{ activeStaffCount }} <span class="text-xs font-medium text-slate-400">/ {{ localStaff.length }}</span></p>
                        </div>
                        <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-[#0E84D8]/10 text-[#0E84D8]">
                            <i class="fa-solid fa-user-check text-lg"></i>
                        </div>
                    </div>

                    <div class="flex items-center justify-between rounded-2xl border border-slate-200/70 bg-white p-5 shadow-2xs">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">On Break</p>
                            <p class="mt-1 text-2xl font-extrabold text-amber-500">{{ onBreakCount }}</p>
                        </div>
                        <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-amber-50 text-amber-500">
                            <i class="fa-solid fa-mug-hot text-lg"></i>
                        </div>
                    </div>

                    <div class="flex items-center justify-between rounded-2xl border border-slate-200/70 bg-white p-5 shadow-2xs">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Off Duty / Out</p>
                            <p class="mt-1 text-2xl font-extrabold text-slate-700">{{ clockedOutCount }}</p>
                        </div>
                        <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-500">
                            <i class="fa-solid fa-house-user text-lg"></i>
                        </div>
                    </div>

                    <div class="flex items-center justify-between rounded-2xl border border-slate-200/70 bg-white p-5 shadow-2xs">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Clinic Punctuality</p>
                            <p class="mt-1 text-2xl font-extrabold text-emerald-600">100%</p>
                        </div>
                        <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600">
                            <i class="fa-solid fa-award text-lg"></i>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                    <div
                        :class="[
                            'flex flex-col justify-between rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs',
                            isPrivileged ? 'lg:col-span-5' : 'lg:col-span-12'
                        ]"
                    >
                        <div>
                            <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                                <div>
                                    <h2 class="text-base font-bold text-slate-900">Quick Shift Punch</h2>
                                    <p class="text-xs text-slate-500">Log Time-In, break, or Time-Out for your account</p>
                                </div>
                                <span class="rounded-xl bg-[#58C8F4]/20 px-3 py-1 text-xs font-bold text-[#0E84D8]">
                                    {{ currentUser.role }}
                                </span>
                            </div>

                            <div class="mt-5 space-y-4">
                                <div class="rounded-2xl border border-[#58C8F4]/40 bg-gradient-to-br from-[#F3F5F7] to-white p-4">
                                    <div class="flex items-center gap-3.5">
                                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-[#0E84D8] to-[#1FA8F0] text-sm font-bold text-white shadow-sm">
                                            {{ currentUserStaff.avatar_initials }}
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <h3 class="truncate text-sm font-bold text-slate-900">{{ currentUserStaff.name }}</h3>
                                            <p class="truncate text-xs text-slate-500 capitalize">Role: {{ currentUserStaff.role }}</p>
                                        </div>
                                        <span
                                            :class="[
                                                'rounded-full px-3 py-1 text-[11px] font-bold uppercase',
                                                currentUserStaff.status === 'clocked_in'
                                                    ? 'bg-emerald-100 text-emerald-700'
                                                    : currentUserStaff.status === 'on_break'
                                                    ? 'bg-amber-100 text-amber-700'
                                                    : 'bg-slate-200 text-slate-600'
                                            ]"
                                        >
                                            {{ currentUserStaff.status.replace('_', ' ') }}
                                        </span>
                                    </div>

                                    <div class="mt-3 grid grid-cols-2 gap-2 border-t border-slate-200/70 pt-3 text-xs">
                                        <div>
                                            <span class="text-slate-400">Clocked In:</span>
                                            <span class="ml-1 font-bold text-slate-800">{{ currentUserStaff.clock_in_time || 'Not yet' }}</span>
                                        </div>
                                        <div class="text-right">
                                            <span class="text-slate-400">Logged Today:</span>
                                            <span class="ml-1 font-bold text-[#0E84D8]">{{ currentUserStaff.total_hours_today }}</span>
                                        </div>
                                    </div>
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-500">
                                        Shift Note (Optional)
                                    </label>
                                    <input
                                        v-model="shiftNote"
                                        type="text"
                                        placeholder="e.g., Covering afternoon sterilization..."
                                        class="w-full rounded-xl border border-slate-200 bg-[#F3F5F7] px-4 py-2.5 text-xs text-slate-700 placeholder-slate-400 transition focus:border-[#0E84D8] focus:bg-white focus:outline-none"
                                    />
                                </div>
                            </div>
                        </div>

                        <div class="mt-6 space-y-2.5">
                            <button
                                v-if="currentUserStaff.status === 'clocked_out'"
                                @click="handleClockAction('in')"
                                type="button"
                                class="flex w-full items-center justify-center gap-2 rounded-2xl bg-gradient-to-r from-[#0E84D8] to-[#1FA8F0] py-3.5 text-sm font-bold text-white shadow-lg shadow-[#0E84D8]/30 transition hover:opacity-95 active:scale-[0.99]"
                            >
                                <i class="fa-solid fa-right-to-bracket"></i>
                                <span>Time-In Now</span>
                            </button>

                            <div v-else class="grid grid-cols-2 gap-3">
                                <button
                                    v-if="currentUserStaff.status === 'clocked_in'"
                                    @click="handleClockAction('break_start')"
                                    type="button"
                                    class="flex items-center justify-center gap-2 rounded-2xl border-2 border-amber-400 bg-amber-50 py-3 text-xs font-bold text-amber-700 transition hover:bg-amber-100"
                                >
                                    <i class="fa-solid fa-mug-hot"></i>
                                    <span>Start Break</span>
                                </button>

                                <button
                                    v-if="currentUserStaff.status === 'on_break'"
                                    @click="handleClockAction('break_end')"
                                    type="button"
                                    class="flex items-center justify-center gap-2 rounded-2xl bg-[#1FA8F0] py-3 text-xs font-bold text-white shadow-md shadow-[#1FA8F0]/25 transition hover:bg-[#0E84D8]"
                                >
                                    <i class="fa-solid fa-play"></i>
                                    <span>Resume Shift</span>
                                </button>

                                <button
                                    @click="handleClockAction('out')"
                                    type="button"
                                    class="flex items-center justify-center gap-2 rounded-2xl bg-rose-600 py-3 text-xs font-bold text-white shadow-md shadow-rose-600/20 transition hover:bg-rose-700"
                                >
                                    <i class="fa-solid fa-right-from-bracket"></i>
                                    <span>Time-Out</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div v-if="isPrivileged" class="lg:col-span-7 rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs">
                        <div class="flex flex-col justify-between gap-3 border-b border-slate-100 pb-4 sm:flex-row sm:items-center">
                            <div>
                                <h2 class="text-base font-bold text-slate-900">Live Clinic Floor Status</h2>
                                <p class="text-xs text-slate-500">All staff accounts in the database ({{ filteredFloorStaff.length }})</p>
                            </div>
                            <div class="flex gap-1.5 rounded-xl bg-[#F3F5F7] p-1">
                                <button
                                    v-for="tab in (['all', 'clocked_in', 'on_break', 'clocked_out'] as const)"
                                    :key="tab"
                                    @click="statusFilter = tab"
                                    :class="[
                                        'rounded-lg px-2.5 py-1 text-[11px] font-bold capitalize transition',
                                        statusFilter === tab ? 'bg-[#0E84D8] text-white shadow-2xs' : 'text-slate-600 hover:text-slate-900'
                                    ]"
                                >
                                    {{ tab.replace('_', ' ') }}
                                </button>
                            </div>
                        </div>

                        <div class="mt-5 grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                            <div
                                v-for="member in filteredFloorStaff"
                                :key="member.id"
                                class="rounded-2xl border border-slate-200/80 bg-white p-4 transition-all duration-200 hover:border-[#58C8F4]"
                            >
                                <div class="flex items-start justify-between gap-3">
                                    <div class="flex items-center gap-3">
                                        <div class="relative">
                                            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-gradient-to-br from-[#0E84D8] to-[#58C8F4] text-xs font-bold text-white">
                                                {{ member.avatar_initials }}
                                            </div>
                                            <span
                                                :class="[
                                                    'absolute -bottom-0.5 -right-0.5 h-3.5 w-3.5 rounded-full border-2 border-white',
                                                    member.status === 'clocked_in'
                                                        ? 'bg-emerald-500'
                                                        : member.status === 'on_break'
                                                        ? 'bg-amber-400'
                                                        : 'bg-slate-300'
                                                ]"
                                            ></span>
                                        </div>
                                        <div>
                                            <h3 class="text-sm font-bold text-slate-900">{{ member.name }}</h3>
                                            <p class="text-[11px] text-slate-500 capitalize">{{ member.role }}</p>
                                        </div>
                                    </div>
                                    <span
                                        :class="[
                                            'rounded-full px-2 py-0.5 text-[10px] font-bold uppercase',
                                            member.status === 'clocked_in'
                                                ? 'bg-emerald-100 text-emerald-700'
                                                : member.status === 'on_break'
                                                ? 'bg-amber-100 text-amber-700'
                                                : 'bg-slate-100 text-slate-600'
                                        ]"
                                    >
                                        {{ member.status.replace('_', ' ') }}
                                    </span>
                                </div>

                                <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-2.5 text-[11px]">
                                    <span class="text-slate-500">
                                        In: <strong class="text-slate-800">{{ member.clock_in_time || '—' }}</strong>
                                    </span>
                                    <span class="font-bold text-[#0E84D8]">
                                        {{ member.total_hours_today }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs">
                    <div class="flex flex-col justify-between gap-4 border-b border-slate-100 pb-4 sm:flex-row sm:items-center">
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Time-In / Time-Out & Approved Leave Logs</h2>
                            <p class="text-xs text-slate-500">Real-time attendance and approved hourly leave records for payroll</p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2.5">
                            <div class="relative">
                                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i>
                                <input
                                    v-model="searchQuery"
                                    type="text"
                                    placeholder="Search staff or role..."
                                    class="rounded-xl border border-slate-200 bg-[#F3F5F7] py-2 pl-9 pr-4 text-xs font-medium text-slate-700 focus:border-[#0E84D8] focus:bg-white focus:outline-none"
                                />
                            </div>

                            <button
                                @click="exportTimesheetCsv"
                                type="button"
                                class="flex items-center gap-2 rounded-xl bg-[#0E84D8] px-4 py-2 text-xs font-bold text-white shadow-xs transition hover:bg-[#1FA8F0]"
                            >
                                <i class="fa-solid fa-file-csv"></i>
                                <span>Export Logs</span>
                            </button>
                        </div>
                    </div>

                    <div class="mt-4 overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="border-b border-slate-200 bg-[#F3F5F7]/70 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                    <th class="rounded-tl-xl py-3 px-4">Staff Member</th>
                                    <th class="py-3 px-4">Date</th>
                                    <th class="py-3 px-4">Time-In</th>
                                    <th class="py-3 px-4">Break</th>
                                    <th class="py-3 px-4">Time-Out</th>
                                    <th class="py-3 px-4">Duration</th>
                                    <th class="py-3 px-4">Status</th>
                                    <th class="rounded-tr-xl py-3 px-4">Notes</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-xs">
                                <tr v-for="log in filteredLogs" :key="log.id" class="transition hover:bg-[#0E84D8]/[0.03]">
                                    <td class="py-3.5 px-4">
                                        <div class="font-bold text-slate-900">{{ log.staff_name }}</div>
                                        <div class="text-[11px] text-slate-400 capitalize">{{ log.role }}</div>
                                    </td>
                                    <td class="py-3.5 px-4 font-medium text-slate-600">{{ log.date }}</td>
                                    <td class="py-3.5 px-4 font-bold text-[#0E84D8]">{{ log.time_in }}</td>
                                    <td class="py-3.5 px-4 text-slate-600">{{ log.break_duration }}</td>
                                    <td class="py-3.5 px-4 font-semibold text-slate-700">
                                        <span v-if="log.time_out">{{ log.time_out }}</span>
                                        <span v-else class="inline-flex items-center gap-1.5 text-emerald-600 font-bold">
                                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                            On Shift
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 font-bold text-slate-800">{{ log.total_hours }}</td>
                                    <td class="py-3.5 px-4">
                                        <span
                                            :class="[
                                                'rounded-lg px-2.5 py-1 text-[10px] font-bold uppercase',
                                                log.status === 'On Time'
                                                    ? 'bg-emerald-100 text-emerald-700'
                                                    : log.status === 'Late'
                                                    ? 'bg-rose-100 text-rose-700'
                                                    : log.status === 'Leave'
                                                    ? 'bg-amber-100 text-amber-800'
                                                    : 'bg-[#1FA8F0]/15 text-[#0E84D8]'
                                            ]"
                                        >
                                            {{ log.status }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 text-slate-500 max-w-xs truncate">{{ log.notes || '—' }}</td>
                                </tr>
                                <tr v-if="filteredLogs.length === 0">
                                    <td colspan="8" class="py-8 text-center text-slate-400">
                                        No attendance records match your filter.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- TAB 2: HOURLY LEAVE APPLICATION MANAGEMENT -->
            <div v-if="activeTab === 'leave'" class="space-y-6">
                <div class="flex flex-col justify-between gap-4 rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs sm:flex-row sm:items-center">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Hourly Staff Leave Applications</h2>
                        <p class="text-xs text-slate-500">Submit hourly leave requests (start & end hours) or approve/reject staff requests</p>
                    </div>
                    <button
                        @click="showLeaveModal = true"
                        type="button"
                        class="flex items-center gap-2 rounded-2xl bg-gradient-to-r from-[#0E84D8] to-[#1FA8F0] px-5 py-3 text-xs font-bold text-white shadow-md shadow-[#0E84D8]/30 transition hover:opacity-95"
                    >
                        <i class="fa-solid fa-plus"></i>
                        <span>Apply for Hourly Leave</span>
                    </button>
                </div>

                <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="border-b border-slate-200 bg-[#F3F5F7]/70 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                    <th class="rounded-tl-xl py-3 px-4">Staff Member</th>
                                    <th class="py-3 px-4">Leave Type</th>
                                    <th class="py-3 px-4">Dates & Hours</th>
                                    <th class="py-3 px-4">Total Hours / Days</th>
                                    <th class="py-3 px-4">Reason</th>
                                    <th class="py-3 px-4">Status</th>
                                    <th class="rounded-tr-xl py-3 px-4 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-xs">
                                <tr v-for="leave in leaveApplications" :key="leave.id" class="transition hover:bg-[#0E84D8]/[0.03]">
                                    <td class="py-3.5 px-4 font-bold text-slate-900">
                                        {{ leave.staff?.name || 'Staff Member' }}
                                        <div class="text-[11px] text-slate-400 font-normal capitalize">{{ leave.staff?.role }}</div>
                                    </td>
                                    <td class="py-3.5 px-4 font-semibold text-[#0E84D8]">{{ leave.leave_type }}</td>
                                    <td class="py-3.5 px-4 font-medium text-slate-600">
                                        <div>{{ leave.start_date }} <span class="text-slate-400">to</span> {{ leave.end_date }}</div>
                                        <div class="font-mono text-[11px] font-bold text-[#0E84D8]">
                                            {{ leave.start_time || '08:30' }} – {{ leave.end_time || '17:00' }}
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4 text-slate-700">
                                        <span class="font-bold text-slate-900">{{ leave.total_hours ?? (leave.total_days * 8) }} hrs</span>
                                        <span class="block text-[10px] text-slate-400">({{ leave.total_days }} {{ leave.total_days === 1 ? 'day' : 'days' }})</span>
                                    </td>
                                    <td class="py-3.5 px-4 text-slate-500 max-w-xs truncate" :title="leave.reason">
                                        {{ leave.reason }}
                                        <a v-if="leave.attachment_path" :href="`/storage/${leave.attachment_path}`" target="_blank" class="ml-2 text-[#0E84D8] underline font-bold">
                                            [Attachment]
                                        </a>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <span
                                            :class="[
                                                'rounded-lg px-2.5 py-1 text-[10px] font-bold uppercase',
                                                leave.status === 'approved'
                                                    ? 'bg-emerald-100 text-emerald-700'
                                                    : leave.status === 'rejected'
                                                    ? 'bg-rose-100 text-rose-700'
                                                    : 'bg-amber-100 text-amber-700'
                                            ]"
                                        >
                                            {{ leave.status }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 text-right">
                                        <div class="inline-flex items-center gap-2">
                                            <template v-if="leave.status === 'pending' && isPrivileged">
                                                <button
                                                    @click="updateLeaveStatus(leave.id, 'approved')"
                                                    title="Approve"
                                                    class="rounded-lg bg-emerald-50 px-2.5 py-1.5 text-emerald-600 font-bold transition hover:bg-emerald-100"
                                                >
                                                    <i class="fa-solid fa-check"></i>
                                                </button>
                                                <button
                                                    @click="updateLeaveStatus(leave.id, 'rejected')"
                                                    title="Reject"
                                                    class="rounded-lg bg-rose-50 px-2.5 py-1.5 text-rose-600 font-bold transition hover:bg-rose-100"
                                                >
                                                    <i class="fa-solid fa-xmark"></i>
                                                </button>
                                            </template>
                                            <button
                                                @click="deleteLeaveApplication(leave.id)"
                                                title="Cancel / Delete"
                                                class="rounded-lg bg-slate-100 px-2.5 py-1.5 text-slate-500 font-bold transition hover:bg-slate-200"
                                            >
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <tr v-if="leaveApplications.length === 0">
                                    <td colspan="7" class="py-8 text-center text-slate-400">
                                        No leave applications recorded yet.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Submit Hourly Leave Application Modal -->
                <div v-if="showLeaveModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 backdrop-blur-xs p-4">
                    <div class="w-full max-w-lg rounded-3xl bg-white p-6 shadow-2xl">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                            <h3 class="text-base font-bold text-slate-900">New Hourly Leave Application</h3>
                            <button @click="showLeaveModal = false" class="text-slate-400 hover:text-slate-600">
                                <i class="fa-solid fa-xmark text-lg"></i>
                            </button>
                        </div>

                        <form @submit.prevent="submitLeaveForm" class="mt-4 space-y-4">
                            <div>
                                <label class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-500">Leave Type</label>
                                <select
                                    v-model="leaveForm.leave_type"
                                    class="w-full rounded-xl border border-slate-200 bg-[#F3F5F7] px-4 py-2.5 text-xs font-semibold text-slate-800 focus:border-[#0E84D8] focus:bg-white focus:outline-none"
                                >
                                    <option value="Vacation Leave">Vacation Leave</option>
                                    <option value="Sick Leave">Sick Leave</option>
                                    <option value="Emergency Leave">Emergency Leave</option>
                                    <option value="Personal Leave">Personal Leave</option>
                                    <option value="Bereavement Leave">Bereavement Leave</option>
                                    <option value="Unpaid Leave">Unpaid Leave</option>
                                </select>
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-500">Start Date</label>
                                    <input
                                        v-model="leaveForm.start_date"
                                        type="date"
                                        class="w-full rounded-xl border border-slate-200 bg-[#F3F5F7] px-4 py-2 text-xs font-medium text-slate-700 focus:border-[#0E84D8] focus:bg-white focus:outline-none"
                                    />
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-500">End Date</label>
                                    <input
                                        v-model="leaveForm.end_date"
                                        type="date"
                                        class="w-full rounded-xl border border-slate-200 bg-[#F3F5F7] px-4 py-2 text-xs font-medium text-slate-700 focus:border-[#0E84D8] focus:bg-white focus:outline-none"
                                    />
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-500">Start Hour</label>
                                    <input
                                        v-model="leaveForm.start_time"
                                        type="time"
                                        required
                                        class="w-full rounded-xl border border-slate-200 bg-[#F3F5F7] px-4 py-2 text-xs font-mono font-semibold text-slate-800 focus:border-[#0E84D8] focus:bg-white focus:outline-none"
                                    />
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-500">End Hour</label>
                                    <input
                                        v-model="leaveForm.end_time"
                                        type="time"
                                        required
                                        class="w-full rounded-xl border border-slate-200 bg-[#F3F5F7] px-4 py-2 text-xs font-mono font-semibold text-slate-800 focus:border-[#0E84D8] focus:bg-white focus:outline-none"
                                    />
                                </div>
                            </div>

                            <div class="flex items-center justify-between rounded-xl bg-[#DCEAF7]/60 px-4 py-2.5 text-xs">
                                <span class="font-semibold text-slate-700">Estimated Leave Duration:</span>
                                <span class="font-mono font-extrabold text-[#0E84D8]">
                                    {{ computedLeaveHours }} hrs ({{ (computedLeaveHours / 8).toFixed(2) }} days)
                                </span>
                            </div>

                            <div class="flex items-center gap-2">
                                <input v-model="leaveForm.is_half_day" type="checkbox" id="half_day" class="rounded border-slate-300 text-[#0E84D8] focus:ring-[#0E84D8]" />
                                <label for="half_day" class="text-xs font-semibold text-slate-700">Mark as Half-Day Leave</label>
                            </div>

                            <div>
                                <label class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-500">Reason for Leave</label>
                                <textarea
                                    v-model="leaveForm.reason"
                                    rows="3"
                                    placeholder="Please provide details..."
                                    class="w-full rounded-xl border border-slate-200 bg-[#F3F5F7] p-3 text-xs text-slate-700 focus:border-[#0E84D8] focus:bg-white focus:outline-none"
                                ></textarea>
                            </div>

                            <div>
                                <label class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-500">Attachment (Optional, PDF/Image max 5MB)</label>
                                <input
                                    type="file"
                                    @input="leaveForm.attachment = ($event.target as HTMLInputElement).files?.[0] || null"
                                    class="w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-[#0E84D8]/10 file:text-[#0E84D8] hover:file:bg-[#0E84D8]/20"
                                />
                            </div>

                            <div class="flex justify-end gap-3 pt-3 border-t border-slate-100">
                                <button
                                    type="button"
                                    @click="showLeaveModal = false"
                                    class="rounded-xl px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-100"
                                >
                                    Cancel
                                </button>
                                <button
                                    type="submit"
                                    :disabled="leaveForm.processing"
                                    class="rounded-xl bg-[#0E84D8] px-5 py-2 text-xs font-bold text-white shadow-md shadow-[#0E84D8]/30 hover:bg-[#1FA8F0] disabled:opacity-50"
                                >
                                    Submit Application
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- TAB 3: TIMESHEET & PAYROLL COMPUTATION -->
            <div v-if="activeTab === 'timesheet'" class="space-y-6">
                <!-- Admin / Superadmin Payroll Summary & Hourly Rate Overview -->
                <div v-if="isPrivileged" class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Payroll Gross Total</p>
                        <p class="mt-1 font-mono text-2xl font-extrabold text-[#0E84D8]">{{ formatCurrency(totalPayrollGross) }}</p>
                        <p class="mt-0.5 text-[11px] text-slate-500">Regular + 1.5x Overtime across visible sheets</p>
                    </div>
                    <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Payroll Net Payable</p>
                        <p class="mt-1 font-mono text-2xl font-extrabold text-emerald-600">{{ formatCurrency(totalPayrollNet) }}</p>
                        <p class="mt-0.5 text-[11px] text-slate-500">Includes bonuses minus deductions</p>
                    </div>
                    <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Hourly Rate Access</p>
                        <p class="mt-1 text-lg font-extrabold text-slate-900 capitalize">{{ currentUser.role }} View Enabled</p>
                        <p class="mt-0.5 text-[11px] text-slate-500">Hourly rates & payroll formulas visible to Admin/Superadmin</p>
                    </div>
                </div>

                <!-- Filter & Generate Timesheet Header -->
                <div class="flex flex-col justify-between gap-4 rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs sm:flex-row sm:items-center">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Employee Payroll Timesheets</h2>
                        <p class="text-xs text-slate-500">
                            <span v-if="isPrivileged">
                                Compute and review employee payroll from attendance hours, hourly rates, overtime, bonuses & deductions
                            </span>
                            <span v-else>
                                Viewing your personal timesheet records ({{ currentUser.name }})
                            </span>
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <div v-if="isPrivileged && staffAccounts.length > 0" class="flex items-center gap-2">
                            <label class="text-xs font-bold uppercase tracking-wider text-slate-500">Staff:</label>
                            <select
                                v-model="selectedTimesheetStaffId"
                                class="rounded-xl border border-slate-200 bg-[#F3F5F7] px-3.5 py-2 text-xs font-semibold text-slate-800 focus:border-[#0E84D8] focus:bg-white focus:outline-none"
                            >
                                <option value="all">All Staff (User, Admin, Superadmin)</option>
                                <option v-for="acc in staffAccounts" :key="acc.id" :value="acc.id">
                                    {{ acc.name }} ({{ acc.role }})
                                </option>
                            </select>
                        </div>

                        <button
                            v-if="isPrivileged"
                            @click="showTimesheetModal = true"
                            type="button"
                            class="flex items-center gap-2 rounded-2xl bg-gradient-to-r from-[#0E84D8] to-[#1FA8F0] px-4 py-2.5 text-xs font-bold text-white shadow-md shadow-[#0E84D8]/30 transition hover:opacity-95"
                        >
                            <i class="fa-solid fa-calculator"></i>
                            <span>Create Payroll Timesheet</span>
                        </button>
                    </div>
                </div>

                <!-- Timesheet Payroll Cards -->
                <div v-for="sheet in visibleTimesheets" :key="sheet.id" class="overflow-hidden rounded-2xl border border-slate-300 bg-white shadow-xs">
                    <div class="grid grid-cols-12 border-b border-white bg-[#1D6FB8] text-white">
                        <div class="col-span-4 border-r border-white/20 px-4 py-2.5 text-xs font-bold">
                            Employee Name:
                        </div>
                        <div class="col-span-8 flex flex-wrap items-center justify-between gap-2 px-4 py-2.5 text-base font-bold">
                            <div>
                                {{ sheet.employee_name }}
                                <span class="ml-2 rounded bg-white/20 px-2 py-0.5 text-[10px] uppercase">{{ sheet.role }}</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span v-if="isPrivileged" class="rounded-full bg-emerald-400/20 border border-emerald-200/40 px-3 py-0.5 font-mono text-xs text-emerald-100">
                                    Rate: {{ formatCurrency(sheet.hourly_rate) }}/hr
                                </span>
                                <button
                                    @click="printTimesheet(sheet)"
                                    type="button"
                                    title="Print Payroll Timesheet"
                                    class="print:hidden inline-flex items-center gap-1.5 rounded-xl bg-white/15 hover:bg-white/25 border border-white/30 px-3 py-1 text-xs font-bold text-white transition cursor-pointer"
                                >
                                    <i class="fa-solid fa-print"></i>
                                    <span>Print Timesheet</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-12 bg-[#1D6FB8] text-xs font-semibold text-white">
                        <div class="col-span-2 px-4 py-2">Payroll Period:</div>
                        <div class="col-span-3 px-4 py-2 font-mono">{{ sheet.payroll_period_start }}</div>
                        <div class="col-span-2 px-4 py-2 font-mono">{{ sheet.payroll_period_end }}</div>
                        <div class="col-span-2 px-4 py-2">Payroll Date</div>
                        <div class="col-span-3 px-4 py-2 font-mono">{{ sheet.payroll_date }}</div>
                    </div>

                    <div class="grid grid-cols-12 border-b border-slate-200 text-xs">
                        <div class="col-span-6 space-y-2 border-r border-slate-200 p-4 text-center">
                            <div class="grid grid-cols-2 items-center">
                                <span class="font-semibold text-slate-600">Payment Details</span>
                                <span class="font-semibold text-slate-800">{{ sheet.bank_name }}</span>
                            </div>
                            <div class="font-mono text-slate-800">{{ sheet.account_number }}</div>
                        </div>
                        <div class="col-span-6 space-y-2 p-4 text-center">
                            <div v-if="isPrivileged" class="grid grid-cols-2 items-center">
                                <span class="font-semibold text-[#1D6FB8]">Hourly Rate (Admin/Superadmin)</span>
                                <span class="font-mono font-bold text-slate-900">{{ formatCurrency(sheet.hourly_rate) }}</span>
                            </div>
                            <div class="font-bold text-[#1D6FB8]">Position</div>
                            <div class="font-bold text-slate-900">{{ sheet.position }}</div>
                        </div>
                    </div>

                    <div class="grid grid-cols-12 border-b border-slate-200 text-xs">
                        <div class="col-span-6 bg-[#DCEAF7] p-4">
                            <div class="grid grid-cols-2 gap-y-1.5 font-semibold text-slate-800">
                                <span>Total Hours Worked</span>
                                <span class="text-right font-mono">{{ sheet.total_hours_worked }} hrs</span>

                                <template v-if="isPrivileged">
                                    <span>Hourly Rate</span>
                                    <span class="text-right font-mono font-bold text-[#1D6FB8]">{{ formatCurrency(sheet.hourly_rate) }}</span>
                                </template>

                                <span>Gross Pay</span>
                                <span class="text-right font-mono">{{ formatCurrency(sheet.gross_pay) }}</span>

                                <span>Bonus</span>
                                <span class="text-right font-mono">{{ formatCurrency(sheet.bonus) }}</span>

                                <span>Deductions</span>
                                <span class="text-right font-mono text-rose-700">-{{ formatCurrency(sheet.deductions) }}</span>

                                <span class="border-t border-slate-300 pt-1 font-bold">Net Pay</span>
                                <span class="border-t border-slate-300 pt-1 text-right font-mono font-extrabold text-emerald-700">{{ formatCurrency(sheet.net_pay) }}</span>
                            </div>
                        </div>
                        <div class="col-span-6 flex flex-col items-center justify-center gap-1 p-4 text-center">
                            <span class="font-semibold text-slate-600">Overtime (1.5x)</span>
                            <span class="font-mono font-bold text-slate-800">{{ sheet.overtime_hours }} hrs</span>
                            <span v-if="isPrivileged && sheet.overtime_pay !== undefined" class="font-mono text-[11px] text-[#1D6FB8]">
                                OT Pay: {{ formatCurrency(sheet.overtime_pay) }}
                            </span>
                        </div>
                    </div>

                    <div class="grid grid-cols-12 border-b border-slate-300 px-4 py-3 text-xs">
                        <div class="col-span-4 font-semibold text-slate-700">Prepared By</div>
                        <div class="col-span-4 font-semibold text-slate-800">{{ sheet.prepared_by }}</div>
                        <div class="col-span-4 text-right font-semibold text-slate-700">
                            <div>Approved By:</div>
                            <div class="mt-1 font-bold text-slate-900">Managing Director : {{ sheet.approved_by }}</div>
                        </div>
                    </div>

                    <div class="bg-[#1D6FB8] py-1.5 text-center text-xs font-bold text-white">
                        Time Sheets
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse text-center text-xs">
                            <thead>
                                <tr class="border-b border-slate-200 bg-[#F3F5F7] font-bold text-slate-700">
                                    <th class="py-2 px-3">Date</th>
                                    <th class="py-2 px-3">Clock In</th>
                                    <th class="py-2 px-3">Break Out</th>
                                    <th class="py-2 px-3">Break In</th>
                                    <th class="py-2 px-3">Clock Out</th>
                                    <th class="py-2 px-3">Total Hours</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="entry in sheet.entries" :key="entry.id">
                                    <td class="py-2 px-3 font-mono text-slate-700">{{ entry.date }}</td>
                                    <td
                                        class="py-2 px-3 font-mono"
                                        :class="entry.clock_in.toUpperCase().includes('LEAVE') ? 'bg-amber-200/80 font-bold text-slate-900' : 'text-slate-700'"
                                    >
                                        {{ entry.clock_in }}
                                    </td>
                                    <td class="py-2 px-3 font-mono text-slate-600">{{ entry.break_out }}</td>
                                    <td class="py-2 px-3 font-mono text-slate-600">{{ entry.break_in }}</td>
                                    <td class="py-2 px-3 font-mono text-slate-600">{{ entry.clock_out }}</td>
                                    <td class="py-2 px-3 font-mono font-semibold text-slate-800">{{ entry.total_hours }}</td>
                                </tr>
                                <tr v-if="sheet.entries.length === 0">
                                    <td colspan="6" class="py-6 text-slate-400">
                                        No daily shift rows recorded for this payroll period.
                                    </td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="bg-[#1D6FB8] font-bold text-white">
                                    <td colspan="4" class="py-2 px-4"></td>
                                    <td class="py-2 px-4 text-right uppercase">Total of Hours</td>
                                    <td class="py-2 px-4 font-mono">{{ sheet.total_hours_worked }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <div v-if="visibleTimesheets.length === 0" class="rounded-3xl border border-slate-200/80 bg-white p-10 text-center text-xs text-slate-400">
                    No timesheet records available for your account or filter selection.
                </div>

                <!-- Create Payroll Timesheet Modal (Admin / Superadmin) -->
                <div v-if="showTimesheetModal && isPrivileged" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 backdrop-blur-xs p-4">
                    <div class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-3xl bg-white p-6 shadow-2xl">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                            <div>
                                <h3 class="text-base font-bold text-slate-900">Generate Employee Payroll Timesheet</h3>
                                <p class="text-xs text-slate-500">Computes payroll automatically from logged shift/leave hours & hourly rate</p>
                            </div>
                            <button @click="showTimesheetModal = false" class="text-slate-400 hover:text-slate-600">
                                <i class="fa-solid fa-xmark text-lg"></i>
                            </button>
                        </div>

                        <form @submit.prevent="submitTimesheetForm" class="mt-4 space-y-4 text-xs">
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label class="mb-1 block font-bold uppercase tracking-wider text-slate-500">Employee</label>
                                    <select
                                        v-model="timesheetForm.admin_id"
                                        class="w-full rounded-xl border border-slate-200 bg-[#F3F5F7] px-3.5 py-2.5 font-semibold text-slate-800 focus:border-[#0E84D8] focus:bg-white focus:outline-none"
                                    >
                                        <option v-for="acc in staffAccounts" :key="acc.id" :value="acc.id">
                                            {{ acc.name }} ({{ acc.role }})
                                        </option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1 block font-bold uppercase tracking-wider text-slate-500">Position</label>
                                    <input
                                        v-model="timesheetForm.position"
                                        type="text"
                                        placeholder="e.g., Dental Assistant / VA"
                                        class="w-full rounded-xl border border-slate-200 bg-[#F3F5F7] px-3.5 py-2.5 text-slate-800 focus:border-[#0E84D8] focus:bg-white focus:outline-none"
                                    />
                                </div>
                            </div>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                <div>
                                    <label class="mb-1 block font-bold uppercase tracking-wider text-slate-500">Period Start</label>
                                    <input
                                        v-model="timesheetForm.payroll_start"
                                        type="date"
                                        required
                                        class="w-full rounded-xl border border-slate-200 bg-[#F3F5F7] px-3.5 py-2 text-slate-800 focus:border-[#0E84D8] focus:bg-white focus:outline-none"
                                    />
                                </div>
                                <div>
                                    <label class="mb-1 block font-bold uppercase tracking-wider text-slate-500">Period End</label>
                                    <input
                                        v-model="timesheetForm.payroll_end"
                                        type="date"
                                        required
                                        class="w-full rounded-xl border border-slate-200 bg-[#F3F5F7] px-3.5 py-2 text-slate-800 focus:border-[#0E84D8] focus:bg-white focus:outline-none"
                                    />
                                </div>
                                <div>
                                    <label class="mb-1 block font-bold uppercase tracking-wider text-slate-500">Payroll Date</label>
                                    <input
                                        v-model="timesheetForm.payroll_date"
                                        type="date"
                                        required
                                        class="w-full rounded-xl border border-slate-200 bg-[#F3F5F7] px-3.5 py-2 text-slate-800 focus:border-[#0E84D8] focus:bg-white focus:outline-none"
                                    />
                                </div>
                            </div>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label class="mb-1 block font-bold uppercase tracking-wider text-slate-500">Bank Name</label>
                                    <input
                                        v-model="timesheetForm.bank_name"
                                        type="text"
                                        placeholder="e.g., BDO / GCash / Maribank"
                                        class="w-full rounded-xl border border-slate-200 bg-[#F3F5F7] px-3.5 py-2 text-slate-800 focus:border-[#0E84D8] focus:bg-white focus:outline-none"
                                    />
                                </div>
                                <div>
                                    <label class="mb-1 block font-bold uppercase tracking-wider text-slate-500">Account Number</label>
                                    <input
                                        v-model="timesheetForm.account_number"
                                        type="text"
                                        placeholder="Account number"
                                        class="w-full rounded-xl border border-slate-200 bg-[#F3F5F7] px-3.5 py-2 font-mono text-slate-800 focus:border-[#0E84D8] focus:bg-white focus:outline-none"
                                    />
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                                <div>
                                    <label class="mb-1 block font-bold uppercase tracking-wider text-[#0E84D8]">Hourly Rate ($)</label>
                                    <input
                                        v-model.number="timesheetForm.hourly_rate"
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        required
                                        class="w-full rounded-xl border border-slate-200 bg-[#F3F5F7] px-3 py-2 font-mono font-bold text-slate-900 focus:border-[#0E84D8] focus:bg-white focus:outline-none"
                                    />
                                </div>
                                <div>
                                    <label class="mb-1 block font-bold uppercase tracking-wider text-slate-500">Overtime Hrs</label>
                                    <input
                                        v-model.number="timesheetForm.overtime_hours"
                                        type="number"
                                        step="0.25"
                                        min="0"
                                        class="w-full rounded-xl border border-slate-200 bg-[#F3F5F7] px-3 py-2 font-mono text-slate-800 focus:border-[#0E84D8] focus:bg-white focus:outline-none"
                                    />
                                </div>
                                <div>
                                    <label class="mb-1 block font-bold uppercase tracking-wider text-slate-500">Bonus ($)</label>
                                    <input
                                        v-model.number="timesheetForm.bonus"
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        class="w-full rounded-xl border border-slate-200 bg-[#F3F5F7] px-3 py-2 font-mono text-slate-800 focus:border-[#0E84D8] focus:bg-white focus:outline-none"
                                    />
                                </div>
                                <div>
                                    <label class="mb-1 block font-bold uppercase tracking-wider text-slate-500">Deductions ($)</label>
                                    <input
                                        v-model.number="timesheetForm.deductions"
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        class="w-full rounded-xl border border-slate-200 bg-[#F3F5F7] px-3 py-2 font-mono text-slate-800 focus:border-[#0E84D8] focus:bg-white focus:outline-none"
                                    />
                                </div>
                            </div>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label class="mb-1 block font-bold uppercase tracking-wider text-slate-500">Prepared By</label>
                                    <input
                                        v-model="timesheetForm.prepared_by"
                                        type="text"
                                        class="w-full rounded-xl border border-slate-200 bg-[#F3F5F7] px-3.5 py-2 text-slate-800 focus:border-[#0E84D8] focus:bg-white focus:outline-none"
                                    />
                                </div>
                                <div>
                                    <label class="mb-1 block font-bold uppercase tracking-wider text-slate-500">Approved By</label>
                                    <input
                                        v-model="timesheetForm.approved_by"
                                        type="text"
                                        class="w-full rounded-xl border border-slate-200 bg-[#F3F5F7] px-3.5 py-2 text-slate-800 focus:border-[#0E84D8] focus:bg-white focus:outline-none"
                                    />
                                </div>
                            </div>

                            <!-- Live Payroll Computation Preview -->
                            <div class="rounded-2xl border border-[#1D6FB8]/25 bg-[#DCEAF7]/60 p-4">
                                <div class="mb-2 font-bold text-[#1D6FB8]">Payroll Computation Preview</div>
                                <div class="grid grid-cols-2 gap-y-1 font-semibold text-slate-800 sm:grid-cols-4">
                                    <div>Logged Hrs: <span class="font-mono">{{ previewLoggedHours }}</span></div>
                                    <div>Gross Pay: <span class="font-mono">{{ formatCurrency(previewGrossPay) }}</span></div>
                                    <div>Net Pay: <span class="font-mono font-extrabold text-emerald-700">{{ formatCurrency(previewNetPay) }}</span></div>
                                    <div>Rate: <span class="font-mono">{{ formatCurrency(timesheetForm.hourly_rate) }}/hr</span></div>
                                </div>
                            </div>

                            <div class="flex justify-end gap-3 pt-3 border-t border-slate-100">
                                <button
                                    type="button"
                                    @click="showTimesheetModal = false"
                                    class="rounded-xl px-4 py-2 font-bold text-slate-600 hover:bg-slate-100"
                                >
                                    Cancel
                                </button>
                                <button
                                    type="submit"
                                    :disabled="timesheetForm.processing"
                                    class="rounded-xl bg-[#0E84D8] px-5 py-2 font-bold text-white shadow-md shadow-[#0E84D8]/30 hover:bg-[#1FA8F0] disabled:opacity-50"
                                >
                                    Save Timesheet to Database
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>