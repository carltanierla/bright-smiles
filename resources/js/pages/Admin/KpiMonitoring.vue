<script setup lang="ts">
import { ref, computed } from 'vue';
import { router } from '@inertiajs/vue3';
import AdminLayout from '@/Components/AdminLayout.vue';

export interface LogAttachment {
    name: string;
    path?: string;
    url: string;
    mime?: string;
    size?: number;
}

export interface PerformanceLog {
    id: number;
    record_type: 'coaching' | 'ncr';
    ncr_number?: string;
    review_date: string; // YYYY-MM-DD
    staff_name: string;
    staff_code: string; // e.g., TR
    reviewer_name: string;
    reviewer_code: string; // e.g., VB
    material_guide: string;
    topic_title: string;
    performance_concerns: string;
    actionable_steps: string[];
    improvement_area: string;
    workload_balance: string;
    employee_feedback: string;
    manager_feedback: string;
    follow_up_date?: string;
    status: 'open' | 'follow_up' | 'resolved';
    severity?: 'low' | 'medium' | 'high';
    attachments?: LogAttachment[];
}

const props = withDefaults(
    defineProps<{
        logs?: PerformanceLog[];
        staffList?: { name: string; code: string; role: string }[];
    }>(),
    {
        logs: () => [],
        staffList: () => [
            { name: 'Tricia', code: 'TR', role: 'Front Desk / Reception' },
            { name: 'Sheena', code: 'SH', role: 'Treatment Coordinator' },
            { name: 'Dr. Benjamin Tai', code: 'BT', role: 'Principal Orthodontist' },
            { name: 'Practice Manager', code: 'VB', role: 'Operations & Admin' },
        ],
    }
);

// Fallback sample data modeled directly on your coaching sheet if backend prop is empty
const defaultSampleLogs: PerformanceLog[] = [
    {
        id: 1,
        record_type: 'coaching',
        review_date: '2026-07-24',
        staff_name: 'Tricia',
        staff_code: 'TR',
        reviewer_name: 'VB',
        reviewer_code: 'VB',
        material_guide: 'Telephone-Script with non-standard cases',
        topic_title: 'NON-STANDARD CASES - LOOSE RME',
        performance_concerns:
            "TR received a call from Owen McDermott's father advising that Owen had a loose appliance. Although this should have been treated as an urgent appointment, the patient was booked two weeks later instead of following the emergency appointment protocol.\nACTION: TV offered earlier schedule but dad not available so TV booked them 2 weeks.",
        actionable_steps: [
            'Double-check the urgency of every appointment request.',
            'Review the appointment type before booking.',
            'Escalate all non-standard or uncertain cases to BT or senior staff before confirming the appointment and picture should be asked as well.',
            'Document detailed notes and ensure BT is informed where appropriate.',
        ],
        improvement_area:
            'Emergency appointment was booked outside the standard protocol. Opportunity to improve by confirming urgency and escalating non-standard cases before booking and notes.',
        workload_balance:
            'Tricia reported that her workload is generally manageable. There are times when incoming calls and multiple administrative tasks become overwhelming, but support from Sheena with online forms and patient photos has helped reduce the workload.',
        employee_feedback:
            'Tricia acknowledged the error and accepted responsibility. She understands that future non-standard or urgent cases should be escalated to BT or senior staff before booking and that complete notes should always be documented.',
        manager_feedback:
            'A follow-up review will be completed in two weeks to assess whether the new processes are being consistently followed and to ensure emergency bookings are managed appropriately.',
        follow_up_date: '2026-08-07',
        status: 'resolved',
        severity: 'medium',
        attachments: [],
    },
    {
        id: 2,
        record_type: 'ncr',
        ncr_number: 'NCR-2026-002',
        review_date: '2026-08-25',
        staff_name: 'Tricia',
        staff_code: 'TR',
        reviewer_name: 'VB',
        reviewer_code: 'VB',
        material_guide: 'SMS Recall & New Patient Confirmation Protocol',
        topic_title: 'SMS REMINDER & NP APPOINTMENT CONFIRMATION',
        performance_concerns:
            'TR sent SMS reminder without verifying New Patient (NP) intake form completion prior to the 11:30 AM consultation slot, resulting in delayed chairside onboarding.',
        actionable_steps: [
            'Double-check online form submission status 24 hours prior to sending final confirmation SMS.',
            'Confirm patient medical history and consent forms are signed against the daily checklist.',
            'Flag incomplete NP forms in the morning huddle notes.',
        ],
        improvement_area:
            'Improve pre-appointment verification workflow to ensure zero delays during peak morning patient arrivals.',
        workload_balance:
            'No signs of burnout reported. Morning call volume spikes between 8:30 AM and 9:30 AM; batching SMS reminders after 10:00 AM improves focus.',
        employee_feedback:
            'I acknowledge the oversight during the morning rush and will verify online form status before sending out confirmation reminders.',
        manager_feedback:
            'Tricia has implemented the pre-check column on the daily schedule. Verified 100% compliance over the following 10 clinic days.',
        follow_up_date: '2026-09-08',
        status: 'resolved',
        severity: 'low',
        attachments: [],
    },
];

const getAttachmentUrl = (att: LogAttachment) => {
    if (att.path) {
        return `${window.location.origin}/storage/${att.path.replace(/^\/+/, '')}`;
    }
    return att.url;
};

// Local reactive state initialized from props or sample data
const localLogs = ref<PerformanceLog[]>(
    props.logs && props.logs.length > 0 ? [...props.logs] : [...defaultSampleLogs]
);

// --- Filters & View Mode ---
const viewMode = ref<'matrix' | 'cards'>('matrix');
const selectedStaffFilter = ref<string>('all');
const selectedTypeFilter = ref<'all' | 'coaching' | 'ncr'>('all');
const selectedStatusFilter = ref<'all' | 'open' | 'follow_up' | 'resolved'>('all');
const searchQuery = ref<string>('');

const uniqueStaffNames = computed(() => {
    const names = new Set<string>();
    props.staffList.forEach(s => names.add(s.name));
    localLogs.value.forEach(l => names.add(l.staff_name));
    return Array.from(names);
});

const filteredLogs = computed(() => {
    return localLogs.value
        .filter(log => {
            const matchesStaff =
                selectedStaffFilter.value === 'all' || log.staff_name === selectedStaffFilter.value;
            const matchesType =
                selectedTypeFilter.value === 'all' || log.record_type === selectedTypeFilter.value;
            const matchesStatus =
                selectedStatusFilter.value === 'all' || log.status === selectedStatusFilter.value;
            const q = searchQuery.value.trim().toLowerCase();
            const matchesSearch =
                !q ||
                log.staff_name.toLowerCase().includes(q) ||
                log.topic_title.toLowerCase().includes(q) ||
                log.performance_concerns.toLowerCase().includes(q) ||
                log.material_guide.toLowerCase().includes(q) ||
                (log.ncr_number && log.ncr_number.toLowerCase().includes(q)) ||
                (log.attachments &&
                    log.attachments.some(a => a.name.toLowerCase().includes(q)));

            return matchesStaff && matchesType && matchesStatus && matchesSearch;
        })
        .sort((a, b) => a.review_date.localeCompare(b.review_date));
});

