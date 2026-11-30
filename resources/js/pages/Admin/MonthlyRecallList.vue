<script setup lang="ts">
import { ref, computed } from 'vue';
import { usePage, useForm, router } from '@inertiajs/vue3';
import AdminLayout from '@/Components/AdminLayout.vue';

interface RecallItem {
    id?: number;
    year: number;
    month: string;
    patient_num?: string;
    name: string;
    contact: string;
    details: string;
    notes: string;
    status: 'CONFIRMED' | 'FOR FOLLOW UP' | 'NP Not Schedul';
    location?: string;
    doctor?: string;
    first_week: string;
    second_week: string;
    third_week: string;
    fourth_week: string;
}

const props = defineProps<{
    recalls?: RecallItem[];
}>();

const page = usePage();
const tasks = computed(() => (page.props.auth as any)?.tasks || []);

// Modal visibility toggles
const showAddModal = ref(false);
const showImportModal = ref(false);
const isImportingPdf = ref(false);
const pdfFileInput = ref<HTMLInputElement | null>(null);
const importedRecalls = ref<RecallItem[]>([]);

// Toast Notifications State
const toastSuccessMsg = ref('');
const toastErrorMsg = ref('');

const showToast = (type: 'success' | 'error', message: string) => {
    if (type === 'success') {
        toastSuccessMsg.value = message;
        setTimeout(() => (toastSuccessMsg.value = ''), 4000);
    } else {
        toastErrorMsg.value = message;
        setTimeout(() => (toastErrorMsg.value = ''), 4000);
    }
};

// --- Inline Table Editing Logic (Main Table) ---
const vFocus = {
    mounted: (el: HTMLElement) => el.focus(),
};

const editing = ref({ id: null as number | null, key: null as string | null });
const editValue = ref<any>(null);

const startEdit = (item: RecallItem, key: string) => {
    if (!item.id) return; // Don't edit unsaved fallback items without ID
    editing.value = { id: item.id, key };
    editValue.value = (item as any)[key];
};

const cancelEdit = () => {
    editing.value = { id: null, key: null };
    editValue.value = null;
};

const saveEdit = async (item: RecallItem) => {
    if (editing.value.id !== item.id) return;
    
    const key = editing.value.key;
    if (!key) return;

    const originalValue = (item as any)[key];
    const newValue = editValue.value;

    editing.value = { id: null, key: null };
    editValue.value = null;

    if (originalValue === newValue) return;

    (item as any)[key] = newValue;

    try {
        const payload = { [key]: newValue };

        const response = await fetch(`/admin/monthly-recalls/${item.id}`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
            },
            body: JSON.stringify(payload),
        });

        if (!response.ok) {
            const errData = await response.json();
            throw new Error(errData.message || 'Failed to update field');
        }

        showToast('success', 'Recall entry updated successfully');
    } catch (error: any) {
        (item as any)[key] = originalValue;
        showToast('error', error.message || 'Failed to update cell');
    }
};

// --- Inline Editing Logic (Import Preview Modal) ---
const importEditing = ref({ index: null as number | null, key: null as string | null });
const importEditValue = ref<any>(null);

const startImportEdit = (item: RecallItem, index: number, key: string) => {
    importEditing.value = { index, key };
    importEditValue.value = (item as any)[key];
};

const cancelImportEdit = () => {
    importEditing.value = { index: null, key: null };
    importEditValue.value = null;
};

const saveImportEdit = (item: RecallItem, index: number) => {
    if (importEditing.value.index !== index) return;
    const key = importEditing.value.key;
    if (!key) return;

    (item as any)[key] = importEditValue.value;
    importEditing.value = { index: null, key: null };
    importEditValue.value = null;
};

const dropdownOptions: Record<string, string[]> = {
    status: ['CONFIRMED', 'FOR FOLLOW UP', 'NP Not Schedul'],
    location: ['Bunbury', 'Perth', 'Busselton'],
};

// Inertia Form setup for single entry
const form = useForm({
    year: 2026,
    month: 'October',
    patient_num: '',
    name: '',
    contact: '',
    details: '',
    status: 'FOR FOLLOW UP' as 'CONFIRMED' | 'FOR FOLLOW UP' | 'NP Not Schedul',
    location: 'Bunbury',
    doctor: 'Ben Tai',
    notes: '',
    first_week: '',
    second_week: '',
    third_week: '',
    fourth_week: '',
});

const submitForm = () => {
    form.post('/admin/monthly-recalls', {
        onSuccess: () => {
            form.reset();
            showAddModal.value = false;
            showToast('success', 'New recall entry added successfully.');
        },
    });
};

const recallData = computed<RecallItem[]>(() => {
    if (props.recalls && props.recalls.length > 0) return props.recalls;
    return [];
});

// Filter states
const yearFilter = ref<string | number>('all');
const monthFilter = ref<string>('all');
const searchFilter = ref('');
const statusFilter = ref('all');

// Extract available unique years & months for dropdowns
const availableYears = computed(() => {
    const years = recallData.value.map(item => item.year);
    return Array.from(new Set(years)).sort((a, b) => b - a);
});

const availableMonths = computed(() => {
    const months = recallData.value.map(item => item.month);
    return Array.from(new Set(months));
});

// Filter items by Year and Month first
const periodFilteredRecalls = computed(() => {
    return recallData.value.filter(item => {
        const matchesYear = yearFilter.value === 'all' || item.year === Number(yearFilter.value);
        const matchesMonth = monthFilter.value === 'all' || item.month.toLowerCase() === String(monthFilter.value).toLowerCase();
        return matchesYear && matchesMonth;
    });
});

// Calculate status totals for the selected period
const periodStats = computed(() => {
    const list = periodFilteredRecalls.value;
    return {
        total: list.length,
        confirmed: list.filter(i => i.status === 'CONFIRMED').length,
        forFollowUp: list.filter(i => i.status === 'FOR FOLLOW UP' || i.status === 'NP Not Schedul').length,
    };
});

// Final table items filtered by search keyword and status dropdown
const filteredRecalls = computed(() => {
    return periodFilteredRecalls.value.filter(item => {
        const matchesSearch = item.name.toLowerCase().includes(searchFilter.value.toLowerCase()) ||
            item.contact.includes(searchFilter.value) ||
            item.details.toLowerCase().includes(searchFilter.value.toLowerCase()) ||
            (item.patient_num && item.patient_num.includes(searchFilter.value));
        const matchesStatus = statusFilter.value === 'all' || item.status === statusFilter.value;
        return matchesSearch && matchesStatus;
    });
});

