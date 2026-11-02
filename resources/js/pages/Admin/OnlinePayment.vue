<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { ref, computed, onMounted, onUnmounted } from 'vue';
import AdminLayout from '@/Components/AdminLayout.vue';

const page = usePage();
const tasks = computed(() => (page.props.auth as any)?.tasks || []);

// State Management
const payments = ref<any[]>([]);
const searchQuery = ref('');
const isLoading = ref(true);
const isProfileMenuOpen = ref(false);

// Image Lightbox Modal State
const previewImage = ref<string | null>(null);

// Context Menu State
const contextMenu = ref({
    isOpen: false,
    x: 0,
    y: 0,
    payment: null as any,
});

// Sidebar State
const sidebar = ref({
    isOpen: false,
    data: null as any,
});

// Dropdown Menus Visibility State
const isFilterOpen = ref(false);
const isSortOpen = ref(false);
const isColumnsOpen = ref(false);
const isActionsOpen = ref(false);

// Multi-selection State
const selectedPaymentIds = ref<number[]>([]);

// Filter State
const availableStatuses = ['Paid', 'Pending', 'Refunded'];
const selectedStatuses = ref<string[]>([]);
const filterSearch = ref('');

// Sort State
const sortKey = ref<string>('id');
const sortOrder = ref<'asc' | 'desc'>('desc');

// Columns Config & Visibility State - (Matched to Video)
const allColumns = [
    { key: 'id', label: 'ID' },
    { key: 'date_added', label: 'Added' },
    { key: 'submitted', label: 'Submitted' },
    { key: 'status', label: 'Status' },
    { key: 'order_summary', label: 'Order Summary' },
    { key: 'patient_name', label: "Patient's name" },
    { key: 'name_on_card', label: 'Name on Card' },
    { key: 'billing_address', label: 'Billing Address' },
    { key: 'email', label: 'Email' },
    { key: 'authorization', label: 'I authorize...' },
    { key: 'payment_for', label: 'Payment for' },
    { key: 'signature', label: 'Signature' },
];

const visibleColumnKeys = ref<string[]>([
    'id', 'date_added', 'order_summary', 'patient_name',
    'name_on_card', 'billing_address', 'email', 'payment_for', 'signature'
]);

const visibleColumns = computed(() => {
    return allColumns.filter((col) =>
        visibleColumnKeys.value.includes(col.key),
    );
});

// Profile Menu Handlers
const editProfile = () => {
    isProfileMenuOpen.value = false;
    router.visit('/admin/profile');
};

const logout = () => {
    isProfileMenuOpen.value = false;
    router.post('/admin/logout');
};

const fetchPayments = async () => {
    isLoading.value = true;
    try {
        const response = await fetch('/api/payments'); // Update to your actual API route
        if (!response.ok) throw new Error('Failed to fetch data');
        const data = await response.json();
        payments.value = Array.isArray(data) ? data : data.data || [];
    } catch (error) {
        console.error('Error fetching payments:', error);
        payments.value = [];
    } finally {
        isLoading.value = false;
    }
};

// Dropdown Toggles
const closeAllDropdowns = () => {
    isFilterOpen.value = false;
    isSortOpen.value = false;
    isColumnsOpen.value = false;
    isActionsOpen.value = false;
    isProfileMenuOpen.value = false;
};

const toggleDropdown = (
    menu: 'filter' | 'sort' | 'columns' | 'actions' | 'profile',
) => {
    const currentState = {
        filter: isFilterOpen.value,
        sort: isSortOpen.value,
        columns: isColumnsOpen.value,
        actions: isActionsOpen.value,
        profile: isProfileMenuOpen.value,
    }[menu];

    closeAllDropdowns();

    if (menu === 'filter') isFilterOpen.value = !currentState;
    if (menu === 'sort') isSortOpen.value = !currentState;
    if (menu === 'columns') isColumnsOpen.value = !currentState;
    if (menu === 'actions') isActionsOpen.value = !currentState;
    if (menu === 'profile') isProfileMenuOpen.value = !currentState;
};

const handleClickOutside = (e: MouseEvent) => {
    if (contextMenu.value.isOpen) contextMenu.value.isOpen = false;
    const target = e.target as HTMLElement;
    if (!target.closest('.relative-dropdown')) {
        closeAllDropdowns();
    }
};

onMounted(() => {
    fetchPayments();
    document.addEventListener('click', handleClickOutside);
});

onUnmounted(() => {
    document.removeEventListener('click', handleClickOutside);
});

// Selection Logic
const isAllSelected = computed(() => {
    return (
        filteredPayments.value.length > 0 &&
        selectedPaymentIds.value.length === filteredPayments.value.length
    );
});