// --- KPI Summary Metrics ---
const totalRecordsCount = computed(() => localLogs.value.length);
const coachingCount = computed(() => localLogs.value.filter(l => l.record_type === 'coaching').length);
const ncrCount = computed(() => localLogs.value.filter(l => l.record_type === 'ncr').length);
const openFollowUpsCount = computed(
    () => localLogs.value.filter(l => l.status === 'open' || l.status === 'follow_up').length
);
const resolutionRate = computed(() => {
    if (localLogs.value.length === 0) return 100;
    const resolved = localLogs.value.filter(l => l.status === 'resolved').length;
    return Math.round((resolved / localLogs.value.length) * 100);
});

// --- Helper Formatters ---
const formatDateAU = (isoDate: string) => {
    if (!isoDate) return '';
    const parts = isoDate.split('-');
    if (parts.length !== 3) return isoDate;
    return `${parts[2]}/${parts[1]}/${parts[0]}`;
};

const getStatusBadge = (status: string) => {
    switch (status) {
        case 'resolved':
            return 'bg-emerald-100 text-emerald-700 border-emerald-200';
        case 'follow_up':
            return 'bg-amber-100 text-amber-700 border-amber-200';
        default:
            return 'bg-rose-100 text-rose-700 border-rose-200';
    }
};

const getStatusLabel = (status: string) => {
    switch (status) {
        case 'resolved':
            return 'Resolved';
        case 'follow_up':
            return 'Follow-Up Scheduled';
        default:
            return 'Open Action';
    }
};

const isImageFile = (fileOrMeta: { mime?: string; name?: string; url?: string }) => {
    const mime = (fileOrMeta.mime || '').toLowerCase();
    const target = (fileOrMeta.name || fileOrMeta.url || '').toLowerCase();
    return mime.startsWith('image/') || /\.(jpg|jpeg|png|webp|gif)(\?|$)/.test(target);
};

// --- Modal State for Add / Edit Coaching Log or NCR ---
const showFormModal = ref(false);
const isEditing = ref(false);
const editingId = ref<number | null>(null);

// Optional Image / PDF Attachment State
const existingAttachments = ref<LogAttachment[]>([]);
const newAttachmentFiles = ref<File[]>([]);
const newAttachmentPreviews = ref<
    { file: File; name: string; isImage: boolean; previewUrl: string | null }[]
>([]);

const clearAttachmentBuffers = () => {
    newAttachmentPreviews.value.forEach(item => {
        if (item.previewUrl) URL.revokeObjectURL(item.previewUrl);
    });
    newAttachmentFiles.value = [];
    newAttachmentPreviews.value = [];
    existingAttachments.value = [];
};

const handleFilesSelected = (event: Event) => {
    const input = event.target as HTMLInputElement;
    if (!input.files || input.files.length === 0) return;

    const allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
    for (const file of Array.from(input.files)) {
        const ext = file.name.split('.').pop()?.toLowerCase() || '';
        if (!allowedExts.includes(ext)) {
            alert(`"${file.name}" is not supported. Please attach an image (JPG, PNG, WEBP) or PDF.`);
            continue;
        }
        newAttachmentFiles.value.push(file);
        newAttachmentPreviews.value.push({
            file,
            name: file.name,
            isImage: file.type.startsWith('image/'),
            previewUrl: file.type.startsWith('image/') ? URL.createObjectURL(file) : null,
        });
    }

    input.value = '';
};

const removeNewFile = (index: number) => {
    const item = newAttachmentPreviews.value[index];
    if (item?.previewUrl) URL.revokeObjectURL(item.previewUrl);
    newAttachmentFiles.value.splice(index, 1);
    newAttachmentPreviews.value.splice(index, 1);
};

const removeExistingAttachment = (index: number) => {
    existingAttachments.value.splice(index, 1);
};

const formState = ref<{
    record_type: 'coaching' | 'ncr';
    ncr_number: string;
    review_date: string;
    staff_name: string;
    staff_code: string;
    reviewer_name: string;
    reviewer_code: string;
    material_guide: string;
    topic_title: string;
    performance_concerns: string;
    actionable_steps: string[];
    improvement_area: string;
    workload_balance: string;
    employee_feedback: string;
    manager_feedback: string;
    follow_up_date: string;
    status: 'open' | 'follow_up' | 'resolved';
    severity: 'low' | 'medium' | 'high';
}>({
    record_type: 'coaching',
    ncr_number: '',
    review_date: new Date().toISOString().split('T')[0],
    staff_name: 'Tricia',
    staff_code: 'TR',
    reviewer_name: 'VB',
    reviewer_code: 'VB',
    material_guide: '',
    topic_title: '',
    performance_concerns: '',
    actionable_steps: [''],
    improvement_area: '',
    workload_balance: '',
    employee_feedback: '',
    manager_feedback: '',
    follow_up_date: '',
    status: 'follow_up',
    severity: 'medium',
});

const openCreateModal = (defaultType: 'coaching' | 'ncr' = 'coaching') => {
    isEditing.value = false;
    editingId.value = null;
    clearAttachmentBuffers();
    const nextNcrNum = `NCR-${new Date().getFullYear()}-${String(ncrCount.value + 1).padStart(3, '0')}`;
    formState.value = {
        record_type: defaultType,
        ncr_number: defaultType === 'ncr' ? nextNcrNum : '',
        review_date: new Date().toISOString().split('T')[0],
        staff_name: 'Tricia',
        staff_code: 'TR',
        reviewer_name: 'VB',
        reviewer_code: 'VB',
        material_guide: '',
        topic_title: '',
        performance_concerns: '',
        actionable_steps: [''],
        improvement_area: '',
        workload_balance: '',
        employee_feedback: '',
        manager_feedback: '',
        follow_up_date: '',
        status: 'follow_up',
        severity: 'medium',
    };
    showFormModal.value = true;
};

const openEditModal = (log: PerformanceLog) => {
    isEditing.value = true;
    editingId.value = log.id;
    clearAttachmentBuffers();
    existingAttachments.value = log.attachments ? [...log.attachments] : [];
    formState.value = {
        record_type: log.record_type,
        ncr_number: log.ncr_number || '',
        review_date: log.review_date,
        staff_name: log.staff_name,
        staff_code: log.staff_code,
        reviewer_name: log.reviewer_name,
        reviewer_code: log.reviewer_code,
        material_guide: log.material_guide,
        topic_title: log.topic_title,
        performance_concerns: log.performance_concerns,
        actionable_steps: log.actionable_steps.length ? [...log.actionable_steps] : [''],
        improvement_area: log.improvement_area,
        workload_balance: log.workload_balance,
        employee_feedback: log.employee_feedback,
        manager_feedback: log.manager_feedback,
        follow_up_date: log.follow_up_date || '',
        status: log.status,
        severity: log.severity || 'medium',
    };
    showFormModal.value = true;
};

const handleStaffSelectChange = () => {
    const found = props.staffList.find(s => s.name === formState.value.staff_name);
    if (found) {
        formState.value.staff_code = found.code;
    } else if (formState.value.staff_name.length >= 2) {
        formState.value.staff_code = formState.value.staff_name.substring(0, 2).toUpperCase();
    }
};

const addActionStep = () => {
    formState.value.actionable_steps.push('');
};

const removeActionStep = (idx: number) => {
    if (formState.value.actionable_steps.length > 1) {
        formState.value.actionable_steps.splice(idx, 1);
    }
};