// --- Export PDF Functionality ---
const exportPdf = () => {
    const printWindow = window.open('', '_blank', 'width=1200,height=800');
    if (!printWindow) {
        alert('Please allow popups in your browser to export/print the PDF report.');
        return;
    }

    const currentPeriodStr = `${monthFilter.value !== 'all' ? monthFilter.value : 'All Months'} ${yearFilter.value !== 'all' ? yearFilter.value : ''}`.trim();

    const tableRowsHtml = filteredRecalls.value.map((item, idx) => `
        <tr style="background-color: ${idx % 2 === 0 ? '#ffffff' : '#f9fafb'};">
            <td style="padding: 6px 8px; border: 1px solid #e2e8f0; font-size: 10px;">${item.patient_num || '-'}</td>
            <td style="padding: 6px 8px; border: 1px solid #e2e8f0; font-weight: bold; color: #0E84D8;">${item.name}</td>
            <td style="padding: 6px 8px; border: 1px solid #e2e8f0; color: #334155; font-size: 10px;">${item.contact}</td>
            <td style="padding: 6px 8px; border: 1px solid #e2e8f0; font-size: 10px;">${item.month} ${item.year}</td>
            <td style="padding: 6px 8px; border: 1px solid #e2e8f0; font-size: 10px;">${item.details}</td>
            <td style="padding: 6px 8px; border: 1px solid #e2e8f0; white-space: pre-line; color: #475569; font-size: 10px;">${item.notes || '-'}</td>
            <td style="padding: 6px 8px; border: 1px solid #e2e8f0; text-align: center;">
                <span style="display: inline-block; padding: 2px 6px; border-radius: 4px; font-size: 9px; font-weight: bold; color: white; background-color: ${item.status === 'CONFIRMED' ? '#0E84D8' : '#f59e0b'};">
                    ${item.status}
                </span>
            </td>
            <td style="padding: 6px 8px; border: 1px solid #e2e8f0; font-size: 10px;">${item.location || 'Bunbury'}</td>
            <td style="padding: 6px 8px; border: 1px solid #e2e8f0; font-size: 10px;">${item.doctor || 'Ben Tai'}</td>
        </tr>
    `).join('');

    const htmlContent = `
    <!DOCTYPE html>
    <html>
    <head>
        <title>Monthly Recall List - ${currentPeriodStr}</title>
        <style>
            @page { size: A4 landscape; margin: 12mm; }
            body { font-family: 'Montserrat', Arial, sans-serif; color: #1e293b; margin: 0; padding: 0; font-size: 11px; }
            .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #0E84D8; padding-bottom: 10px; margin-bottom: 12px; }
            .title { font-size: 18px; font-weight: bold; color: #0E84D8; margin: 0; }
            .subtitle { font-size: 11px; color: #64748b; margin-top: 2px; }
            table { width: 100%; border-collapse: collapse; margin-top: 8px; }
            th { background-color: #0E84D8; color: #ffffff; text-transform: uppercase; padding: 8px 6px; border: 1px solid #0b6cb8; text-align: left; font-size: 9px; }
            .footer { margin-top: 15px; font-size: 9px; color: #94a3b8; text-align: right; border-top: 1px solid #e2e8f0; padding-top: 6px; }
        </style>
    </head>
    <body>
        <div class="header">
            <div>
                <h1 class="title">Bright Smiles Orthodontics</h1>
                <div class="subtitle">Monthly Recall List Report &bull; Period: ${currentPeriodStr}</div>
            </div>
            <div style="text-align: right; font-size: 10px; color: #64748b;">
                Generated Date: ${new Date().toLocaleDateString()}
            </div>
        </div>
        <table>
            <thead>
                <tr>
                    <th style="width: 8%;">Num</th>
                    <th style="width: 15%;">Patient Name</th>
                    <th style="width: 15%;">Phone</th>
                    <th style="width: 10%;">Date</th>
                    <th style="width: 12%;">Type</th>
                    <th style="width: 20%;">Comment</th>
                    <th style="width: 10%; text-align: center;">Status</th>
                    <th style="width: 5%;">Location</th>
                    <th style="width: 5%;">Doctor</th>
                </tr>
            </thead>
            <tbody>
                ${tableRowsHtml || '<tr><td colspan="9" style="text-align: center; padding: 20px; color: #94a3b8;">No records found.</td></tr>'}
            </tbody>
        </table>
        <div class="footer">Bright Smiles Orthodontic Service &bull; Patient Management System</div>
        <script>
            window.onload = function() {
                window.print();
                setTimeout(() => window.close(), 500);
            };
        <\/script>
    </body>
    </html>
    `;

    printWindow.document.write(htmlContent);
    printWindow.document.close();
};

// --- Import PDF Functionality with Clean Filtering ---
const triggerPdfImport = () => {
    if (pdfFileInput.value) {
        pdfFileInput.value.click();
    }
};