const toggleSelectAll = () => {
    if (isAllSelected.value) {
        selectedPaymentIds.value = [];
    } else {
        selectedPaymentIds.value = filteredPayments.value.map((p) => p.id);
    }
};

// Filter Functions
const toggleStatusFilter = (status: string) => {
    const index = selectedStatuses.value.indexOf(status);
    if (index > -1) {
        selectedStatuses.value.splice(index, 1);
    } else {
        selectedStatuses.value.push(status);
    }
};

const clearFilters = () => {
    selectedStatuses.value = [];
    filterSearch.value = '';
};

// Column Visibility Functions
const toggleColumn = (key: string) => {
    const index = visibleColumnKeys.value.indexOf(key);
    if (index > -1) {
        if (visibleColumnKeys.value.length > 1) {
            visibleColumnKeys.value.splice(index, 1);
        }
    } else {
        visibleColumnKeys.value.push(key);
    }
};

const selectAllColumns = () => {
    visibleColumnKeys.value = allColumns.map((c) => c.key);
};

// Actions Menu Handlers
const exportToCSV = () => {
    if (!filteredPayments.value.length) return;
    const exportData = selectedPaymentIds.value.length
        ? filteredPayments.value.filter((p) =>
            selectedPaymentIds.value.includes(p.id),
        )
        : filteredPayments.value;

    const headers = visibleColumns.value.map((col) => col.label).join(',');
    const rows = exportData.map((payment) =>
        visibleColumns.value
            .map((col) => {
                const val = payment[col.key] ?? '';
                return `"${String(val).replace(/"/g, '""')}"`;
            })
            .join(','),
    );

    const csvContent =
        'data:text/csv;charset=utf-8,' + [headers, ...rows].join('\n');
    const encodedUri = encodeURI(csvContent);
    const link = document.createElement('a');
    link.setAttribute('href', encodedUri);
    link.setAttribute(
        'download',
        `online_payments_${new Date().toISOString().slice(0, 10)}.csv`,
    );
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    isActionsOpen.value = false;
};

const bulkUpdateStatus = async (newStatus: string) => {
    if (!selectedPaymentIds.value.length) return;

    payments.value.forEach((p) => {
        if (selectedPaymentIds.value.includes(p.id)) {
            p.status = newStatus;
        }
    });

    try {
        await Promise.all(
            selectedPaymentIds.value.map((id) =>
                fetch(`/api/payments/${id}`, {
                    method: 'PATCH',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ status: newStatus }),
                }),
            ),
        );
    } catch (e) {
        console.error('Failed to update status on server:', e);
    } finally {
        isActionsOpen.value = false;
    }
};

// Context Menu Logic
const openContextMenu = (event: MouseEvent, payment: any) => {
    contextMenu.value = {
        isOpen: true,
        x: event.clientX,
        y: event.clientY,
        payment: payment,
    };
};

const updateStatus = async (newStatus: string) => {
    if (contextMenu.value.payment) {
        const payment = contextMenu.value.payment;
        payment.status = newStatus;
        try {
            await fetch(`/api/payments/${payment.id}`, {
                method: 'PATCH',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ status: newStatus }),
            });
        } catch (e) {
            console.error('Failed to update status on server:', e);
        }
    }
    contextMenu.value.isOpen = false;
};

// Sidebar Handlers
const openSidebar = (payment: any) => {
    const raw = JSON.parse(JSON.stringify(payment));

    const getImageUrl = (path: string | null | undefined) => {
        if (!path) return null;
        if (path.startsWith('http') || path.startsWith('data:')) return path;
        return `/storage/${path}`;
    };

    sidebar.value.data = {
        ...raw,
        id: raw.id,
        patient_name: raw.patient_name || '',
        name_on_card: raw.name_on_card || '',
        status: raw.status || 'Paid',
        order_summary: raw.order_summary || '',
        email: raw.email || '',
        billing_address: raw.billing_address || '',
        authorization: raw.authorization || '',
        payment_for: raw.payment_for || '',
        signature: getImageUrl(raw.signature),
    };

    sidebar.value.isOpen = true;
};

const closeSidebar = () => {
    sidebar.value.isOpen = false;
    setTimeout(() => {
        sidebar.value.data = null;
    }, 300);
};

const saveSidebarData = async () => {
    try {
        if (sidebar.value.data.id) {
            await fetch(`/api/payments/${sidebar.value.data.id}`, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(sidebar.value.data),
            });
        }
        const index = payments.value.findIndex(
            (p) => p.id === sidebar.value.data.id,
        );
        if (index !== -1) {
            payments.value[index] = { ...sidebar.value.data };
        }
    } catch (error) {
        console.error('Error saving payment data:', error);
    } finally {
        closeSidebar();
    }
};

const openImageModal = (src: string) => {
    if (src) previewImage.value = src;
};

const closeImageModal = () => {
    previewImage.value = null;
};