const saveRecord = () => {
    const cleanedSteps = formState.value.actionable_steps
        .map(s => s.trim())
        .filter(s => s.length > 0);

    const steps = cleanedSteps.length ? cleanedSteps : ['Standard protocol reviewed.'];
    const staffCode = (formState.value.staff_code || formState.value.staff_name.slice(0, 2)).toUpperCase();
    const reviewerCode = (formState.value.reviewer_code || 'VB').toUpperCase();
    const topicTitle = formState.value.topic_title.toUpperCase();

    const combinedAttachments: LogAttachment[] = [
        ...existingAttachments.value,
        ...newAttachmentPreviews.value.map(p => ({
            name: p.name,
            url: p.previewUrl || '#',
            mime: p.file.type,
            size: p.file.size,
        })),
    ];

    const localRecord: PerformanceLog = {
        id: isEditing.value && editingId.value ? editingId.value : Date.now(),
        record_type: formState.value.record_type,
        ncr_number: formState.value.record_type === 'ncr' ? formState.value.ncr_number || undefined : undefined,
        review_date: formState.value.review_date,
        staff_name: formState.value.staff_name,
        staff_code: staffCode,
        reviewer_name: formState.value.reviewer_name,
        reviewer_code: reviewerCode,
        material_guide: formState.value.material_guide,
        topic_title: topicTitle,
        performance_concerns: formState.value.performance_concerns,
        actionable_steps: steps,
        improvement_area: formState.value.improvement_area,
        workload_balance: formState.value.workload_balance,
        employee_feedback: formState.value.employee_feedback,
        manager_feedback: formState.value.manager_feedback,
        follow_up_date: formState.value.follow_up_date || undefined,
        status: formState.value.status,
        severity: formState.value.severity,
        attachments: combinedAttachments,
    };

    const basePayload: Record<string, any> = {
        record_type: formState.value.record_type,
        ncr_number: formState.value.record_type === 'ncr' ? (formState.value.ncr_number || null) : null,
        review_date: formState.value.review_date,
        staff_name: formState.value.staff_name,
        staff_code: staffCode,
        reviewer_name: formState.value.reviewer_name || null,
        reviewer_code: reviewerCode,
        material_guide: formState.value.material_guide || null,
        topic_title: topicTitle,
        performance_concerns: formState.value.performance_concerns,
        actionable_steps: steps,
        improvement_area: formState.value.improvement_area || null,
        workload_balance: formState.value.workload_balance || null,
        employee_feedback: formState.value.employee_feedback || null,
        manager_feedback: formState.value.manager_feedback || null,
        follow_up_date: formState.value.follow_up_date || null,
        status: formState.value.status,
        severity: formState.value.severity,
    };

    if (isEditing.value && editingId.value !== null) {
        const index = localLogs.value.findIndex(l => l.id === editingId.value);
        if (index !== -1) {
            localLogs.value[index] = localRecord;
        }
        router.post(
            `/admin/kpi-monitoring/${editingId.value}`,
            {
                ...basePayload,
                _method: 'PUT',
                existing_attachment_paths: existingAttachments.value
                    .map(a => a.path)
                    .filter(Boolean),
                attachments: newAttachmentFiles.value,
            },
            {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => {
                    clearAttachmentBuffers();
                    showFormModal.value = false;
                },
            }
        );
    } else {
        localLogs.value.push(localRecord);
        router.post(
            '/admin/kpi-monitoring',
            {
                ...basePayload,
                attachments: newAttachmentFiles.value,
            },
            {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => {
                    clearAttachmentBuffers();
                    showFormModal.value = false;
                },
            }
        );
    }

    showFormModal.value = false;
};

const deleteRecord = (id: number) => {
    if (!confirm('Remove this performance log entry?')) return;
    localLogs.value = localLogs.value.filter(l => l.id !== id);
    router.delete(`/admin/kpi-monitoring/${id}`, {
        preserveScroll: true,
    });
};

const quickToggleStatus = (log: PerformanceLog) => {
    const nextMap: Record<string, 'open' | 'follow_up' | 'resolved'> = {
        open: 'follow_up',
        follow_up: 'resolved',
        resolved: 'open',
    };
    const nextStatus = nextMap[log.status] || 'resolved';
    log.status = nextStatus;
    router.put(
        `/admin/kpi-monitoring/${log.id}`,
        { ...log, status: nextStatus },
        { preserveScroll: true }
    );
};

// --- Export Functions (Excel & Print) ---
const exportMatrixExcel = async () => {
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
    const rows = filteredLogs.value.map(log => ({
        'Record Type': log.record_type === 'ncr' ? `NCR (${log.ncr_number || ''})` : 'Coaching Log',
        'Date': formatDateAU(log.review_date),
        'Performance Review Of': `${log.staff_name} (${log.staff_code})`,
        'Performance Review By': log.reviewer_code,
        'Material Guide / Video': log.material_guide,
        'Topic': log.topic_title,
        'Performance Concerns': log.performance_concerns,
        'Actionable Steps to Minimise Errors': log.actionable_steps.map(s => `• ${s}`).join('\n'),
        'Performance Improvement Area': log.improvement_area,
        'Workload Balance - Stress / Burnout Indicators': log.workload_balance,
        'Employee Self-Feedback': log.employee_feedback,
        'Manager Feedback': log.manager_feedback,
        'Follow-up Date': log.follow_up_date ? formatDateAU(log.follow_up_date) : 'N/A',
        'Attachments (Images / PDF)':
            log.attachments && log.attachments.length > 0
                ? log.attachments.map(a => `${a.name} (${a.url})`).join('\n')
                : 'None',
        'Status': getStatusLabel(log.status),
    }));

    const worksheet = XLSX.utils.json_to_sheet(rows);
    const workbook = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(workbook, worksheet, 'Performance Coaching & NCR');
    XLSX.writeFile(
        workbook,
        `BrightSmiles-KPI-Coaching-NCR-${new Date().toISOString().split('T')[0]}.xlsx`
    );
};

const printReport = () => {
    window.print();
};

const activeMatrixHeaderTitle = computed(() => {
    if (selectedStaffFilter.value !== 'all') {
        return `${selectedStaffFilter.value} Performance Coaching Log & NCR`;
    }
    return 'Staff Performance Coaching Log & NCR Register';
});
</script>