const handlePdfImport = async (event: Event) => {
    const target = event.target as HTMLInputElement;
    if (!target.files || target.files.length === 0) return;

    const file = target.files[0];
    isImportingPdf.value = true;

    try {
        if (!(window as any).pdfjsLib) {
            await new Promise((resolve, reject) => {
                const script = document.createElement('script');
                script.src = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js';
                script.onload = () => {
                    (window as any).pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
                    resolve(true);
                };
                script.onerror = reject;
                document.head.appendChild(script);
            });
        }

        const pdfjsLib = (window as any).pdfjsLib;
        const arrayBuffer = await file.arrayBuffer();
        const loadingTask = pdfjsLib.getDocument({ data: arrayBuffer });
        const pdfDoc = await loadingTask.promise;

        let extractedLines: string[] = [];

        for (let i = 1; i <= pdfDoc.numPages; i++) {
            const page = await pdfDoc.getPage(i);
            const textContent = await page.getTextContent();
            const pageLines = textContent.items
                .map((item: any) => item.str.trim())
                .filter((str: string) => str !== '' && str !== '|');
            extractedLines = extractedLines.concat(pageLines);
        }

        // Filter out headers, table column titles, and footers
        const cleanLines = extractedLines.filter(line => {
            if (/^Bright Smiles/i.test(line)) return false;
            if (/^Recall List/i.test(line)) return false;
            if (/^(Num|Patient Name|Phone|Date|Type|Comment|Status|Location|Doctor)$/i.test(line)) return false;
            if (/^CS OrthoTrac/i.test(line)) return false;
            if (/^End of Report/i.test(line)) return false;
            if (/^Page \d+$/i.test(line)) return false;
            if (/^\w+day,\s+\d+\s+\w+\s+\d{4}\s+\d{1,2}:\d{2}\s+[AP]M$/i.test(line)) return false;
            if (/^pr\s*-\s*Indicates/i.test(line)) return false;
            if (/^Bunbury$/i.test(line)) return false;
            return true;
        });

        const parsedItems: RecallItem[] = [];
        let index = 0;

        const knownStatuses = ['CONFIRMED', 'FOR FOLLOW UP', 'NP Not Schedul'];
        const knownLocations = ['Bunbury', 'Perth', 'Busselton'];
        const standardTypes = ['RV', 'EXAM', 'CHECK', 'RET', 'BRACES'];

        while (index < cleanLines.length) {
            const line = cleanLines[index];

            // Every record starts with a 6-digit patient number
            if (/^\d{6}$/.test(line)) {
                const patientNum = line;
                const name = cleanLines[index + 1] || '';
                const contact = cleanLines[index + 2] || '';
                const dateStr = cleanLines[index + 3] || '';

                let month = 'October';
                let year = 2026;
                if (dateStr) {
                    const matchMonth = dateStr.match(/(Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)[a-z]*/i);
                    if (matchMonth) {
                        month = matchMonth[0];
                        month = month.charAt(0).toUpperCase() + month.slice(1).toLowerCase();
                        if (month === 'Oct') month = 'October';
                    }
                    const yearMatch = dateStr.match(/\d{4}/);
                    if (yearMatch) year = parseInt(yearMatch[0], 10);
                }

                let cursor = index + 4;
                let status: 'CONFIRMED' | 'FOR FOLLOW UP' | 'NP Not Schedul' = 'NP Not Schedul';
                let location = 'Bunbury';
                let doctor = 'Ben Tai';
                const tokensBetween: string[] = [];

                // Collect tokens until we find a Status keyword
                while (cursor < cleanLines.length) {
                    const token = cleanLines[cursor];

                    if (/^\d{6}$/.test(token)) {
                        break;
                    }

                    if (knownStatuses.includes(token)) {
                        status = token as any;
                        cursor++;
                        if (cursor < cleanLines.length && knownLocations.includes(cleanLines[cursor])) {
                            location = cleanLines[cursor];
                            cursor++;
                            if (
                                cursor < cleanLines.length &&
                                !/^\d{6}$/.test(cleanLines[cursor]) &&
                                !knownStatuses.includes(cleanLines[cursor])
                            ) {
                                doctor = cleanLines[cursor];
                                cursor++;
                            }
                        }
                        break;
                    }

                    tokensBetween.push(token);
                    cursor++;
                }

                let details = '';
                let notes = '';

                if (tokensBetween.length === 1) {
                    const token = tokensBetween[0];
                    if (standardTypes.includes(token.toUpperCase())) {
                        details = token;
                    } else {
                        notes = token;
                    }
                } else if (tokensBetween.length >= 2) {
                    details = tokensBetween[0];
                    notes = tokensBetween.slice(1).join('\n');
                }

                parsedItems.push({
                    year,
                    month,
                    patient_num: patientNum,
                    name,
                    contact,
                    details: details || '',
                    notes: notes || '',
                    status,
                    location,
                    doctor,
                    first_week: '',
                    second_week: '',
                    third_week: '',
                    fourth_week: '',
                });

                index = cursor;
            } else {
                index++;
            }
        }

        importedRecalls.value = parsedItems;
        showImportModal.value = true;
    } catch (error) {
        console.error('Failed to parse PDF:', error);
        alert('Failed to parse PDF file. Please ensure it is a valid text-based Bright Smiles Recall List PDF.');
    } finally {
        isImportingPdf.value = false;
        if (target) target.value = '';
    }
};

const confirmImport = () => {
    router.post('/admin/monthly-recalls/bulk', { recalls: importedRecalls.value }, {
        onSuccess: () => {
            showImportModal.value = false;
            importedRecalls.value = [];
            showToast('success', 'Recalls imported successfully.');
        },
    });
};
</script>