const handlePrint = () => {
    window.print();
};

const getStatusBadgeClass = (status: string) => {
    switch (status?.toLowerCase()) {
        case 'paid':
            return 'bg-[#0E84D8]';
        case 'pending':
            return 'bg-amber-500';
        case 'refunded':
            return 'bg-gray-500';
        default:
            return 'bg-[#0E84D8]';
    }
};

// Computed Filtered & Sorted List
const filteredPayments = computed(() => {
    let result = [...payments.value];

    // 1. Text Search Query
    if (searchQuery.value) {
        const lowerQuery = searchQuery.value.toLowerCase();
        result = result.filter(
            (p: any) =>
                (p.patient_name &&
                    p.patient_name.toLowerCase().includes(lowerQuery)) ||
                (p.name_on_card &&
                    p.name_on_card.toLowerCase().includes(lowerQuery)) ||
                (p.email && p.email.toLowerCase().includes(lowerQuery)),
        );
    }

    // 2. Status Filters
    if (selectedStatuses.value.length > 0) {
        result = result.filter((p: any) =>
            selectedStatuses.value.includes(p.status || 'Paid'),
        );
    }

    // 3. Sorting
    if (sortKey.value) {
        result.sort((a, b) => {
            let valA = a[sortKey.value] ?? '';
            let valB = b[sortKey.value] ?? '';

            if (typeof valA === 'string') valA = valA.toLowerCase();
            if (typeof valB === 'string') valB = valB.toLowerCase();

            if (valA < valB) return sortOrder.value === 'asc' ? -1 : 1;
            if (valA > valB) return sortOrder.value === 'asc' ? 1 : -1;
            return 0;
        });
    }

    return result;
});
</script>