<template>
    <AdminLayout>
        <div class="mx-auto max-w-[1600px] space-y-6 font-['Montserrat',sans-serif]">
            <!-- Top Brand Header Banner -->
            <div
                class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-[#0E84D8] via-[#1FA8F0] to-[#58C8F4] p-6 text-white shadow-lg shadow-[#0E84D8]/20"
            >
                <div class="relative z-10 flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
                    <div>
                        <div class="mb-1.5 inline-flex items-center gap-2 rounded-full bg-white/20 px-3 py-1 text-xs font-semibold backdrop-blur-xs">
                            <i class="fa-solid fa-chart-line"></i>
                            <span>Bright Smiles Orthodontics • Quality & Staff Development</span>
                        </div>
                        <h1 class="text-2xl font-extrabold tracking-tight sm:text-3xl">
                            KPI Monitoring & Performance Management
                        </h1>
                        <p class="mt-1 max-w-2xl text-xs text-white/90 sm:text-sm">
                            Record and track Performance Coaching Logs and Non-Conformance Reports (NCR), corrective actions, staff workload indicators, and follow-up reviews.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5">
                        <button
                            @click="openCreateModal('coaching')"
                            type="button"
                            class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-xs font-bold text-[#0E84D8] shadow-md transition hover:bg-[#F3F5F7]"
                        >
                            <i class="fa-solid fa-plus"></i>
                            <span>New Coaching Log</span>
                        </button>
                        <button
                            @click="openCreateModal('ncr')"
                            type="button"
                            class="inline-flex items-center gap-2 rounded-xl border border-white/40 bg-[#0E84D8]/40 px-4 py-2.5 text-xs font-bold text-white backdrop-blur-xs transition hover:bg-[#0E84D8]/60"
                        >
                            <i class="fa-solid fa-file-circle-exclamation"></i>
                            <span>Log NCR Report</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- KPI Summary Cards -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
                <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-slate-500">Total Logs & NCRs</span>
                        <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-[#0E84D8]/10 text-[#0E84D8]">
                            <i class="fa-solid fa-folder-open text-xs"></i>
                        </span>
                    </div>
                    <p class="mt-2 text-2xl font-extrabold text-slate-900">{{ totalRecordsCount }}</p>
                    <p class="mt-0.5 text-[11px] text-slate-400">Documented reviews</p>
                </div>

                <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-slate-500">Coaching Sessions</span>
                        <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-[#1FA8F0]/15 text-[#1FA8F0]">
                            <i class="fa-solid fa-user-check text-xs"></i>
                        </span>
                    </div>
                    <p class="mt-2 text-2xl font-extrabold text-[#0E84D8]">{{ coachingCount }}</p>
                    <p class="mt-0.5 text-[11px] text-slate-400">1-on-1 skill alignments</p>
                </div>

                <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-slate-500">NCR Reports</span>
                        <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-amber-100 text-amber-600">
                            <i class="fa-solid fa-triangle-exclamation text-xs"></i>
                        </span>
                    </div>
                    <p class="mt-2 text-2xl font-extrabold text-amber-600">{{ ncrCount }}</p>
                    <p class="mt-0.5 text-[11px] text-slate-400">Protocol non-conformances</p>
                </div>

                <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-slate-500">Pending Follow-Ups</span>
                        <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-rose-100 text-rose-600">
                            <i class="fa-solid fa-clock-rotate-left text-xs"></i>
                        </span>
                    </div>
                    <p class="mt-2 text-2xl font-extrabold text-rose-600">{{ openFollowUpsCount }}</p>
                    <p class="mt-0.5 text-[11px] text-slate-400">Awaiting 2-week check</p>
                </div>

                <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-slate-500">Corrective Closure</span>
                        <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-emerald-100 text-emerald-600">
                            <i class="fa-solid fa-shield-check text-xs"></i>
                        </span>
                    </div>
                    <p class="mt-2 text-2xl font-extrabold text-emerald-600">{{ resolutionRate }}%</p>
                    <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                        <div class="h-full bg-emerald-500 transition-all" :style="{ width: `${resolutionRate}%` }"></div>
                    </div>
                </div>
            </div>

            <!-- Filter & Action Toolbar -->
            <div class="flex flex-col justify-between gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs lg:flex-row lg:items-center">
                <div class="flex flex-wrap items-center gap-2.5">
                    <!-- Staff Filter -->
                    <div class="flex items-center gap-1.5">
                        <label class="text-xs font-semibold text-slate-500">Staff:</label>
                        <select
                            v-model="selectedStaffFilter"
                            class="rounded-xl border border-slate-200 bg-[#F3F5F7] px-3 py-1.5 text-xs font-semibold text-slate-700 focus:border-[#0E84D8] focus:bg-white focus:outline-none"
                        >
                            <option value="all">All Team Members</option>
                            <option v-for="name in uniqueStaffNames" :key="name" :value="name">
                                {{ name }}
                            </option>
                        </select>
                    </div>

                    <!-- Record Type Filter -->
                    <div class="flex rounded-xl border border-slate-200 bg-[#F3F5F7] p-0.5 text-xs font-semibold">
                        <button
                            @click="selectedTypeFilter = 'all'"
                            :class="[
                                'rounded-lg px-3 py-1 transition',
                                selectedTypeFilter === 'all'
                                    ? 'bg-[#0E84D8] text-white shadow-2xs'
                                    : 'text-slate-600 hover:text-[#0E84D8]',
                            ]"
                        >
                            All
                        </button>
                        <button
                            @click="selectedTypeFilter = 'coaching'"
                            :class="[
                                'rounded-lg px-3 py-1 transition',
                                selectedTypeFilter === 'coaching'
                                    ? 'bg-[#0E84D8] text-white shadow-2xs'
                                    : 'text-slate-600 hover:text-[#0E84D8]',
                            ]"
                        >
                            Coaching Logs
                        </button>
                        <button
                            @click="selectedTypeFilter = 'ncr'"
                            :class="[
                                'rounded-lg px-3 py-1 transition',
                                selectedTypeFilter === 'ncr'
                                    ? 'bg-[#0E84D8] text-white shadow-2xs'
                                    : 'text-slate-600 hover:text-[#0E84D8]',
                            ]"
                        >
                            NCR Only
                        </button>
                    </div>

                    <!-- Status Filter -->
                    <select
                        v-model="selectedStatusFilter"
                        class="rounded-xl border border-slate-200 bg-[#F3F5F7] px-3 py-1.5 text-xs font-semibold text-slate-700 focus:border-[#0E84D8] focus:bg-white focus:outline-none"
                    >
                        <option value="all">All Statuses</option>
                        <option value="open">Open Action</option>
                        <option value="follow_up">Follow-Up Scheduled</option>
                        <option value="resolved">Resolved</option>
                    </select>

                    <!-- Search -->
                    <div class="relative">
                        <i class="fa-solid fa-magnifying-glass absolute top-1/2 left-3 -translate-y-1/2 text-xs text-slate-400"></i>
                        <input
                            v-model="searchQuery"
                            type="text"
                            placeholder="Search topic, protocol, NCR#, file..."
                            class="w-56 rounded-xl border border-slate-200 bg-[#F3F5F7] py-1.5 pr-3 pl-8 text-xs text-slate-700 placeholder-slate-400 focus:border-[#0E84D8] focus:bg-white focus:outline-none"
                        />
                    </div>
                </div>

                <!-- Right View Switcher & Exports -->
                <div class="flex flex-wrap items-center gap-2">
                    <div class="flex rounded-xl border border-slate-200 bg-[#F3F5F7] p-0.5 text-xs font-semibold">
                        <button
                            @click="viewMode = 'matrix'"
                            :class="[
                                'flex items-center gap-1.5 rounded-lg px-3 py-1 transition',
                                viewMode === 'matrix'
                                    ? 'bg-white text-[#0E84D8] shadow-2xs'
                                    : 'text-slate-500 hover:text-slate-800',
                            ]"
                        >
                            <i class="fa-solid fa-table-columns"></i>
                            <span>Log Sheet Matrix</span>
                        </button>
                        <button
                            @click="viewMode = 'cards'"
                            :class="[
                                'flex items-center gap-1.5 rounded-lg px-3 py-1 transition',
                                viewMode === 'cards'
                                    ? 'bg-white text-[#0E84D8] shadow-2xs'
                                    : 'text-slate-500 hover:text-slate-800',
                            ]"
                        >
                            <i class="fa-solid fa-list"></i>
                            <span>Timeline Cards</span>
                        </button>
                    </div>

                    <button
                        @click="exportMatrixExcel"
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white shadow-2xs transition hover:bg-emerald-700"
                    >
                        <i class="fa-solid fa-file-excel"></i>
                        <span>Export Excel</span>
                    </button>

                    <button
                        @click="printReport"
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50"
                    >
                        <i class="fa-solid fa-print text-[#0E84D8]"></i>
                        <span>Print</span>
                    </button>
                </div>
            </div>

            <!-- ===================================================================== -->
            <!-- VIEW 1: SPREADSHEET MATRIX LOG                                        -->
            <!-- ===================================================================== -->
            <div
                v-if="viewMode === 'matrix'"
                class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"
            >
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 bg-white px-5 py-4">
                    <div class="flex items-center gap-3">
                        <div class="h-7 w-1.5 rounded-full bg-[#0E84D8]"></div>
                        <div>
                            <h2 class="text-base font-extrabold text-slate-900">
                                {{ activeMatrixHeaderTitle }}
                            </h2>
                            <p class="text-[11px] text-slate-500">
                                Horizontal chronological tracking sheet • Click any column header to edit or update follow-up status
                            </p>
                        </div>
                    </div>
                    <span class="rounded-full bg-[#0E84D8]/10 px-3 py-1 text-xs font-bold text-[#0E84D8]">
                        {{ filteredLogs.length }} Session(s) Displayed
                    </span>
                </div>

                <div v-if="filteredLogs.length > 0" class="overflow-x-auto">
                    <table class="w-full border-collapse text-left text-xs">
                        <tbody>
                            <!-- Row 1: Date & Record Badge -->
                            <tr class="border-b border-[#1FA8F0]/30">
                                <th
                                    class="sticky left-0 z-10 w-64 min-w-[240px] border-r border-white/20 bg-[#0E84D8] px-4 py-3 font-bold text-white"
                                >
                                    Date
                                </th>
                                <td
                                    v-for="log in filteredLogs"
                                    :key="'date-' + log.id"
                                    class="min-w-[440px] max-w-[480px] border-r border-slate-200 bg-[#0E84D8]/5 px-4 py-2.5 align-middle"
                                >
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="flex items-center gap-2">
                                            <span class="text-sm font-extrabold text-slate-900">
                                                {{ formatDateAU(log.review_date) }}
                                            </span>
                                            <span
                                                :class="[
                                                    'rounded-md px-2 py-0.5 text-[10px] font-bold uppercase',
                                                    log.record_type === 'ncr'
                                                        ? 'bg-amber-500 text-white'
                                                        : 'bg-[#0E84D8] text-white',
                                                ]"
                                            >
                                                {{ log.record_type === 'ncr' ? log.ncr_number || 'NCR' : 'Coaching Log' }}
                                            </span>
                                        </div>

                                        <div class="flex items-center gap-1.5">
                                            <button
                                                @click="quickToggleStatus(log)"
                                                :class="[
                                                    'rounded-full border px-2.5 py-0.5 text-[10px] font-bold transition',
                                                    getStatusBadge(log.status),
                                                ]"
                                                title="Click to cycle status"
                                            >
                                                {{ getStatusLabel(log.status) }}
                                            </button>
                                            <button
                                                @click="openEditModal(log)"
                                                class="rounded-lg p-1.5 text-slate-500 hover:bg-white hover:text-[#0E84D8]"
                                                title="Edit entry"
                                            >
                                                <i class="fa-solid fa-pen-to-square"></i>
                                            </button>
                                            <button
                                                @click="deleteRecord(log.id)"
                                                class="rounded-lg p-1.5 text-slate-400 hover:bg-white hover:text-rose-600"
                                                title="Delete entry"
                                            >
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </div>
                                    </div>
                                </td>
                            </tr>

                            <!-- Row 2: Performance review of -->
                            <tr class="border-b border-slate-200">
                                <th
                                    class="sticky left-0 z-10 border-r border-white/20 bg-[#0E84D8] px-4 py-2.5 font-bold text-white"
                                >
                                    Performance review of:
                                </th>
                                <td
                                    v-for="log in filteredLogs"
                                    :key="'of-' + log.id"
                                    class="border-r border-slate-200 bg-white px-4 py-2.5 font-bold text-slate-800"
                                >
                                    {{ log.staff_code }}
                                    <span class="ml-1.5 font-normal text-slate-500">({{ log.staff_name }})</span>
                                </td>
                            </tr>

                            <!-- Row 3: Performance review by -->
                            <tr class="border-b border-slate-200">
                                <th
                                    class="sticky left-0 z-10 border-r border-white/20 bg-[#0E84D8] px-4 py-2.5 font-bold text-white"
                                >
                                    Performance review by:
                                </th>
                                <td
                                    v-for="log in filteredLogs"
                                    :key="'by-' + log.id"
                                    class="border-r border-slate-200 bg-white px-4 py-2.5 font-semibold text-slate-700"
                                >
                                    {{ log.reviewer_code }}
                                </td>
                            </tr>

                            <!-- Row 4: Material Guide / Video -->
                            <tr class="border-b border-slate-200">
                                <th
                                    class="sticky left-0 z-10 border-r border-white/20 bg-[#0E84D8] px-4 py-2.5 font-bold text-white align-top"
                                >
                                    Material Guide / Video
                                </th>
                                <td
                                    v-for="log in filteredLogs"
                                    :key="'mat-' + log.id"
                                    class="border-r border-slate-200 bg-white px-4 py-2.5 font-medium text-slate-800 align-top"
                                >
                                    {{ log.material_guide || '—' }}
                                </td>
                            </tr>

                            <!-- Row 5: Performance Concerns -->
                            <tr class="border-b border-slate-200">
                                <th
                                    class="sticky left-0 z-10 border-r border-white/20 bg-[#0E84D8] px-4 py-3 font-bold text-white align-top"
                                >
                                    Performance Concerns
                                </th>
                                <td
                                    v-for="log in filteredLogs"
                                    :key="'con-' + log.id"
                                    class="border-r border-slate-200 bg-white px-4 py-3 text-slate-800 align-top leading-relaxed"
                                >
                                    <p v-if="log.topic_title" class="mb-1.5 font-extrabold text-[#0E84D8] uppercase">
                                        TOPIC: {{ log.topic_title }}
                                    </p>
                                    <p class="whitespace-pre-line">{{ log.performance_concerns }}</p>
                                </td>
                            </tr>

                            <!-- Row 6: Actionable steps to minimise errors -->
                            <tr class="border-b border-slate-200">
                                <th
                                    class="sticky left-0 z-10 border-r border-white/20 bg-[#0E84D8] px-4 py-3 font-bold text-white align-top"
                                >
                                    Actionable steps to minimise errors
                                </th>
                                <td
                                    v-for="log in filteredLogs"
                                    :key="'act-' + log.id"
                                    class="border-r border-slate-200 bg-white px-4 py-3 text-slate-800 align-top leading-relaxed"
                                >
                                    <ul class="list-disc space-y-1 pl-4">
                                        <li v-for="(step, sIdx) in log.actionable_steps" :key="sIdx">
                                            {{ step }}
                                        </li>
                                    </ul>
                                </td>
                            </tr>

                            <!-- Row 7: Performance Improvement Area -->
                            <tr class="border-b border-slate-200">
                                <th
                                    class="sticky left-0 z-10 border-r border-white/20 bg-[#0E84D8] px-4 py-3 font-bold text-white align-top"
                                >
                                    Performance Improvement Area
                                </th>
                                <td
                                    v-for="log in filteredLogs"
                                    :key="'imp-' + log.id"
                                    class="border-r border-slate-200 bg-white px-4 py-3 text-slate-800 align-top leading-relaxed whitespace-pre-line"
                                >
                                    {{ log.improvement_area }}
                                </td>
                            </tr>

                            <!-- Row 8: Workload Balance - Stress / Burnout Indicators -->
                            <tr class="border-b border-slate-200">
                                <th
                                    class="sticky left-0 z-10 border-r border-white/20 bg-[#0E84D8] px-4 py-3 font-bold text-white align-top"
                                >
                                    Workload Balance - Stress / Burnout Indicators
                                </th>
                                <td
                                    v-for="log in filteredLogs"
                                    :key="'wrk-' + log.id"
                                    class="border-r border-slate-200 bg-white px-4 py-3 text-slate-800 align-top leading-relaxed whitespace-pre-line"
                                >
                                    {{ log.workload_balance }}
                                </td>
                            </tr>

                            <!-- Row 9: Employee Self-Feedback -->
                            <tr class="border-b border-slate-200">
                                <th
                                    class="sticky left-0 z-10 border-r border-white/20 bg-[#0E84D8] px-4 py-3 font-bold text-white align-top"
                                >
                                    Employee Self-Feedback
                                </th>
                                <td
                                    v-for="log in filteredLogs"
                                    :key="'emp-' + log.id"
                                    class="border-r border-slate-200 bg-white px-4 py-3 text-slate-800 align-top leading-relaxed whitespace-pre-line"
                                >
                                    {{ log.employee_feedback }}
                                </td>
                            </tr>

                            <!-- Row 10: Manager Feedback & Follow-Up -->
                            <tr class="border-b border-slate-200">
                                <th
                                    class="sticky left-0 z-10 border-r border-white/20 bg-[#0E84D8] px-4 py-3 font-bold text-white align-top"
                                >
                                    Manager Feedback
                                </th>
                                <td
                                    v-for="log in filteredLogs"
                                    :key="'mgr-' + log.id"
                                    class="border-r border-slate-200 bg-[#F3F5F7]/60 px-4 py-3 text-slate-800 align-top leading-relaxed"
                                >
                                    <p class="whitespace-pre-line">{{ log.manager_feedback }}</p>
                                    <div
                                        v-if="log.follow_up_date"
                                        class="mt-2.5 inline-flex items-center gap-1.5 rounded-lg border border-[#58C8F4]/40 bg-white px-2.5 py-1 text-[11px] font-semibold text-[#0E84D8]"
                                    >
                                        <i class="fa-solid fa-calendar-check"></i>
                                        <span>Follow-Up Review Date: {{ formatDateAU(log.follow_up_date) }}</span>
                                    </div>
                                </td>
                            </tr>

                            <!-- Row 11: Attachments (Images / PDF) -->
                            <tr>
                                <th
                                    class="sticky left-0 z-10 border-r border-white/20 bg-[#0E84D8] px-4 py-3 font-bold text-white align-top"
                                >
                                    Attachments (Images / PDF)
                                </th>
                                <td
                                    v-for="log in filteredLogs"
                                    :key="'att-' + log.id"
                                    class="border-r border-slate-200 bg-white px-4 py-3 align-top"
                                >
                                    <div v-if="log.attachments && log.attachments.length > 0" class="flex flex-wrap gap-2">
                                        <a
                                            v-for="(att, aIdx) in log.attachments"
                                            :key="aIdx"
                                            :href="getAttachmentUrl(att)"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="group flex items-center gap-2 rounded-lg border border-slate-200 bg-[#F3F5F7] px-2.5 py-1.5 text-[11px] font-semibold text-slate-700 transition hover:border-[#0E84D8] hover:bg-white"
                                        >
                                            <img
                                                v-if="isImageFile(att)"
                                                :src="getAttachmentUrl(att)"
                                                :alt="att.name"
                                                class="h-7 w-7 rounded object-cover"
                                            />
                                            <i v-else class="fa-solid fa-file-pdf text-sm text-rose-600"></i>
                                            <span class="max-w-[160px] truncate group-hover:text-[#0E84D8]">{{ att.name }}</span>
                                        </a>
                                    </div>
                                    <span v-else class="text-slate-400">—</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Empty State -->
                <div v-else class="flex flex-col items-center justify-center py-16 text-center">
                    <div class="mb-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-[#0E84D8]/10 text-[#0E84D8]">
                        <i class="fa-solid fa-clipboard-list text-xl"></i>
                    </div>
                    <h3 class="text-sm font-bold text-slate-900">No Performance Coaching Logs or NCRs found</h3>
                    <p class="mt-1 max-w-md text-xs text-slate-500">
                        Adjust your filters or click "New Coaching Log" to document a performance coaching session or non-conformance report.
                    </p>
                </div>
            </div>

            <!-- ===================================================================== -->
            <!-- VIEW 2: TIMELINE CARDS VIEW                                           -->
            <!-- ===================================================================== -->
            <div v-else class="grid grid-cols-1 gap-5 lg:grid-cols-2">
                <div
                    v-for="log in filteredLogs"
                    :key="'card-' + log.id"
                    class="flex flex-col justify-between rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs transition hover:border-[#1FA8F0]"
                >
                    <div class="space-y-4">
                        <!-- Card Top Bar -->
                        <div class="flex flex-wrap items-start justify-between gap-2 border-b border-slate-100 pb-3">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span
                                        :class="[
                                            'rounded-md px-2 py-0.5 text-[10px] font-bold uppercase',
                                            log.record_type === 'ncr'
                                                ? 'bg-amber-500 text-white'
                                                : 'bg-[#0E84D8] text-white',
                                        ]"
                                    >
                                        {{ log.record_type === 'ncr' ? log.ncr_number || 'NCR' : 'Coaching Log' }}
                                    </span>
                                    <span class="text-xs font-bold text-slate-500">
                                        {{ formatDateAU(log.review_date) }}
                                    </span>
                                    <span class="text-xs text-slate-300">•</span>
                                    <span class="text-xs font-bold text-[#0E84D8]">
                                        {{ log.staff_name }} ({{ log.staff_code }})
                                    </span>
                                </div>
                                <h3 class="mt-1.5 text-sm font-extrabold text-slate-900">
                                    {{ log.topic_title }}
                                </h3>
                                <p class="text-[11px] text-slate-500">
                                    Guide: <span class="font-semibold text-slate-700">{{ log.material_guide }}</span> • Reviewer:
                                    <span class="font-semibold text-slate-700">{{ log.reviewer_code }}</span>
                                </p>
                            </div>

                            <div class="flex items-center gap-1.5">
                                <button
                                    @click="quickToggleStatus(log)"
                                    :class="[
                                        'rounded-full border px-2.5 py-0.5 text-[10px] font-bold',
                                        getStatusBadge(log.status),
                                    ]"
                                >
                                    {{ getStatusLabel(log.status) }}
                                </button>
                                <button
                                    @click="openEditModal(log)"
                                    class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-[#0E84D8]"
                                >
                                    <i class="fa-solid fa-pen-to-square text-xs"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Concerns & Actionable Steps -->
                        <div class="space-y-2 text-xs">
                            <div class="rounded-xl bg-[#F3F5F7] p-3">
                                <p class="mb-1 text-[10px] font-bold uppercase text-[#0E84D8]">Performance Concerns</p>
                                <p class="text-slate-700 whitespace-pre-line">{{ log.performance_concerns }}</p>
                            </div>

                            <div class="rounded-xl border border-[#58C8F4]/30 bg-[#0E84D8]/5 p-3">
                                <p class="mb-1 text-[10px] font-bold uppercase text-[#0E84D8]">
                                    Actionable Steps to Minimise Errors
                                </p>
                                <ul class="list-disc space-y-1 pl-4 text-slate-700">
                                    <li v-for="(step, i) in log.actionable_steps" :key="i">{{ step }}</li>
                                </ul>
                            </div>

                            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                <div class="rounded-xl border border-slate-100 p-2.5">
                                    <p class="mb-1 text-[10px] font-bold uppercase text-slate-400">Employee Self-Feedback</p>
                                    <p class="text-[11px] text-slate-700">{{ log.employee_feedback }}</p>
                                </div>
                                <div class="rounded-xl border border-slate-100 p-2.5">
                                    <p class="mb-1 text-[10px] font-bold uppercase text-slate-400">Manager Feedback</p>
                                    <p class="text-[11px] text-slate-700">{{ log.manager_feedback }}</p>
                                </div>
                            </div>

                            <!-- Card Attachments -->
                            <div v-if="log.attachments && log.attachments.length > 0" class="flex flex-wrap gap-2 pt-1">
                                <a
                                    v-for="(att, aIdx) in log.attachments"
                                    :key="aIdx"
                                    :href="getAttachmentUrl(att)"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-[#F3F5F7] px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:border-[#0E84D8] hover:text-[#0E84D8]"
                                >
                                    <i :class="isImageFile(att) ? 'fa-solid fa-image text-[#0E84D8]' : 'fa-solid fa-file-pdf text-rose-600'"></i>
                                    <span class="max-w-[150px] truncate">{{ att.name }}</span>
                                </a>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-3 text-[11px] text-slate-500">
                        <span>
                            Workload Indicator:
                            <strong class="text-slate-700">{{ log.workload_balance.slice(0, 48) }}...</strong>
                        </span>
                        <span v-if="log.follow_up_date" class="font-bold text-[#0E84D8]">
                            Follow-up: {{ formatDateAU(log.follow_up_date) }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- ===================================================================== -->
        <!-- CREATE / EDIT MODAL: PERFORMANCE COACHING LOG OR NCR                  -->
        <!-- ===================================================================== -->
        <div
            v-if="showFormModal"
            @click="showFormModal = false"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs"
        >
            <div
                @click.stop
                class="flex max-h-[92vh] w-full max-w-4xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl"
            >
                <!-- Modal Header -->
                <div class="flex items-center justify-between border-b border-slate-200 bg-gradient-to-r from-[#0E84D8] to-[#1FA8F0] px-6 py-4 text-white">
                    <div>
                        <h2 class="text-base font-extrabold">
                            {{ isEditing ? 'Update Performance Record' : 'Record Performance Coaching Log / NCR' }}
                        </h2>
                        <p class="text-xs text-white/85">
                            Document coaching discussions, protocol non-conformances, corrective steps, and follow-up schedules.
                        </p>
                    </div>
                    <button @click="showFormModal = false" class="rounded-lg p-1.5 text-white/80 hover:bg-white/20 hover:text-white">
                        ✕
                    </button>
                </div>

                <!-- Modal Body -->
                <form @submit.prevent="saveRecord" class="flex-1 space-y-5 overflow-y-auto p-6 text-xs">
                    <!-- Record Type Toggle & Metadata -->
                    <div class="grid grid-cols-1 gap-4 rounded-xl border border-[#58C8F4]/30 bg-[#F3F5F7] p-4 sm:grid-cols-4">
                        <div>
                            <label class="mb-1 block font-bold text-slate-700">Record Type</label>
                            <select
                                v-model="formState.record_type"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-semibold text-slate-800 focus:border-[#0E84D8] focus:outline-none"
                            >
                                <option value="coaching">Performance Coaching Log</option>
                                <option value="ncr">NCR (Non-Conformance)</option>
                            </select>
                        </div>

                        <div v-if="formState.record_type === 'ncr'">
                            <label class="mb-1 block font-bold text-slate-700">NCR Reference #</label>
                            <input
                                v-model="formState.ncr_number"
                                type="text"
                                placeholder="NCR-2026-003"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-semibold text-slate-800 focus:border-[#0E84D8] focus:outline-none"
                            />
                        </div>

                        <div>
                            <label class="mb-1 block font-bold text-slate-700">Review Date</label>
                            <input
                                v-model="formState.review_date"
                                type="date"
                                required
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-semibold text-slate-800 focus:border-[#0E84D8] focus:outline-none"
                            />
                        </div>

                        <div>
                            <label class="mb-1 block font-bold text-slate-700">Status</label>
                            <select
                                v-model="formState.status"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-semibold text-slate-800 focus:border-[#0E84D8] focus:outline-none"
                            >
                                <option value="open">Open Action</option>
                                <option value="follow_up">Follow-Up Scheduled</option>
                                <option value="resolved">Resolved</option>
                            </select>
                        </div>
                    </div>

                    <!-- Staff & Reviewer Details -->
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
                        <div class="sm:col-span-2">
                            <label class="mb-1 block font-bold text-slate-700">Performance Review Of (Staff)</label>
                            <div class="flex gap-2">
                                <input
                                    v-model="formState.staff_name"
                                    @input="handleStaffSelectChange"
                                    list="staff-options"
                                    type="text"
                                    required
                                    placeholder="e.g., Tricia"
                                    class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-slate-800 focus:border-[#0E84D8] focus:outline-none"
                                />
                                <datalist id="staff-options">
                                    <option v-for="s in staffList" :key="s.code" :value="s.name" />
                                </datalist>
                                <input
                                    v-model="formState.staff_code"
                                    type="text"
                                    maxlength="4"
                                    placeholder="TR"
                                    class="w-20 rounded-lg border border-slate-300 px-3 py-2 text-center font-bold uppercase text-slate-800 focus:border-[#0E84D8] focus:outline-none"
                                />
                            </div>
                        </div>

                        <div>
                            <label class="mb-1 block font-bold text-slate-700">Reviewed By (Initials)</label>
                            <input
                                v-model="formState.reviewer_code"
                                type="text"
                                required
                                placeholder="e.g., VB or BT"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 font-bold uppercase text-slate-800 focus:border-[#0E84D8] focus:outline-none"
                            />
                        </div>

                        <div>
                            <label class="mb-1 block font-bold text-slate-700">Follow-Up Review Date</label>
                            <input
                                v-model="formState.follow_up_date"
                                type="date"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-slate-800 focus:border-[#0E84D8] focus:outline-none"
                            />
                        </div>
                    </div>

                    <!-- Material Guide & Topic -->
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block font-bold text-slate-700">Material Guide / Video Reference</label>
                            <input
                                v-model="formState.material_guide"
                                type="text"
                                placeholder="e.g., Telephone-Script with non-standard cases"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-slate-800 focus:border-[#0E84D8] focus:outline-none"
                            />
                        </div>
                        <div>
                            <label class="mb-1 block font-bold text-slate-700">Topic / Protocol Title</label>
                            <input
                                v-model="formState.topic_title"
                                type="text"
                                required
                                placeholder="e.g., NON-STANDARD CASES - LOOSE RME"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 font-semibold text-slate-800 focus:border-[#0E84D8] focus:outline-none"
                            />
                        </div>
                    </div>

                    <!-- Performance Concerns -->
                    <div>
                        <label class="mb-1 block font-bold text-slate-700">Performance Concerns / Incident Details</label>
                        <textarea
                            v-model="formState.performance_concerns"
                            rows="3"
                            required
                            placeholder="Describe the incident, appointment/protocol gap, and immediate action taken..."
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-slate-800 focus:border-[#0E84D8] focus:outline-none"
                        ></textarea>
                    </div>

                    <!-- Actionable Steps to Minimise Errors -->
                    <div class="rounded-xl border border-[#58C8F4]/40 bg-[#0E84D8]/5 p-4">
                        <div class="mb-2 flex items-center justify-between">
                            <label class="font-bold text-[#0E84D8]">Actionable Steps to Minimise Errors</label>
                            <button
                                @click="addActionStep"
                                type="button"
                                class="inline-flex items-center gap-1 rounded-lg bg-[#0E84D8] px-2.5 py-1 text-[11px] font-bold text-white hover:bg-[#1FA8F0]"
                            >
                                <i class="fa-solid fa-plus"></i>
                                <span>Add Bullet Step</span>
                            </button>
                        </div>
                        <div class="space-y-2">
                            <div
                                v-for="(step, idx) in formState.actionable_steps"
                                :key="idx"
                                class="flex items-center gap-2"
                            >
                                <span class="font-bold text-[#0E84D8]">•</span>
                                <input
                                    v-model="formState.actionable_steps[idx]"
                                    type="text"
                                    placeholder="Enter concrete corrective action step..."
                                    class="flex-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-slate-800 focus:border-[#0E84D8] focus:outline-none"
                                />
                                <button
                                    v-if="formState.actionable_steps.length > 1"
                                    @click="removeActionStep(idx)"
                                    type="button"
                                    class="p-1 text-slate-400 hover:text-rose-600"
                                >
                                    ✕
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Performance Improvement Area & Workload Balance -->
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block font-bold text-slate-700">Performance Improvement Area</label>
                            <textarea
                                v-model="formState.improvement_area"
                                rows="3"
                                placeholder="Summarize the core process improvement opportunity..."
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-slate-800 focus:border-[#0E84D8] focus:outline-none"
                            ></textarea>
                        </div>
                        <div>
                            <label class="mb-1 block font-bold text-slate-700">
                                Workload Balance - Stress / Burnout Indicators
                            </label>
                            <textarea
                                v-model="formState.workload_balance"
                                rows="3"
                                placeholder="Note staff workload feedback, peak call bottlenecks, or support needed..."
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-slate-800 focus:border-[#0E84D8] focus:outline-none"
                            ></textarea>
                        </div>
                    </div>

                    <!-- Employee Self-Feedback & Manager Feedback -->
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block font-bold text-slate-700">Employee Self-Feedback</label>
                            <textarea
                                v-model="formState.employee_feedback"
                                rows="3"
                                placeholder="Staff reflection, accountability, and commitment..."
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-slate-800 focus:border-[#0E84D8] focus:outline-none"
                            ></textarea>
                        </div>
                        <div>
                            <label class="mb-1 block font-bold text-slate-700">Manager Feedback & Follow-Up Plan</label>
                            <textarea
                                v-model="formState.manager_feedback"
                                rows="3"
                                placeholder="Manager notes, support plan, and 2-week follow-up assessment..."
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-slate-800 focus:border-[#0E84D8] focus:outline-none"
                            ></textarea>
                        </div>
                    </div>

                    <!-- Optional Supporting Images / PDFs -->
                    <div class="rounded-xl border border-dashed border-slate-300 bg-[#F3F5F7]/70 p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <label class="font-bold text-slate-700">
                                    Supporting Documentation — Images / PDFs <span class="font-normal text-slate-400">(Optional)</span>
                                </label>
                                <p class="text-[11px] text-slate-500">
                                    Attach error screenshots, photos, or PDF documents (JPG, PNG, WEBP, PDF • max 10MB each).
                                </p>
                            </div>
                            <label class="cursor-pointer rounded-lg bg-[#0E84D8] px-3 py-1.5 text-[11px] font-bold text-white hover:bg-[#1FA8F0]">
                                <i class="fa-solid fa-paperclip mr-1"></i>
                                <span>Choose Files</span>
                                <input
                                    type="file"
                                    multiple
                                    accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf"
                                    @change="handleFilesSelected"
                                    class="hidden"
                                />
                            </label>
                        </div>

                        <!-- Existing Saved Attachments (Edit Mode) -->
                        <div v-if="existingAttachments.length > 0" class="mt-3">
                            <p class="mb-1.5 text-[10px] font-bold uppercase text-slate-400">Saved Attachments</p>
                            <div class="flex flex-wrap gap-2">
                                <div
                                    v-for="(att, idx) in existingAttachments"
                                    :key="'existing-' + idx"
                                    class="flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5"
                                >
                                    <img
                                        v-if="isImageFile(att)"
                                        :src="getAttachmentUrl(att)"
                                        :alt="att.name"
                                        class="h-8 w-8 rounded object-cover"
                                    />
                                    <i v-else class="fa-solid fa-file-pdf text-base text-rose-600"></i>
                                    <a
                                        :href="getAttachmentUrl(att)"
                                        target="_blank"
                                        class="max-w-[180px] truncate font-semibold text-[#0E84D8] hover:underline"
                                    >
                                        {{ att.name }}
                                    </a>
                                    <button
                                        type="button"
                                        @click="removeExistingAttachment(idx)"
                                        class="ml-1 text-slate-400 hover:text-rose-600"
                                        title="Remove attachment"
                                    >
                                        ✕
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Newly Selected Files -->
                        <div v-if="newAttachmentPreviews.length > 0" class="mt-3">
                            <p class="mb-1.5 text-[10px] font-bold uppercase text-[#0E84D8]">Files to Upload</p>
                            <div class="flex flex-wrap gap-2">
                                <div
                                    v-for="(item, idx) in newAttachmentPreviews"
                                    :key="'new-' + idx"
                                    class="flex items-center gap-2 rounded-lg border border-[#58C8F4]/50 bg-white px-2.5 py-1.5"
                                >
                                    <img
                                        v-if="item.isImage && item.previewUrl"
                                        :src="item.previewUrl"
                                        :alt="item.name"
                                        class="h-8 w-8 rounded object-cover"
                                    />
                                    <i v-else class="fa-solid fa-file-pdf text-base text-rose-600"></i>
                                    <span class="max-w-[180px] truncate font-medium text-slate-700">{{ item.name }}</span>
                                    <button
                                        type="button"
                                        @click="removeNewFile(idx)"
                                        class="ml-1 text-slate-400 hover:text-rose-600"
                                        title="Remove file"
                                    >
                                        ✕
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Modal Footer -->
                    <div class="flex items-center justify-end gap-2.5 border-t border-slate-200 pt-4">
                        <button
                            @click="showFormModal = false"
                            type="button"
                            class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            class="rounded-xl bg-gradient-to-r from-[#0E84D8] to-[#1FA8F0] px-5 py-2 text-xs font-bold text-white shadow-md shadow-[#0E84D8]/25 hover:opacity-95"
                        >
                            {{ isEditing ? 'Save Changes' : 'Save Performance Record' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AdminLayout>
</template>