<template>
    <AdminLayout :tasks="tasks">
        <div class="flex h-full flex-col bg-[#F3F5F7] min-h-screen p-6 relative">
            <!-- Toast Notifications Container -->
            <div class="pointer-events-none fixed left-1/2 top-6 z-[60] flex w-full max-w-md -translate-x-1/2 flex-col gap-3 px-4">
                <div v-if="toastSuccessMsg" class="pointer-events-auto flex w-full items-center justify-between rounded-lg border border-green-200 bg-green-50 p-4 shadow-lg transition-all duration-300">
                    <div class="flex items-center gap-3">
                        <span class="flex h-6 w-6 items-center justify-center rounded-full bg-green-100 text-green-600">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                        </span>
                        <p class="text-sm font-medium text-green-800">{{ toastSuccessMsg }}</p>
                    </div>
                    <button @click="toastSuccessMsg = ''" class="text-green-600 transition hover:text-green-800">&times;</button>
                </div>

                <div v-if="toastErrorMsg" class="pointer-events-auto flex w-full items-center justify-between rounded-lg border border-red-200 bg-red-50 p-4 shadow-lg transition-all duration-300">
                    <div class="flex items-center gap-3">
                        <span class="flex h-6 w-6 items-center justify-center rounded-full bg-red-100 text-red-600">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        </span>
                        <p class="text-sm font-medium text-red-800">{{ toastErrorMsg }}</p>
                    </div>
                    <button @click="toastErrorMsg = ''" class="text-red-600 transition hover:text-red-800">&times;</button>
                </div>
            </div>

            <!-- Hidden file input for PDF import -->
            <input 
                type="file" 
                ref="pdfFileInput" 
                accept=".pdf" 
                class="hidden" 
                @change="handlePdfImport" 
            />

            <!-- Header Section -->
            <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h1 class="text-2xl font-bold text-[#0E84D8]">Monthly Recall List</h1>
                    <p class="text-sm text-gray-600">Track patient recall schedules, follow-ups, and communication logs. Double-click any cell to edit inline.</p>
                </div>
                <div class="flex items-center gap-3">
                    <button
                        @click="triggerPdfImport"
                        :disabled="isImportingPdf"
                        type="button"
                        class="inline-flex items-center gap-2 rounded-lg border border-[#58C8F4] bg-white px-4 py-2 text-sm font-semibold text-[#0E84D8] shadow-xs hover:bg-[#1FA8F0]/10 transition disabled:opacity-50"
                    >
                        <span>{{ isImportingPdf ? 'Parsing PDF...' : 'Import PDF' }}</span>
                    </button>

                    <button
                        @click="exportPdf"
                        type="button"
                        class="inline-flex items-center gap-2 rounded-lg border border-[#0E84D8] bg-white px-4 py-2 text-sm font-semibold text-[#0E84D8] shadow-xs hover:bg-[#0E84D8]/10 transition"
                    >
                        <span>Export PDF</span>
                    </button>

                    <button
                        @click="showAddModal = true"
                        class="inline-flex items-center justify-center rounded-lg bg-[#0E84D8] px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-[#0b6cb8] transition"
                    >
                        + Add Entry
                    </button>
                </div>
            </div>

            <!-- Filters Bar -->
            <div class="mb-4 flex flex-col gap-4 rounded-xl border border-gray-200 bg-white p-4 shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-3 flex-1">
                        <select
                            v-model="yearFilter"
                            class="rounded-lg border border-gray-300 py-2 pl-3 pr-7 text-sm focus:border-[#0E84D8] focus:outline-hidden focus:ring-1 focus:ring-[#0E84D8]"
                        >
                            <option value="all">All Years</option>
                            <option v-for="yr in availableYears" :key="yr" :value="yr">{{ yr }}</option>
                        </select>

                        <select
                            v-model="monthFilter"
                            class="rounded-lg border border-gray-300 py-2 pl-3 pr-7 text-sm focus:border-[#0E84D8] focus:outline-hidden focus:ring-1 focus:ring-[#0E84D8]"
                        >
                            <option value="all">All Months</option>
                            <option v-for="m in availableMonths" :key="m" :value="m">{{ m }}</option>
                        </select>

                        <select
                            v-model="statusFilter"
                            class="rounded-lg border border-gray-300 py-2 pl-3 pr-7 text-sm focus:border-[#0E84D8] focus:outline-hidden focus:ring-1 focus:ring-[#0E84D8]"
                        >
                            <option value="all">All Statuses</option>
                            <option value="CONFIRMED">Confirmed</option>
                            <option value="NP Not Schedul">NP Not Schedul</option>
                            <option value="FOR FOLLOW UP">For Follow Up</option>
                        </select>

                        <div class="relative w-full max-w-xs">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                            </span>
                            <input
                                v-model="searchFilter"
                                type="text"
                                placeholder="Search patient name, phone, num..."
                                class="w-full rounded-lg border border-gray-300 py-2 pl-9 pr-4 text-sm focus:border-[#0E84D8] focus:outline-hidden focus:ring-1 focus:ring-[#0E84D8]"
                            />
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-gray-100 text-xs">
                    <div class="font-medium text-gray-600">
                        Period Breakdown 
                        <span v-if="yearFilter !== 'all' || monthFilter !== 'all'" class="text-[#0E84D8] font-semibold">
                            ({{ monthFilter !== 'all' ? monthFilter : 'All Months' }} {{ yearFilter !== 'all' ? yearFilter : '' }})
                        </span>
                    </div>
                    <div class="flex items-center gap-4">
                        <span class="px-2.5 py-1 rounded-md bg-[#F3F5F7] text-gray-700 font-medium">
                            Total Patients: <strong class="text-gray-900">{{ periodStats.total }}</strong>
                        </span>
                        <span class="px-2.5 py-1 rounded-md bg-[#58C8F4]/20 text-[#0E84D8] font-medium">
                            Confirmed: <strong class="text-[#0E84D8]">{{ periodStats.confirmed }}</strong>
                        </span>
                        <span class="px-2.5 py-1 rounded-md bg-amber-50 text-amber-700 font-medium">
                            Not Scheduled / Follow Up: <strong class="text-amber-800">{{ periodStats.forFollowUp }}</strong>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Data Table Container with Inline Edit Support -->
            <div class="flex-1 overflow-auto rounded-xl border border-gray-200 bg-white shadow-xs">
                <table class="w-full border-collapse text-left text-xs text-gray-600">
                    <thead class="sticky top-0 bg-[#0E84D8] text-white uppercase font-semibold tracking-wider z-10">
                        <tr>
                            <th class="p-3 border-r border-[#0b6cb8]">Num</th>
                            <th class="p-3 border-r border-[#0b6cb8]">Patient Name</th>
                            <th class="p-3 border-r border-[#0b6cb8]">Phone</th>
                            <th class="p-3 border-r border-[#0b6cb8]">Month</th>
                            <th class="p-3 border-r border-[#0b6cb8]">Year</th>
                            <th class="p-3 border-r border-[#0b6cb8]">Type</th>
                            <th class="p-3 border-r border-[#0b6cb8]">Comment</th>
                            <th class="p-3 border-r border-[#0b6cb8] text-center">Status</th>
                            <th class="p-3 border-r border-[#0b6cb8]">W1</th>
                            <th class="p-3 border-r border-[#0b6cb8]">W2</th>
                            <th class="p-3 border-r border-[#0b6cb8]">W3</th>
                            <th class="p-3 border-r border-[#0b6cb8]">W4</th>
                            <th class="p-3 border-r border-[#0b6cb8]">Location</th>
                            <th class="p-3 bg-[#0b6cb8]">Doctor</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <tr
                            v-for="item in filteredRecalls"
                            :key="item.id"
                            class="hover:bg-[#58C8F4]/10 transition"
                        >
                            <!-- patient_num -->
                            <td class="p-3 border-r border-gray-200 font-medium text-gray-700 cursor-text" @dblclick="startEdit(item, 'patient_num')">
                                <template v-if="editing.id === item.id && editing.key === 'patient_num'">
                                    <input type="text" v-model="editValue" v-focus @blur="saveEdit(item)" @keyup.enter="saveEdit(item)" @keyup.esc="cancelEdit" class="w-full rounded border-[#0E84D8] bg-white px-2 py-1 text-xs text-gray-900 shadow-sm ring-1 ring-inset ring-[#0E84D8] focus:outline-none" />
                                </template>
                                <template v-else>{{ item.patient_num || '-' }}</template>
                            </td>

                            <!-- name -->
                            <td class="p-3 border-r border-gray-200 font-bold text-gray-900 whitespace-nowrap cursor-text" @dblclick="startEdit(item, 'name')">
                                <template v-if="editing.id === item.id && editing.key === 'name'">
                                    <input type="text" v-model="editValue" v-focus @blur="saveEdit(item)" @keyup.enter="saveEdit(item)" @keyup.esc="cancelEdit" class="w-full rounded border-[#0E84D8] bg-white px-2 py-1 text-xs text-gray-900 shadow-sm ring-1 ring-inset ring-[#0E84D8] focus:outline-none" />
                                </template>
                                <template v-else>{{ item.name }}</template>
                            </td>

                            <!-- contact -->
                            <td class="p-3 border-r border-gray-200 whitespace-nowrap text-[#0E84D8] font-medium cursor-text" @dblclick="startEdit(item, 'contact')">
                                <template v-if="editing.id === item.id && editing.key === 'contact'">
                                    <input type="text" v-model="editValue" v-focus @blur="saveEdit(item)" @keyup.enter="saveEdit(item)" @keyup.esc="cancelEdit" class="w-full rounded border-[#0E84D8] bg-white px-2 py-1 text-xs text-gray-900 shadow-sm ring-1 ring-inset ring-[#0E84D8] focus:outline-none" />
                                </template>
                                <template v-else>{{ item.contact }}</template>
                            </td>

                            <!-- month -->
                            <td class="p-3 border-r border-gray-200 whitespace-nowrap text-gray-700 cursor-text" @dblclick="startEdit(item, 'month')">
                                <template v-if="editing.id === item.id && editing.key === 'month'">
                                    <input type="text" v-model="editValue" v-focus @blur="saveEdit(item)" @keyup.enter="saveEdit(item)" @keyup.esc="cancelEdit" class="w-full rounded border-[#0E84D8] bg-white px-2 py-1 text-xs text-gray-900 shadow-sm ring-1 ring-inset ring-[#0E84D8] focus:outline-none" />
                                </template>
                                <template v-else>{{ item.month }}</template>
                            </td>

                            <!-- year -->
                            <td class="p-3 border-r border-gray-200 whitespace-nowrap text-gray-700 cursor-text" @dblclick="startEdit(item, 'year')">
                                <template v-if="editing.id === item.id && editing.key === 'year'">
                                    <input type="number" v-model.number="editValue" v-focus @blur="saveEdit(item)" @keyup.enter="saveEdit(item)" @keyup.esc="cancelEdit" class="w-full rounded border-[#0E84D8] bg-white px-2 py-1 text-xs text-gray-900 shadow-sm ring-1 ring-inset ring-[#0E84D8] focus:outline-none" />
                                </template>
                                <template v-else>{{ item.year }}</template>
                            </td>

                            <!-- details -->
                            <td class="p-3 border-r border-gray-200 font-medium text-gray-800 cursor-text" @dblclick="startEdit(item, 'details')">
                                <template v-if="editing.id === item.id && editing.key === 'details'">
                                    <input type="text" v-model="editValue" v-focus @blur="saveEdit(item)" @keyup.enter="saveEdit(item)" @keyup.esc="cancelEdit" class="w-full rounded border-[#0E84D8] bg-white px-2 py-1 text-xs text-gray-900 shadow-sm ring-1 ring-inset ring-[#0E84D8] focus:outline-none" />
                                </template>
                                <template v-else>{{ item.details || '-' }}</template>
                            </td>

                            <!-- notes -->
                            <td class="p-3 border-r border-gray-200 whitespace-pre-line text-gray-700 max-w-xs cursor-text" @dblclick="startEdit(item, 'notes')">
                                <template v-if="editing.id === item.id && editing.key === 'notes'">
                                    <textarea v-model="editValue" v-focus @blur="saveEdit(item)" @keyup.esc="cancelEdit" rows="2" class="w-full rounded border-[#0E84D8] bg-white px-2 py-1 text-xs text-gray-900 shadow-sm ring-1 ring-inset ring-[#0E84D8] focus:outline-none"></textarea>
                                </template>
                                <template v-else>{{ item.notes || '-' }}</template>
                            </td>

                            <!-- status -->
                            <td class="p-3 border-r border-gray-200 text-center whitespace-nowrap cursor-text" @dblclick="startEdit(item, 'status')">
                                <template v-if="editing.id === item.id && editing.key === 'status'">
                                    <select v-model="editValue" v-focus @change="saveEdit(item)" @blur="saveEdit(item)" @keyup.esc="cancelEdit" class="w-full rounded border-[#0E84D8] bg-white px-2 py-1 text-xs text-gray-900 shadow-sm ring-1 ring-inset ring-[#0E84D8] focus:outline-none">
                                        <option v-for="opt in dropdownOptions.status" :key="opt" :value="opt">{{ opt }}</option>
                                    </select>
                                </template>
                                <template v-else>
                                    <span :class="[
                                        'px-2 py-1 rounded text-[10px] font-bold tracking-wide text-white',
                                        item.status === 'CONFIRMED' ? 'bg-[#0E84D8]' : 'bg-amber-500'
                                    ]">
                                        {{ item.status }}
                                    </span>
                                </template>
                            </td>

                            <!-- first_week -->
                            <td class="p-3 border-r border-gray-200 text-gray-700 cursor-text" @dblclick="startEdit(item, 'first_week')">
                                <template v-if="editing.id === item.id && editing.key === 'first_week'">
                                    <input type="text" v-model="editValue" v-focus @blur="saveEdit(item)" @keyup.enter="saveEdit(item)" @keyup.esc="cancelEdit" class="w-full rounded border-[#0E84D8] bg-white px-2 py-1 text-xs text-gray-900 shadow-sm ring-1 ring-inset ring-[#0E84D8] focus:outline-none" />
                                </template>
                                <template v-else>{{ item.first_week || '-' }}</template>
                            </td>

                            <!-- second_week -->
                            <td class="p-3 border-r border-gray-200 text-gray-700 cursor-text" @dblclick="startEdit(item, 'second_week')">
                                <template v-if="editing.id === item.id && editing.key === 'second_week'">
                                    <input type="text" v-model="editValue" v-focus @blur="saveEdit(item)" @keyup.enter="saveEdit(item)" @keyup.esc="cancelEdit" class="w-full rounded border-[#0E84D8] bg-white px-2 py-1 text-xs text-gray-900 shadow-sm ring-1 ring-inset ring-[#0E84D8] focus:outline-none" />
                                </template>
                                <template v-else>{{ item.second_week || '-' }}</template>
                            </td>

                            <!-- third_week -->
                            <td class="p-3 border-r border-gray-200 text-gray-700 cursor-text" @dblclick="startEdit(item, 'third_week')">
                                <template v-if="editing.id === item.id && editing.key === 'third_week'">
                                    <input type="text" v-model="editValue" v-focus @blur="saveEdit(item)" @keyup.enter="saveEdit(item)" @keyup.esc="cancelEdit" class="w-full rounded border-[#0E84D8] bg-white px-2 py-1 text-xs text-gray-900 shadow-sm ring-1 ring-inset ring-[#0E84D8] focus:outline-none" />
                                </template>
                                <template v-else>{{ item.third_week || '-' }}</template>
                            </td>

                            <!-- fourth_week -->
                            <td class="p-3 border-r border-gray-200 text-gray-700 cursor-text" @dblclick="startEdit(item, 'fourth_week')">
                                <template v-if="editing.id === item.id && editing.key === 'fourth_week'">
                                    <input type="text" v-model="editValue" v-focus @blur="saveEdit(item)" @keyup.enter="saveEdit(item)" @keyup.esc="cancelEdit" class="w-full rounded border-[#0E84D8] bg-white px-2 py-1 text-xs text-gray-900 shadow-sm ring-1 ring-inset ring-[#0E84D8] focus:outline-none" />
                                </template>
                                <template v-else>{{ item.fourth_week || '-' }}</template>
                            </td>

                            <!-- location -->
                            <td class="p-3 border-r border-gray-200 text-gray-700 cursor-text" @dblclick="startEdit(item, 'location')">
                                <template v-if="editing.id === item.id && editing.key === 'location'">
                                    <select v-model="editValue" v-focus @change="saveEdit(item)" @blur="saveEdit(item)" @keyup.esc="cancelEdit" class="w-full rounded border-[#0E84D8] bg-white px-2 py-1 text-xs text-gray-900 shadow-sm ring-1 ring-inset ring-[#0E84D8] focus:outline-none">
                                        <option v-for="opt in dropdownOptions.location" :key="opt" :value="opt">{{ opt }}</option>
                                    </select>
                                </template>
                                <template v-else>{{ item.location || '-' }}</template>
                            </td>

                            <!-- doctor -->
                            <td class="p-3 text-gray-700 cursor-text" @dblclick="startEdit(item, 'doctor')">
                                <template v-if="editing.id === item.id && editing.key === 'doctor'">
                                    <input type="text" v-model="editValue" v-focus @blur="saveEdit(item)" @keyup.enter="saveEdit(item)" @keyup.esc="cancelEdit" class="w-full rounded border-[#0E84D8] bg-white px-2 py-1 text-xs text-gray-900 shadow-sm ring-1 ring-inset ring-[#0E84D8] focus:outline-none" />
                                </template>
                                <template v-else>{{ item.doctor || '-' }}</template>
                            </td>
                        </tr>
                        <tr v-if="filteredRecalls.length === 0">
                            <td colspan="14" class="py-12 text-center text-gray-400">
                                No recall records found matching your filters.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Import Preview Modal with Inline Editing Support -->
            <div v-if="showImportModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 overflow-y-auto">
                <div class="w-full max-w-7xl rounded-2xl bg-white p-6 shadow-xl max-h-[90vh] flex flex-col">
                    <div class="flex items-center justify-between border-b pb-4 mb-4">
                        <div>
                            <h3 class="text-lg font-bold text-[#0E84D8]">Import PDF Preview (All Columns)</h3>
                            <p class="text-xs text-gray-500">Double-click any cell below to edit its value before confirming the import.</p>
                        </div>
                        <button @click="showImportModal = false" class="text-gray-400 hover:text-gray-600 font-bold text-xl">&times;</button>
                    </div>

                    <div class="flex-1 overflow-auto space-y-3 mb-6 border rounded-lg">
                        <table class="w-full border-collapse text-left text-xs whitespace-nowrap">
                            <thead class="sticky top-0 bg-[#0E84D8] text-white uppercase font-semibold z-10">
                                <tr>
                                    <th class="p-2.5 border-r border-[#0b6cb8]">Num</th>
                                    <th class="p-2.5 border-r border-[#0b6cb8]">Patient Name</th>
                                    <th class="p-2.5 border-r border-[#0b6cb8]">Phone</th>
                                    <th class="p-2.5 border-r border-[#0b6cb8]">Month</th>
                                    <th class="p-2.5 border-r border-[#0b6cb8]">Year</th>
                                    <th class="p-2.5 border-r border-[#0b6cb8]">Type</th>
                                    <th class="p-2.5 border-r border-[#0b6cb8]">Comment</th>
                                    <th class="p-2.5 border-r border-[#0b6cb8] text-center">Status</th>
                                    <th class="p-2.5 border-r border-[#0b6cb8]">W1</th>
                                    <th class="p-2.5 border-r border-[#0b6cb8]">W2</th>
                                    <th class="p-2.5 border-r border-[#0b6cb8]">W3</th>
                                    <th class="p-2.5 border-r border-[#0b6cb8]">W4</th>
                                    <th class="p-2.5 border-r border-[#0b6cb8]">Location</th>
                                    <th class="p-2.5 bg-[#0b6cb8]">Doctor</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <tr v-for="(item, index) in importedRecalls" :key="index" class="hover:bg-gray-50">
                                    <!-- patient_num -->
                                    <td class="p-2.5 border-r border-gray-200 cursor-text" @dblclick="startImportEdit(item, index, 'patient_num')">
                                        <template v-if="importEditing.index === index && importEditing.key === 'patient_num'">
                                            <input type="text" v-model="importEditValue" v-focus @blur="saveImportEdit(item, index)" @keyup.enter="saveImportEdit(item, index)" @keyup.esc="cancelImportEdit" class="w-full rounded border-[#0E84D8] bg-white px-2 py-1 text-xs text-gray-900 shadow-sm ring-1 ring-inset ring-[#0E84D8] focus:outline-none" />
                                        </template>
                                        <template v-else>{{ item.patient_num || '-' }}</template>
                                    </td>

                                    <!-- name -->
                                    <td class="p-2.5 border-r border-gray-200 font-bold text-gray-900 cursor-text" @dblclick="startImportEdit(item, index, 'name')">
                                        <template v-if="importEditing.index === index && importEditing.key === 'name'">
                                            <input type="text" v-model="importEditValue" v-focus @blur="saveImportEdit(item, index)" @keyup.enter="saveImportEdit(item, index)" @keyup.esc="cancelImportEdit" class="w-full rounded border-[#0E84D8] bg-white px-2 py-1 text-xs text-gray-900 shadow-sm ring-1 ring-inset ring-[#0E84D8] focus:outline-none" />
                                        </template>
                                        <template v-else>{{ item.name }}</template>
                                    </td>

                                    <!-- contact -->
                                    <td class="p-2.5 border-r border-gray-200 text-[#0E84D8] font-medium cursor-text" @dblclick="startImportEdit(item, index, 'contact')">
                                        <template v-if="importEditing.index === index && importEditing.key === 'contact'">
                                            <input type="text" v-model="importEditValue" v-focus @blur="saveImportEdit(item, index)" @keyup.enter="saveImportEdit(item, index)" @keyup.esc="cancelImportEdit" class="w-full rounded border-[#0E84D8] bg-white px-2 py-1 text-xs text-gray-900 shadow-sm ring-1 ring-inset ring-[#0E84D8] focus:outline-none" />
                                        </template>
                                        <template v-else>{{ item.contact }}</template>
                                    </td>

                                    <!-- month -->
                                    <td class="p-2.5 border-r border-gray-200 cursor-text" @dblclick="startImportEdit(item, index, 'month')">
                                        <template v-if="importEditing.index === index && importEditing.key === 'month'">
                                            <input type="text" v-model="importEditValue" v-focus @blur="saveImportEdit(item, index)" @keyup.enter="saveImportEdit(item, index)" @keyup.esc="cancelImportEdit" class="w-full rounded border-[#0E84D8] bg-white px-2 py-1 text-xs text-gray-900 shadow-sm ring-1 ring-inset ring-[#0E84D8] focus:outline-none" />
                                        </template>
                                        <template v-else>{{ item.month }}</template>
                                    </td>

                                    <!-- year -->
                                    <td class="p-2.5 border-r border-gray-200 cursor-text" @dblclick="startImportEdit(item, index, 'year')">
                                        <template v-if="importEditing.index === index && importEditing.key === 'year'">
                                            <input type="number" v-model.number="importEditValue" v-focus @blur="saveImportEdit(item, index)" @keyup.enter="saveImportEdit(item, index)" @keyup.esc="cancelImportEdit" class="w-full rounded border-[#0E84D8] bg-white px-2 py-1 text-xs text-gray-900 shadow-sm ring-1 ring-inset ring-[#0E84D8] focus:outline-none" />
                                        </template>
                                        <template v-else>{{ item.year }}</template>
                                    </td>

                                    <!-- details (Type) -->
                                    <td class="p-2.5 border-r border-gray-200 font-medium cursor-text" @dblclick="startImportEdit(item, index, 'details')">
                                        <template v-if="importEditing.index === index && importEditing.key === 'details'">
                                            <input type="text" v-model="importEditValue" v-focus @blur="saveImportEdit(item, index)" @keyup.enter="saveImportEdit(item, index)" @keyup.esc="cancelImportEdit" class="w-full rounded border-[#0E84D8] bg-white px-2 py-1 text-xs text-gray-900 shadow-sm ring-1 ring-inset ring-[#0E84D8] focus:outline-none" />
                                        </template>
                                        <template v-else>{{ item.details || '-' }}</template>
                                    </td>

                                    <!-- notes (Comment) -->
                                    <td class="p-2.5 border-r border-gray-200 whitespace-pre-line text-gray-600 max-w-xs cursor-text" @dblclick="startImportEdit(item, index, 'notes')">
                                        <template v-if="importEditing.index === index && importEditing.key === 'notes'">
                                            <textarea v-model="importEditValue" v-focus @blur="saveImportEdit(item, index)" @keyup.esc="cancelImportEdit" rows="2" class="w-full rounded border-[#0E84D8] bg-white px-2 py-1 text-xs text-gray-900 shadow-sm ring-1 ring-inset ring-[#0E84D8] focus:outline-none"></textarea>
                                        </template>
                                        <template v-else>{{ item.notes || '-' }}</template>
                                    </td>

                                    <!-- status -->
                                    <td class="p-2.5 border-r border-gray-200 text-center cursor-text" @dblclick="startImportEdit(item, index, 'status')">
                                        <template v-if="importEditing.index === index && importEditing.key === 'status'">
                                            <select v-model="importEditValue" v-focus @change="saveImportEdit(item, index)" @blur="saveImportEdit(item, index)" @keyup.esc="cancelImportEdit" class="w-full rounded border-[#0E84D8] bg-white px-2 py-1 text-xs text-gray-900 shadow-sm ring-1 ring-inset ring-[#0E84D8] focus:outline-none">
                                                <option v-for="opt in dropdownOptions.status" :key="opt" :value="opt">{{ opt }}</option>
                                            </select>
                                        </template>
                                        <template v-else>
                                            <span :class="['px-2 py-0.5 rounded text-[10px] font-bold text-white', item.status === 'CONFIRMED' ? 'bg-[#0E84D8]' : 'bg-amber-500']">
                                                {{ item.status }}
                                            </span>
                                        </template>
                                    </td>

                                    <!-- first_week -->
                                    <td class="p-2.5 border-r border-gray-200 cursor-text" @dblclick="startImportEdit(item, index, 'first_week')">
                                        <template v-if="importEditing.index === index && importEditing.key === 'first_week'">
                                            <input type="text" v-model="importEditValue" v-focus @blur="saveImportEdit(item, index)" @keyup.enter="saveImportEdit(item, index)" @keyup.esc="cancelImportEdit" class="w-full rounded border-[#0E84D8] bg-white px-2 py-1 text-xs text-gray-900 shadow-sm ring-1 ring-inset ring-[#0E84D8] focus:outline-none" />
                                        </template>
                                        <template v-else>{{ item.first_week || '-' }}</template>
                                    </td>

                                    <!-- second_week -->
                                    <td class="p-2.5 border-r border-gray-200 cursor-text" @dblclick="startImportEdit(item, index, 'second_week')">
                                        <template v-if="importEditing.index === index && importEditing.key === 'second_week'">
                                            <input type="text" v-model="importEditValue" v-focus @blur="saveImportEdit(item, index)" @keyup.enter="saveImportEdit(item, index)" @keyup.esc="cancelImportEdit" class="w-full rounded border-[#0E84D8] bg-white px-2 py-1 text-xs text-gray-900 shadow-sm ring-1 ring-inset ring-[#0E84D8] focus:outline-none" />
                                        </template>
                                        <template v-else>{{ item.second_week || '-' }}</template>
                                    </td>

                                    <!-- third_week -->
                                    <td class="p-2.5 border-r border-gray-200 cursor-text" @dblclick="startImportEdit(item, index, 'third_week')">
                                        <template v-if="importEditing.index === index && importEditing.key === 'third_week'">
                                            <input type="text" v-model="importEditValue" v-focus @blur="saveImportEdit(item, index)" @keyup.enter="saveImportEdit(item, index)" @keyup.esc="cancelImportEdit" class="w-full rounded border-[#0E84D8] bg-white px-2 py-1 text-xs text-gray-900 shadow-sm ring-1 ring-inset ring-[#0E84D8] focus:outline-none" />
                                        </template>
                                        <template v-else>{{ item.third_week || '-' }}</template>
                                    </td>

                                    <!-- fourth_week -->
                                    <td class="p-2.5 border-r border-gray-200 cursor-text" @dblclick="startImportEdit(item, index, 'fourth_week')">
                                        <template v-if="importEditing.index === index && importEditing.key === 'fourth_week'">
                                            <input type="text" v-model="importEditValue" v-focus @blur="saveImportEdit(item, index)" @keyup.enter="saveImportEdit(item, index)" @keyup.esc="cancelImportEdit" class="w-full rounded border-[#0E84D8] bg-white px-2 py-1 text-xs text-gray-900 shadow-sm ring-1 ring-inset ring-[#0E84D8] focus:outline-none" />
                                        </template>
                                        <template v-else>{{ item.fourth_week || '-' }}</template>
                                    </td>

                                    <!-- location -->
                                    <td class="p-2.5 border-r border-gray-200 cursor-text" @dblclick="startImportEdit(item, index, 'location')">
                                        <template v-if="importEditing.index === index && importEditing.key === 'location'">
                                            <select v-model="importEditValue" v-focus @change="saveImportEdit(item, index)" @blur="saveImportEdit(item, index)" @keyup.esc="cancelImportEdit" class="w-full rounded border-[#0E84D8] bg-white px-2 py-1 text-xs text-gray-900 shadow-sm ring-1 ring-inset ring-[#0E84D8] focus:outline-none">
                                                <option v-for="opt in dropdownOptions.location" :key="opt" :value="opt">{{ opt }}</option>
                                            </select>
                                        </template>
                                        <template v-else>{{ item.location || '-' }}</template>
                                    </td>

                                    <!-- doctor -->
                                    <td class="p-2.5 text-gray-700 cursor-text" @dblclick="startImportEdit(item, index, 'doctor')">
                                        <template v-if="importEditing.index === index && importEditing.key === 'doctor'">
                                            <input type="text" v-model="importEditValue" v-focus @blur="saveImportEdit(item, index)" @keyup.enter="saveImportEdit(item, index)" @keyup.esc="cancelImportEdit" class="w-full rounded border-[#0E84D8] bg-white px-2 py-1 text-xs text-gray-900 shadow-sm ring-1 ring-inset ring-[#0E84D8] focus:outline-none" />
                                        </template>
                                        <template v-else>{{ item.doctor || '-' }}</template>
                                    </td>
                                </tr>
                                <tr v-if="importedRecalls.length === 0">
                                    <td colspan="14" class="py-8 text-center text-gray-400">No records parsed from PDF.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="flex justify-end gap-3 pt-4 border-t">
                        <button type="button" @click="showImportModal = false" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">Cancel</button>
                        <button type="button" @click="confirmImport" class="rounded-lg bg-[#0E84D8] px-4 py-2 text-sm font-semibold text-white hover:bg-[#0b6cb8]">Confirm & Import Entries</button>
                    </div>
                </div>
            </div>

            <!-- Add Entry Modal -->
            <div v-if="showAddModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 overflow-y-auto">
                <div class="w-full max-w-2xl rounded-2xl bg-white p-6 shadow-xl max-h-[90vh] overflow-y-auto">
                    <div class="flex items-center justify-between border-b pb-4 mb-4">
                        <h3 class="text-lg font-bold text-[#0E84D8]">Add New Recall Entry</h3>
                        <button @click="showAddModal = false" class="text-gray-400 hover:text-gray-600 font-bold text-xl">&times;</button>
                    </div>

                    <form @submit.prevent="submitForm" class="space-y-4">
                        <div class="grid grid-cols-3 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Patient Num</label>
                                <input v-model="form.patient_num" type="text" placeholder="e.g. 114419" class="w-full rounded-lg border border-gray-300 p-2 text-sm focus:ring-1 focus:ring-[#0E84D8]" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Year</label>
                                <input v-model.number="form.year" type="number" class="w-full rounded-lg border border-gray-300 p-2 text-sm focus:ring-1 focus:ring-[#0E84D8]" required />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Month</label>
                                <input v-model="form.month" type="text" placeholder="e.g. October" class="w-full rounded-lg border border-gray-300 p-2 text-sm focus:ring-1 focus:ring-[#0E84D8]" required />
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Patient Name</label>
                                <input v-model="form.name" type="text" placeholder="Full name" class="w-full rounded-lg border border-gray-300 p-2 text-sm focus:ring-1 focus:ring-[#0E84D8]" required />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Contact Number</label>
                                <input v-model="form.contact" type="text" placeholder="(CA pr) 04..." class="w-full rounded-lg border border-gray-300 p-2 text-sm focus:ring-1 focus:ring-[#0E84D8]" required />
                            </div>
                        </div>

                        <div class="grid grid-cols-3 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Recall Type</label>
                                <input v-model="form.details" type="text" placeholder="e.g. rv tx acceptance" class="w-full rounded-lg border border-gray-300 p-2 text-sm focus:ring-1 focus:ring-[#0E84D8]" required />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Status</label>
                                <select v-model="form.status" class="w-full rounded-lg border border-gray-300 p-2 text-sm focus:ring-1 focus:ring-[#0E84D8]">
                                    <option value="NP Not Schedul">NP Not Schedul</option>
                                    <option value="FOR FOLLOW UP">For Follow Up</option>
                                    <option value="CONFIRMED">Confirmed</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Location</label>
                                <input v-model="form.location" type="text" class="w-full rounded-lg border border-gray-300 p-2 text-sm" />
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-4 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Week 1</label>
                                <input v-model="form.first_week" type="text" class="w-full rounded-lg border border-gray-300 p-2 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Week 2</label>
                                <input v-model="form.second_week" type="text" class="w-full rounded-lg border border-gray-300 p-2 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Week 3</label>
                                <input v-model="form.third_week" type="text" class="w-full rounded-lg border border-gray-300 p-2 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Week 4</label>
                                <input v-model="form.fourth_week" type="text" class="w-full rounded-lg border border-gray-300 p-2 text-sm" />
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Comments / Notes</label>
                            <textarea v-model="form.notes" rows="2" placeholder="Optional comments..." class="w-full rounded-lg border border-gray-300 p-2 text-sm focus:ring-1 focus:ring-[#0E84D8]"></textarea>
                        </div>

                        <div class="flex justify-end gap-3 pt-4 border-t">
                            <button type="button" @click="showAddModal = false" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">Cancel</button>
                            <button type="submit" :disabled="form.processing" class="rounded-lg bg-[#0E84D8] px-4 py-2 text-sm font-semibold text-white hover:bg-[#0b6cb8] disabled:opacity-50">Save Entry</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>