<template>
    <AdminLayout :tasks="tasks">
        <div class="relative flex h-screen overflow-hidden bg-[#F3F5F7] font-sans text-slate-900 print:block print:h-auto print:overflow-visible print:bg-white">

            <!-- Image Lightbox Modal -->
            <transition name="fade">
                <div v-if="previewImage" @click="closeImageModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4 print:hidden">
                    <div class="relative max-h-[90vh] max-w-4xl overflow-hidden rounded-2xl bg-white p-2 shadow-2xl ring-1 ring-white/10 scale-in" @click.stop>
                        <button @click="closeImageModal" type="button" class="absolute right-4 top-4 z-10 rounded-full bg-white/90 p-2 text-slate-600 shadow-sm transition hover:bg-slate-100 hover:scale-105">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                        </button>
                        <img :src="previewImage" alt="Preview" class="max-h-[85vh] max-w-full rounded-xl object-contain" />
                    </div>
                </div>
            </transition>

            <!-- Context Menu -->
            <transition name="fade">
                <div v-if="contextMenu.isOpen" :style="{ top: contextMenu.y + 'px', left: contextMenu.x + 'px' }" class="fixed z-50 w-52 rounded-xl border border-slate-100 bg-white/95 backdrop-blur-md py-2 text-sm text-slate-700 shadow-xl ring-1 ring-slate-900/5 print:hidden">
                    <div class="px-4 py-1.5 text-[10px] font-bold uppercase tracking-widest text-slate-400">Change Status</div>
                    <button @click="updateStatus('Paid')" class="group flex w-full items-center gap-3 px-4 py-2.5 text-left transition hover:bg-slate-50">
                        <span class="h-2.5 w-2.5 rounded-full bg-emerald-500 shadow-sm shadow-emerald-500/50 group-hover:scale-110 transition-transform"></span>
                        <span class="font-medium text-slate-700 group-hover:text-emerald-700">Paid</span>
                    </button>
                    <button @click="updateStatus('Pending')" class="group flex w-full items-center gap-3 px-4 py-2.5 text-left transition hover:bg-slate-50">
                        <span class="h-2.5 w-2.5 rounded-full bg-amber-500 shadow-sm shadow-amber-500/50 group-hover:scale-110 transition-transform"></span>
                        <span class="font-medium text-slate-700 group-hover:text-amber-700">Pending</span>
                    </button>
                    <button @click="updateStatus('Refunded')" class="group flex w-full items-center gap-3 px-4 py-2.5 text-left transition hover:bg-slate-50">
                        <span class="h-2.5 w-2.5 rounded-full bg-slate-400 shadow-sm shadow-slate-400/50 group-hover:scale-110 transition-transform"></span>
                        <span class="font-medium text-slate-700 group-hover:text-slate-900">Refunded</span>
                    </button>
                    <div class="my-1 border-t border-slate-100"></div>
                    <button @click="openSidebar(contextMenu.payment); contextMenu.isOpen = false;" class="w-full px-4 py-2.5 text-left font-medium text-[#0E84D8] transition hover:bg-sky-50 hover:text-[#0b6cb8]">
                        View Details
                    </button>
                </div>
            </transition>

            <!-- Dashboard Content -->
            <div class="flex flex-1 flex-col overflow-hidden print:hidden">
                <header class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200/60 bg-white/80 backdrop-blur-md px-8 py-5 shadow-sm z-20">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#0E84D8] text-white shadow-lg shadow-[#0E84D8]/30">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        </div>
                        <h1 class="text-xl font-bold tracking-tight text-[#0E84D8]">Online Payments</h1>
                    </div>

                    <!-- Action Toolbar Buttons -->
                    <div class="flex flex-wrap items-center gap-3">
                        <div class="relative group">
                            <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400 group-focus-within:text-[#0E84D8] transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                            <input v-model="searchQuery" type="text" placeholder="Search payments..." class="w-64 rounded-full border border-slate-200 bg-slate-50/50 pl-10 pr-4 py-2 text-sm text-slate-700 transition-all focus:w-72 focus:border-[#0E84D8] focus:bg-white focus:outline-none focus:ring-4 focus:ring-[#0E84D8]/10 placeholder:text-slate-400" />
                        </div>

                        <!-- Dropdowns Wrapper -->
                        <div class="flex items-center gap-2 rounded-xl border border-slate-200/60 bg-white p-1 shadow-sm">
                            <!-- Filter Dropdown -->
                            <div class="relative-dropdown relative">
                                <button @click="toggleDropdown('filter')" class="flex items-center gap-2 rounded-lg px-3 py-1.5 text-sm font-medium text-slate-600 transition hover:bg-slate-50 hover:text-slate-900">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" /></svg>
                                    Filter
                                    <span v-if="selectedStatuses.length" class="ml-1 flex h-5 w-5 items-center justify-center rounded-full bg-sky-100 text-[10px] font-bold text-[#0E84D8]">{{ selectedStatuses.length }}</span>
                                </button>
                                <transition name="fade">
                                    <div v-if="isFilterOpen" class="absolute right-0 z-30 mt-3 w-64 rounded-2xl border border-slate-100 bg-white/95 backdrop-blur-xl p-4 shadow-xl ring-1 ring-slate-900/5">
                                        <div class="mb-3 text-[10px] font-bold uppercase tracking-widest text-slate-400">Filter by Status</div>
                                        <div class="mb-4 space-y-2.5">
                                            <label v-for="status in availableStatuses" :key="status" class="flex cursor-pointer items-center gap-3 text-sm font-medium text-slate-700 hover:text-[#0E84D8] transition-colors">
                                                <input type="checkbox" :checked="selectedStatuses.includes(status)" @change="toggleStatusFilter(status)" class="h-4 w-4 rounded border-slate-300 text-[#0E84D8] focus:ring-[#0E84D8]/30" />
                                                {{ status }}
                                            </label>
                                        </div>
                                        <div class="flex items-center justify-between border-t border-slate-100 pt-3">
                                            <button @click="clearFilters" class="text-xs font-medium text-slate-500 hover:text-slate-800 transition">Clear</button>
                                            <button @click="isFilterOpen = false" class="rounded-lg bg-[#0E84D8] px-4 py-1.5 text-xs font-semibold text-white shadow-md shadow-[#0E84D8]/20 transition hover:bg-[#0b6cb8]">Apply</button>
                                        </div>
                                    </div>
                                </transition>
                            </div>

                            <div class="h-4 w-px bg-slate-200"></div>

                            <!-- Sort Dropdown -->
                            <div class="relative-dropdown relative">
                                <button @click="toggleDropdown('sort')" class="flex items-center gap-2 rounded-lg px-3 py-1.5 text-sm font-medium text-slate-600 transition hover:bg-slate-50 hover:text-slate-900">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4" /></svg>
                                    Sort
                                </button>
                                <transition name="fade">
                                    <div v-if="isSortOpen" class="absolute right-0 z-30 mt-3 w-64 rounded-2xl border border-slate-100 bg-white/95 backdrop-blur-xl p-4 shadow-xl ring-1 ring-slate-900/5">
                                        <div class="mb-2 text-[10px] font-bold uppercase tracking-widest text-slate-400">Sort Field</div>
                                        <select v-model="sortKey" class="mb-4 w-full rounded-lg border border-slate-200 bg-slate-50 p-2.5 text-sm font-medium text-slate-700 focus:border-[#0E84D8] focus:ring-4 focus:ring-[#0E84D8]/10">
                                            <option v-for="col in allColumns" :key="col.key" :value="col.key">{{ col.label }}</option>
                                        </select>
                                        <div class="mb-2 text-[10px] font-bold uppercase tracking-widest text-slate-400">Order</div>
                                        <div class="mb-4 flex items-center gap-5">
                                            <label class="flex cursor-pointer items-center gap-2 text-sm font-medium text-slate-700"><input type="radio" value="asc" v-model="sortOrder" class="text-[#0E84D8] focus:ring-[#0E84D8]/30" /> Ascending</label>
                                            <label class="flex cursor-pointer items-center gap-2 text-sm font-medium text-slate-700"><input type="radio" value="desc" v-model="sortOrder" class="text-[#0E84D8] focus:ring-[#0E84D8]/30" /> Descending</label>
                                        </div>
                                        <div class="flex items-center justify-between border-t border-slate-100 pt-3">
                                            <button @click="sortKey = 'id'; sortOrder = 'desc';" class="text-xs font-medium text-slate-500 hover:text-slate-800">Reset</button>
                                            <button @click="isSortOpen = false" class="rounded-lg bg-[#0E84D8] px-4 py-1.5 text-xs font-semibold text-white shadow-md shadow-[#0E84D8]/20 hover:bg-[#0b6cb8]">Apply</button>
                                        </div>
                                    </div>
                                </transition>
                            </div>

                            <div class="h-4 w-px bg-slate-200"></div>

                            <!-- Columns Dropdown -->
                            <div class="relative-dropdown relative">
                                <button @click="toggleDropdown('columns')" class="flex items-center gap-2 rounded-lg px-3 py-1.5 text-sm font-medium text-slate-600 transition hover:bg-slate-50 hover:text-slate-900">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2m0 10V7" /></svg>
                                    Columns
                                </button>
                                <transition name="fade">
                                    <div v-if="isColumnsOpen" class="absolute right-0 z-30 mt-3 max-h-80 w-60 overflow-y-auto rounded-2xl border border-slate-100 bg-white/95 backdrop-blur-xl p-4 shadow-xl ring-1 ring-slate-900/5 custom-scrollbar">
                                        <div class="mb-3 text-[10px] font-bold uppercase tracking-widest text-slate-400">Toggle Columns</div>
                                        <div class="mb-4 space-y-2.5">
                                            <label v-for="col in allColumns" :key="col.key" class="flex cursor-pointer items-center gap-3 text-sm font-medium text-slate-700 hover:text-[#0E84D8] transition">
                                                <input type="checkbox" :checked="visibleColumnKeys.includes(col.key)" @change="toggleColumn(col.key)" class="rounded border-slate-300 text-[#0E84D8] focus:ring-[#0E84D8]/30" />
                                                {{ col.label }}
                                            </label>
                                        </div>
                                        <div class="border-t border-slate-100 pt-3">
                                            <button @click="selectAllColumns" class="text-xs font-semibold text-[#0E84D8] hover:text-[#0b6cb8] transition">Show All</button>
                                        </div>
                                    </div>
                                </transition>
                            </div>

                            <div class="h-4 w-px bg-slate-200"></div>

                            <!-- Actions Dropdown -->
                            <div class="relative-dropdown relative">
                                <button @click="toggleDropdown('actions')" class="flex items-center gap-2 rounded-lg px-3 py-1.5 text-sm font-medium text-slate-600 transition hover:bg-slate-50 hover:text-slate-900">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v.01M12 12v.01M12 19v.01M12 6a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2z" /></svg>
                                    Actions
                                </button>
                                <transition name="fade">
                                    <div v-if="isActionsOpen" class="absolute right-0 z-30 mt-3 w-56 rounded-2xl border border-slate-100 bg-white/95 backdrop-blur-xl py-2 text-sm shadow-xl ring-1 ring-slate-900/5">
                                        <button @click="exportToCSV" class="flex w-full items-center gap-3 px-4 py-2 text-left font-medium text-slate-700 transition hover:bg-slate-50 hover:text-[#0E84D8]">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4-4m0 0l-4-4m4 4V4" /></svg>
                                            Export CSV
                                        </button>
                                        <div class="my-1.5 border-t border-slate-100"></div>
                                        <div class="px-4 py-1.5 text-[10px] font-bold uppercase tracking-widest text-slate-400">Bulk Update</div>
                                        <button @click="bulkUpdateStatus('Paid')" :disabled="!selectedPaymentIds.length" class="flex w-full items-center gap-3 px-4 py-2 text-left font-medium text-slate-700 transition hover:bg-slate-50 hover:text-emerald-600 disabled:opacity-40 disabled:hover:bg-transparent">
                                            <span class="h-2 w-2 rounded-full bg-emerald-500"></span> Mark as Paid
                                        </button>
                                        <button @click="bulkUpdateStatus('Pending')" :disabled="!selectedPaymentIds.length" class="flex w-full items-center gap-3 px-4 py-2 text-left font-medium text-slate-700 transition hover:bg-slate-50 hover:text-amber-600 disabled:opacity-40 disabled:hover:bg-transparent">
                                            <span class="h-2 w-2 rounded-full bg-amber-500"></span> Mark as Pending
                                        </button>
                                    </div>
                                </transition>
                            </div>
                        </div>

                        <!-- Profile Circle Menu Dropdown -->
                        <div class="relative-dropdown relative ml-4 pl-4 before:absolute before:left-0 before:top-1/2 before:h-8 before:w-px before:-translate-y-1/2 before:bg-slate-200">
                            <button @click="toggleDropdown('profile')" class="flex h-10 w-10 items-center justify-center rounded-full bg-sky-50 border border-sky-100 text-[#0E84D8] shadow-sm transition hover:bg-sky-100 hover:scale-105 focus:outline-none focus:ring-4 focus:ring-[#0E84D8]/20">
                                <span class="text-sm font-bold">A</span>
                            </button>
                            <transition name="fade">
                                <div v-if="isProfileMenuOpen" class="absolute right-0 z-30 mt-3 w-48 rounded-2xl border border-slate-100 bg-white/95 backdrop-blur-xl py-2 shadow-xl ring-1 ring-slate-900/5">
                                    <button @click="editProfile" class="flex w-full items-center gap-3 px-4 py-2.5 text-left text-sm font-medium text-slate-700 transition hover:bg-slate-50 hover:text-[#0E84D8]">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                                        Edit Profile
                                    </button>
                                    <div class="my-1 border-t border-slate-100"></div>
                                    <button @click="logout" class="flex w-full items-center gap-3 px-4 py-2.5 text-left text-sm font-medium text-red-600 transition hover:bg-red-50">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                                        Logout
                                    </button>
                                </div>
                            </transition>
                        </div>
                    </div>
                </header>

                <main class="flex-1 overflow-y-auto p-6 md:p-8">
                    <!-- Datatable Container matching MonthlyRecallList -->
                    <div class="flex-1 overflow-auto rounded-xl border border-gray-200 bg-white shadow-xs">
                        <table class="w-full border-collapse text-left text-xs text-gray-600">
                            <thead class="sticky top-0 bg-[#0E84D8] text-white uppercase font-semibold tracking-wider z-10">
                            <tr>
                                <th class="p-3 border-r border-[#0b6cb8] text-center w-12">
                                    <input type="checkbox" :checked="isAllSelected" @change="toggleSelectAll" class="rounded border-gray-300 text-[#0E84D8] focus:ring-[#0E84D8]" />
                                </th>
                                <th v-for="col in visibleColumns" :key="col.key" class="p-3 border-r border-[#0b6cb8] whitespace-nowrap">
                                    {{ col.label }}
                                </th>
                            </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                            <tr v-for="payment in filteredPayments" :key="payment.id" @dblclick="openSidebar(payment)" class="hover:bg-[#58C8F4]/10 transition cursor-pointer">
                                <td class="p-3 border-r border-gray-200 text-center" @click.stop>
                                    <input type="checkbox" :value="payment.id" v-model="selectedPaymentIds" class="rounded border-gray-300 text-[#0E84D8] focus:ring-[#0E84D8]" />
                                </td>
                                <td v-for="col in visibleColumns" :key="col.key" class="p-3 border-r border-gray-200 whitespace-nowrap text-gray-700">
                                    <template v-if="col.key === 'id'">
                                        <span class="font-bold text-gray-900">#{{ payment.id }}</span>
                                    </template>
                                    <template v-else-if="col.key === 'status'">
                                        <span @contextmenu.prevent="openContextMenu($event, payment)" :class="['px-2 py-1 rounded text-[10px] font-bold tracking-wide text-white inline-block', getStatusBadgeClass(payment.status)]">
                                            {{ payment.status || 'Paid' }}
                                        </span>
                                    </template>
                                    <template v-else-if="col.key === 'signature'">
                                        <div v-if="payment.signature" class="inline-block rounded bg-gray-50 p-1 border border-gray-200">
                                            <img :src="payment.signature" class="h-6 w-auto object-contain mix-blend-multiply" alt="Signature"/>
                                        </div>
                                        <span v-else class="text-gray-400 italic">-</span>
                                    </template>
                                    <template v-else>
                                        <span class="font-medium text-gray-700">{{ payment[col.key] || '-' }}</span>
                                    </template>
                                </td>
                            </tr>
                            <tr v-if="filteredPayments.length === 0">
                                <td :colspan="visibleColumns.length + 1" class="py-12 text-center text-gray-400">
                                    No payments found matching your filters.
                                </td>
                            </tr>
                            </tbody>
                        </table>
                    </div>
                </main>
            </div>

            <!-- Sidebar Overlay -->
            <transition name="fade">
                <div v-if="sidebar.isOpen" @click="closeSidebar" class="fixed inset-0 z-40 bg-slate-900/20 backdrop-blur-sm print:hidden"></div>
            </transition>

            <!-- Sidebar Panel -->
            <transition name="slide">
                <div v-if="sidebar.isOpen" class="fixed inset-y-0 right-0 z-50 flex w-full max-w-2xl transform flex-col bg-white shadow-2xl ring-1 ring-black/5 transition-transform duration-300 sm:rounded-l-3xl print:relative print:inset-auto print:z-auto print:h-auto print:w-full print:max-w-none print:transform-none print:overflow-visible print:shadow-none">

                    <!-- Sidebar Header -->
                    <div class="flex items-center justify-between border-b border-slate-100 bg-slate-50/50 px-8 py-6 sm:rounded-tl-3xl">
                        <div class="flex items-center gap-4">
                            <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-white shadow-sm ring-1 ring-slate-200 text-[#0E84D8] font-bold text-lg">
                                {{ sidebar.data.patient_name ? sidebar.data.patient_name.charAt(0).toUpperCase() : '#' }}
                            </div>
                            <div>
                                <h3 class="text-xl font-bold text-slate-800">{{ sidebar.data.patient_name || 'Payment Details' }}</h3>
                                <div class="mt-1 flex items-center gap-2">
                                    <span class="rounded-full bg-slate-200/50 px-2.5 py-0.5 text-[11px] font-bold tracking-wider text-slate-500">ENTRY #{{ sidebar.data.id }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center gap-3 print:hidden">
                            <button type="button" @click="handlePrint" class="flex items-center gap-2 rounded-xl bg-white px-4 py-2 text-sm font-bold text-slate-600 shadow-sm ring-1 ring-slate-200 transition hover:bg-slate-50 hover:text-[#0E84D8]">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                                Print
                            </button>
                            <button @click="closeSidebar" type="button" class="rounded-full bg-slate-100 p-2.5 text-slate-400 transition hover:bg-slate-200 hover:text-slate-600 focus:outline-none focus:ring-4 focus:ring-slate-100">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                            </button>
                        </div>
                    </div>

                    <div class="flex-1 overflow-y-auto bg-white p-8 custom-scrollbar print:h-auto print:overflow-visible print:bg-white print:p-0">
                        <form @submit.prevent="saveSidebarData" class="space-y-8" v-if="sidebar.data">

                            <!-- Status Block -->
                            <div class="rounded-2xl border border-slate-100 bg-slate-50/50 p-6 shadow-sm ring-1 ring-slate-900/5 print:border-none print:shadow-none print:bg-white print:p-0 print:ring-0">
                                <label class="mb-3 block text-xs font-bold uppercase tracking-widest text-slate-500">Payment Status</label>
                                <div class="relative">
                                    <select v-model="sidebar.data.status" class="w-full appearance-none rounded-xl border border-slate-200 bg-white px-4 py-3 pr-10 text-sm font-semibold text-slate-700 shadow-sm transition focus:border-[#0E84D8] focus:outline-none focus:ring-4 focus:ring-[#0E84D8]/10">
                                        <option value="Paid">Paid</option>
                                        <option value="Pending">Pending</option>
                                        <option value="Refunded">Refunded</option>
                                    </select>
                                    <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-4 text-slate-400">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                                    </div>
                                </div>
                            </div>

                            <!-- Details Grid -->
                            <div class="space-y-5">
                                <h4 class="flex items-center gap-2 text-sm font-bold text-slate-800 before:h-4 before:w-1 before:rounded-full before:bg-[#0E84D8]">
                                    Transaction Details
                                </h4>
                                <div class="grid grid-cols-1 gap-x-6 gap-y-5 sm:grid-cols-2">
                                    <div class="sm:col-span-2">
                                        <label class="mb-1.5 block text-xs font-bold text-slate-500">Payment For</label>
                                        <input v-model="sidebar.data.payment_for" type="text" class="w-full rounded-xl border border-slate-200 bg-slate-50/50 px-4 py-2.5 text-sm font-medium text-slate-800 transition focus:border-[#0E84D8] focus:bg-white focus:ring-4 focus:ring-[#0E84D8]/10" />
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-xs font-bold text-slate-500">Order Summary</label>
                                        <input v-model="sidebar.data.order_summary" type="text" class="w-full rounded-xl border border-slate-200 bg-slate-50/50 px-4 py-2.5 text-sm font-medium text-slate-800 transition focus:border-[#0E84D8] focus:bg-white focus:ring-4 focus:ring-[#0E84D8]/10" />
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-xs font-bold text-slate-500">Patient's Name</label>
                                        <input v-model="sidebar.data.patient_name" type="text" class="w-full rounded-xl border border-slate-200 bg-slate-50/50 px-4 py-2.5 text-sm font-medium text-slate-800 transition focus:border-[#0E84D8] focus:bg-white focus:ring-4 focus:ring-[#0E84D8]/10" />
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-xs font-bold text-slate-500">Name on Card</label>
                                        <input v-model="sidebar.data.name_on_card" type="text" class="w-full rounded-xl border border-slate-200 bg-slate-50/50 px-4 py-2.5 text-sm font-medium text-slate-800 transition focus:border-[#0E84D8] focus:bg-white focus:ring-4 focus:ring-[#0E84D8]/10" />
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-xs font-bold text-slate-500">Email Address</label>
                                        <input v-model="sidebar.data.email" type="email" class="w-full rounded-xl border border-slate-200 bg-slate-50/50 px-4 py-2.5 text-sm font-medium text-slate-800 transition focus:border-[#0E84D8] focus:bg-white focus:ring-4 focus:ring-[#0E84D8]/10" />
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="mb-1.5 block text-xs font-bold text-slate-500">Billing Address</label>
                                        <input v-model="sidebar.data.billing_address" type="text" class="w-full rounded-xl border border-slate-200 bg-slate-50/50 px-4 py-2.5 text-sm font-medium text-slate-800 transition focus:border-[#0E84D8] focus:bg-white focus:ring-4 focus:ring-[#0E84D8]/10" />
                                    </div>
                                </div>
                            </div>

                            <!-- Auth Block -->
                            <div class="space-y-5 rounded-2xl border border-slate-100 bg-white p-6 shadow-sm ring-1 ring-slate-900/5 print:border-none print:shadow-none print:p-0 print:ring-0">
                                <h4 class="flex items-center gap-2 text-sm font-bold text-slate-800 before:h-4 before:w-1 before:rounded-full before:bg-sky-500">
                                    Authorization & Signature
                                </h4>
                                <div>
                                    <label class="mb-1.5 block text-xs font-bold text-slate-500">Authorization Text</label>
                                    <textarea v-model="sidebar.data.authorization" rows="3" class="w-full rounded-xl border border-slate-200 bg-slate-50/50 p-4 text-sm font-medium text-slate-800 transition focus:border-[#0E84D8] focus:bg-white focus:ring-4 focus:ring-[#0E84D8]/10 custom-scrollbar"></textarea>
                                </div>
                                <div class="pt-2">
                                    <label class="mb-3 block text-xs font-bold text-slate-500">Captured Signature</label>
                                    <div v-if="sidebar.data.signature" class="inline-block rounded-xl border border-slate-200 bg-slate-50 p-4 transition hover:bg-white hover:shadow-md">
                                        <img :src="sidebar.data.signature" alt="Authorization Signature" class="h-24 w-auto cursor-pointer object-contain mix-blend-multiply transition hover:scale-[1.02]" @click="openImageModal(sidebar.data.signature)" />
                                    </div>
                                    <div v-else class="flex items-center gap-2 rounded-xl border border-dashed border-slate-300 bg-slate-50 p-6 text-sm text-slate-400">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                                        No signature recorded on file.
                                    </div>
                                </div>
                            </div>

                            <!-- Form Actions -->
                            <div class="sticky bottom-0 -mx-8 -mb-8 mt-8 flex justify-end gap-3 border-t border-slate-100 bg-white/80 backdrop-blur-md px-8 py-5 print:hidden">
                                <button type="button" @click="closeSidebar" class="rounded-xl border border-slate-200 bg-white px-6 py-2.5 text-sm font-bold text-slate-600 shadow-sm transition hover:bg-slate-50 hover:text-slate-900 focus:outline-none focus:ring-4 focus:ring-slate-100">
                                    Cancel
                                </button>
                                <button type="submit" class="rounded-xl bg-[#0E84D8] px-6 py-2.5 text-sm font-bold text-white shadow-md shadow-[#0E84D8]/20 transition hover:bg-[#0b6cb8] focus:outline-none focus:ring-4 focus:ring-[#0E84D8]/30 hover:-translate-y-0.5">
                                    Save Changes
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </transition>
        </div>
    </AdminLayout>
</template>

<style scoped>
.fade-enter-active,
.fade-leave-active { transition: opacity 0.25s ease; }
.fade-enter-from,
.fade-leave-to { opacity: 0; }

.slide-enter-active,
.slide-leave-active { transition: transform 0.4s cubic-bezier(0.2, 0.8, 0.2, 1); }
.slide-enter-from,
.slide-leave-to { transform: translateX(100%); }

.scale-in { animation: scaleIn 0.3s ease-out forwards; }
@keyframes scaleIn {
    from { opacity: 0; transform: scale(0.95); }
    to { opacity: 1; transform: scale(1); }
}

/* Custom Scrollbar for dropdowns and sidebar */
.custom-scrollbar::-webkit-scrollbar { width: 6px; height: 6px; }
.custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
.custom-scrollbar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
.custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
</style>