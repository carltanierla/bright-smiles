<script setup lang="ts">
import {
    Chart as ChartJS,
    CategoryScale,
    LinearScale,
    BarElement,
    LineElement,
    PointElement,
    ArcElement,
    Title,
    Tooltip,
    Legend,
} from 'chart.js';
import { ref, computed, reactive, onMounted, onUnmounted } from 'vue';
import { Bar, Doughnut } from 'vue-chartjs';
import AdminLayout from '@/Components/AdminLayout.vue';
import { router, usePage } from '@inertiajs/vue3';

// --- Custom Plugin to Render Counts Inside/On Top of Bars & Doughnut Slices ---
const barValuePlugin = {
    id: 'barValuePlugin',
    afterDatasetsDraw(chart: any) {
        const { ctx } = chart;
        chart.data.datasets.forEach((dataset: any, i: number) => {
            const meta = chart.getDatasetMeta(i);
            if (!meta.hidden && dataset.type !== 'line') {
                meta.data.forEach((element: any, index: number) => {
                    const value = dataset.data[index];
                    if (value !== null && value !== undefined && value !== 0) {
                        ctx.save();
                        ctx.fillStyle = '#374151';
                        ctx.font = 'bold 11px sans-serif';
                        
                        if (chart.config.type === 'doughnut') {
                            const { x, y } = element.tooltipPosition();
                            ctx.textAlign = 'center';
                            ctx.textBaseline = 'middle';
                            ctx.fillText(value, x, y);
                        } else if (chart.options.indexAxis === 'y') {
                            ctx.textAlign = 'left';
                            ctx.textBaseline = 'middle';
                            ctx.fillText(value, element.x + 6, element.y);
                        } else {
                            ctx.textAlign = 'center';
                            ctx.textBaseline = 'bottom';
                            ctx.fillText(value, element.x, element.y - 4);
                        }
                        ctx.restore();
                    }
                });
            }
        });
    }
};

// --- Register Chart.js components ---
ChartJS.register(
    CategoryScale,
    LinearScale,
    BarElement,
    LineElement,
    PointElement,
    ArcElement,
    Title,
    Tooltip,
    Legend,
    barValuePlugin,
);

const page = usePage();
const tasks = computed(() => (page.props.auth as any)?.tasks || []);

// --- Patient Table State ---
const users = ref<any[]>([]);

// --- Date Filter & Sub-Filter State ---
const dateFilter = ref<string>('all');
const selectedYear = ref<number>(new Date().getFullYear());
const selectedMonth = ref<number>(new Date().getMonth()); // 0 - 11
const selectedQuarter = ref<number>(Math.floor(new Date().getMonth() / 3) + 1); // 1 - 4

const availableYears = computed(() => {
    const years = new Set<number>();
    years.add(new Date().getFullYear());
    users.value.forEach(u => {
        const d = u.date_of_appointment || u.created_at;
        if (d) {
            const yr = new Date(d).getFullYear();
            if (!isNaN(yr)) years.add(yr);
        }
    });
    return Array.from(years).sort((a, b) => b - a);
});

const matchesDateFilter = (user: any) => {
    const targetDateStr = user.date_of_appointment || user.created_at;
    if (!targetDateStr) return false;

    const date = new Date(targetDateStr);
    if (isNaN(date.getTime())) return false;

    if (dateFilter.value === 'all') return true;

    if (dateFilter.value === 'monthly') {
        return (
            date.getFullYear() === Number(selectedYear.value) &&
            date.getMonth() === Number(selectedMonth.value)
        );
    }

    if (dateFilter.value === 'quarterly') {
        const recordQuarter = Math.floor(date.getMonth() / 3) + 1;
        return (
            date.getFullYear() === Number(selectedYear.value) &&
            recordQuarter === Number(selectedQuarter.value)
        );
    }

    if (dateFilter.value === 'yearly') {
        return date.getFullYear() === Number(selectedYear.value);
    }

    return true;
};

// Filtered dataset based on active date and sub-filters
const dateFilteredUsers = computed(() => {
    if (dateFilter.value === 'all') return users.value;
    return users.value.filter((user) => matchesDateFilter(user));
});

// --- Profile Menu State & Handlers ---
const isProfileMenuOpen = ref(false);

const editProfile = () => {
    isProfileMenuOpen.value = false;
    router.visit('/admin/profile');
};

const logout = () => {
    isProfileMenuOpen.value = false;
    router.post('/admin/logout');
};

const toggleProfileMenu = () => {
    isProfileMenuOpen.value = !isProfileMenuOpen.value;
};

const handleClickOutside = (e: MouseEvent) => {
    const target = e.target as HTMLElement;
    if (!target.closest('.relative-dropdown')) {
        isProfileMenuOpen.value = false;
    }
};

// --- Helper for Chart Aggregation ---
const countOccurrences = (data: any[], key: string, valuesToTrack?: string[]) => {
    const counts: Record<string, number> = {};
    if (valuesToTrack) {
        valuesToTrack.forEach(v => counts[v] = 0);
    }
    data.forEach(item => {
        const val = item[key];
        if (val) {
            if (valuesToTrack && valuesToTrack.includes(val)) {
                counts[val]++;
            } else if (!valuesToTrack) {
                counts[val] = (counts[val] || 0) + 1;
            }
        }
    });
    return counts;
};

// --- Time Series Aggregation Helpers for Trend Lines ---
const getMonthlyTimeSeries = (data: any[]) => {
    const year = Number(selectedYear.value);
    const month = Number(selectedMonth.value);
    const daysCount = new Date(year, month + 1, 0).getDate();
    const labels = Array.from({ length: daysCount }, (_, i) => String(i + 1));
    const counts = new Array(daysCount).fill(0);

    data.forEach(item => {
        const dStr = item.date_of_appointment || item.created_at;
        if (dStr) {
            const d = new Date(dStr);
            if (!isNaN(d.getTime()) && d.getFullYear() === year && d.getMonth() === month) {
                const dayNum = d.getDate();
                if (dayNum >= 1 && dayNum <= daysCount) {
                    counts[dayNum - 1]++;
                }
            }
        }
    });
    return { labels, counts, daysCount };
};

const getQuarterlyTimeSeries = (data: any[]) => {
    const year = Number(selectedYear.value);
    const q = Number(selectedQuarter.value);
    const startMonth = (q - 1) * 3;
    const monthNames = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
    const labels = [monthNames[startMonth], monthNames[startMonth + 1], monthNames[startMonth + 2]];
    const counts = [0, 0, 0];

    data.forEach(item => {
        const dStr = item.date_of_appointment || item.created_at;
        if (dStr) {
            const d = new Date(dStr);
            if (!isNaN(d.getTime()) && d.getFullYear() === year) {
                const m = d.getMonth();
                if (m >= startMonth && m <= startMonth + 2) {
                    counts[m - startMonth]++;
                }
            }
        }
    });
    return { labels, counts };
};

const getYearlyTimeSeries = (data: any[]) => {
    const year = Number(selectedYear.value);
    const labels = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    const counts = new Array(12).fill(0);

    data.forEach(item => {
        const dStr = item.date_of_appointment || item.created_at;
        if (dStr) {
            const d = new Date(dStr);
            if (!isNaN(d.getTime()) && d.getFullYear() === year) {
                const m = d.getMonth();
                counts[m]++;
            }
        }
    });
    return { labels, counts };
};

// --- Dynamic Data for Charts with Bright Smiles Colors & Trend Lines ---

// 1. Client Status Chart (Bar + Trend Line)
const clientStatusChartData = computed(() => {
    if (dateFilter.value === 'monthly') {
        const { labels, counts } = getMonthlyTimeSeries(dateFilteredUsers.value);
        return {
            labels,
            datasets: [
                {
                    type: 'bar' as const,
                    label: 'Client Status',
                    backgroundColor: '#0E84D8',
                    data: counts,
                    barThickness: 10,
                    maxBarThickness: 14,
                    borderRadius: 4,
                },
                {
                    type: 'line' as const,
                    label: 'Trend',
                    borderColor: '#1FA8F0',
                    backgroundColor: '#58C8F4',
                    data: counts,
                    borderWidth: 2,
                    tension: 0.3,
                    pointRadius: 4,
                    pointBackgroundColor: '#0E84D8',
                }
            ]
        };
    } else if (dateFilter.value === 'quarterly') {
        const { labels, counts } = getQuarterlyTimeSeries(dateFilteredUsers.value);
        return {
            labels,
            datasets: [
                {
                    type: 'bar' as const,
                    label: 'Client Status',
                    backgroundColor: '#0E84D8',
                    data: counts,
                    barThickness: 12,
                    maxBarThickness: 16,
                    borderRadius: 4,
                },
                {
                    type: 'line' as const,
                    label: 'Trend',
                    borderColor: '#1FA8F0',
                    backgroundColor: '#58C8F4',
                    data: counts,
                    borderWidth: 2,
                    tension: 0.3,
                    pointRadius: 4,
                    pointBackgroundColor: '#0E84D8',
                }
            ]
        };
    } else if (dateFilter.value === 'yearly') {
        const { labels, counts } = getYearlyTimeSeries(dateFilteredUsers.value);
        return {
            labels,
            datasets: [
                {
                    type: 'bar' as const,
                    label: 'Client Status',
                    backgroundColor: '#0E84D8',
                    data: counts,
                    barThickness: 10,
                    maxBarThickness: 14,
                    borderRadius: 4,
                },
                {
                    type: 'line' as const,
                    label: 'Trend',
                    borderColor: '#1FA8F0',
                    backgroundColor: '#58C8F4',
                    data: counts,
                    borderWidth: 2,
                    tension: 0.3,
                    pointRadius: 4,
                    pointBackgroundColor: '#0E84D8',
                }
            ]
        };
    } else {
        const labels = ['FOLLOW UP', 'ACCEPTED', 'RECALL', 'NOT CONTINUE', 'ON REFERRAL ON GOING'];
        const counts = countOccurrences(dateFilteredUsers.value, 'client_status', labels);
        const dataVals = labels.map(l => counts[l] || 0);
        return {
            labels: labels,
            datasets: [{
                type: 'bar' as const,
                backgroundColor: ['#0E84D8', '#1FA8F0', '#58C8F4', '#999999', '#3d85c6'],
                data: dataVals,
                barThickness: 12,
                maxBarThickness: 16,
                borderRadius: 4,
            }]
        };
    }
});

const clientStatusOptions = computed(() => {
    let titleText = 'Client Status';
    if (dateFilter.value === 'monthly') {
        const { daysCount } = getMonthlyTimeSeries(dateFilteredUsers.value);
        titleText = `Client Status (Monthly - Dates 1 - ${daysCount})`;
    } else if (dateFilter.value === 'quarterly') {
        titleText = `Client Status (Quarterly - Q${selectedQuarter.value} ${selectedYear.value})`;
    } else if (dateFilter.value === 'yearly') {
        titleText = `Client Status (Yearly - Jan - Dec ${selectedYear.value})`;
    }

    return {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            x: { grid: { display: false } },
            y: { display: false, grid: { display: false } }
        },
        plugins: {
            legend: { display: false },
            title: {
                display: true,
                text: titleText,
                color: '#0E84D8',
                font: { size: 14, weight: 'bold' }
            }
        }
    };
});

// 2. Appointments Chart (Bar + Trend Line)
const appointmentsChartData = computed(() => {
    if (dateFilter.value === 'monthly') {
        const { labels, counts } = getMonthlyTimeSeries(dateFilteredUsers.value);
        return {
            labels,
            datasets: [
                {
                    type: 'bar' as const,
                    label: 'Appointments',
                    backgroundColor: '#1FA8F0',
                    data: counts,
                    barThickness: 10,
                    maxBarThickness: 14,
                    borderRadius: 4,
                },
                {
                    type: 'line' as const,
                    label: 'Trend',
                    borderColor: '#0E84D8',
                    backgroundColor: '#58C8F4',
                    data: counts,
                    borderWidth: 2,
                    tension: 0.3,
                    pointRadius: 4,
                    pointBackgroundColor: '#1FA8F0',
                }
            ]
        };
    } else if (dateFilter.value === 'quarterly') {
        const { labels, counts } = getQuarterlyTimeSeries(dateFilteredUsers.value);
        return {
            labels,
            datasets: [
                {
                    type: 'bar' as const,
                    label: 'Appointments',
                    backgroundColor: '#1FA8F0',
                    data: counts,
                    barThickness: 12,
                    maxBarThickness: 16,
                    borderRadius: 4,
                },
                {
                    type: 'line' as const,
                    label: 'Trend',
                    borderColor: '#0E84D8',
                    backgroundColor: '#58C8F4',
                    data: counts,
                    borderWidth: 2,
                    tension: 0.3,
                    pointRadius: 4,
                    pointBackgroundColor: '#1FA8F0',
                }
            ]
        };
    } else if (dateFilter.value === 'yearly') {
        const { labels, counts } = getYearlyTimeSeries(dateFilteredUsers.value);
        return {
            labels,
            datasets: [
                {
                    type: 'bar' as const,
                    label: 'Appointments',
                    backgroundColor: '#1FA8F0',
                    data: counts,
                    barThickness: 10,
                    maxBarThickness: 14,
                    borderRadius: 4,
                },
                {
                    type: 'line' as const,
                    label: 'Trend',
                    borderColor: '#0E84D8',
                    backgroundColor: '#58C8F4',
                    data: counts,
                    borderWidth: 2,
                    tension: 0.3,
                    pointRadius: 4,
                    pointBackgroundColor: '#1FA8F0',
                }
            ]
        };
    } else {
        const counts = countOccurrences(dateFilteredUsers.value, 'priority', ['INSERTED', 'BOOKED', 'REFERRAL', 'N/A']);
        return {
            labels: ['INSERTED', 'BOOKED', 'REFERRAL', 'N/A'],
            datasets: [{
                type: 'bar' as const,
                backgroundColor: ['#0E84D8', '#1FA8F0', '#58C8F4', '#0E84D8'],
                data: [counts['INSERTED'] || 0, counts['BOOKED'] || 0, counts['REFERRAL'] || 0, counts['N/A'] || 0],
                barThickness: 12,
                maxBarThickness: 16,
                borderRadius: 4,
            }]
        };
    }
});

const appointmentsOptions = computed(() => {
    let titleText = 'Appointments';
    if (dateFilter.value === 'monthly') {
        const { daysCount } = getMonthlyTimeSeries(dateFilteredUsers.value);
        titleText = `Appointments (Monthly - Dates 1 - ${daysCount})`;
    } else if (dateFilter.value === 'quarterly') {
        titleText = `Appointments (Quarterly - Q${selectedQuarter.value} ${selectedYear.value})`;
    } else if (dateFilter.value === 'yearly') {
        titleText = `Appointments (Yearly - Jan - Dec ${selectedYear.value})`;
    }

    return {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            x: { grid: { display: false } },
            y: { display: false, grid: { display: false } }
        },
        plugins: {
            legend: { display: false },
            title: {
                display: true,
                text: titleText,
                color: '#0E84D8',
                font: { size: 14, weight: 'bold' }
            }
        }
    };
});

// 3. Source Of Clients Chart (Horizontal Bar)
const sourceChartData = computed(() => {
    const counts = countOccurrences(dateFilteredUsers.value, 'source');
    const labels = Object.keys(counts).filter(k => k).sort((a, b) => counts[b] - counts[a]);
    const data = labels.map(l => counts[l]);
    
    return {
        labels: labels,
        datasets: [{
            backgroundColor: '#58C8F4',
            data: data,
            barThickness: 10,
            maxBarThickness: 14,
            borderRadius: 4,
        }]
    };
});

const sourceOptions = computed(() => ({
    responsive: true,
    maintainAspectRatio: false,
    indexAxis: 'y' as const,
    layout: {
        padding: { right: 30 }
    },
    scales: {
        x: { display: false, grid: { display: false } },
        y: { grid: { display: false } }
    },
    plugins: {
        legend: { display: false },
        title: {
            display: true,
            text: 'Source Of Clients',
            color: '#0E84D8',
            font: { size: 14, weight: 'bold' }
        }
    }
}));

// 4. Payment Type Chart (Doughnut)
const paymentChartData = computed(() => {
    const counts = countOccurrences(dateFilteredUsers.value, 'payment');
    const labels = Object.keys(counts).filter(k => k);
    const data = labels.map(l => counts[l]);
    
    const bgColors = ['#0E84D8', '#1FA8F0', '#58C8F4', '#e1bee7', '#fff9c4', '#cfd8dc', '#ffcdd2'];
    
    return {
        labels: labels,
        datasets: [{
            backgroundColor: labels.map((_, i) => bgColors[i % bgColors.length]),
            data: data
        }]
    };
});

const paymentOptions = computed(() => ({
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: { 
            position: 'right' as const,
            labels: { boxWidth: 10, font: { size: 10 } }
        },
        title: {
            display: true,
            text: 'Payment type',
            color: '#0E84D8',
            font: { size: 14, weight: 'bold' }
        }
    }
}));

// Table State Variables
const searchQuery = ref('');
const selectedStatus = ref<string>('');
const selectedPriority = ref<string>('');
const selectedUserIds = ref<number[]>([]);
const isLoading = ref(false);

const sortKey = ref<string>('patient_id');
const sortOrder = ref<'asc' | 'desc'>('desc');

const allColumns = [
    { key: 'patient_id', label: 'Patient ID' },
    { key: 'agent', label: 'Agent' },
    { key: 'client_name', label: 'Client Name' },
    { key: 'quotes_given', label: 'Quotes Given?' },
    { key: 'date_of_appointment', label: 'Date of Appointment' },
    { key: 'comment', label: 'Comment' },
    { key: 'deposit', label: 'Deposit' },
    { key: 'product_service', label: 'Product/Service' },
    { key: 'client_status', label: 'Client Status' },
    { key: 'priority', label: 'Priority' },
    { key: 'source', label: 'Source' },
    { key: 'referral', label: 'Referral' },
    { key: 'payment', label: 'Payment' },
    { key: 'notes_in_ot', label: 'Notes In OT?' },
    { key: 'labworks_supplier', label: 'Labworks/Supplier' },
];

const visibleColumnKeys = ref<string[]>(allColumns.map((col) => col.key));

const visibleColumns = computed(() => {
    return allColumns.filter((col) =>
        visibleColumnKeys.value.includes(col.key),
    );
});

const sortBy = (key: string) => {
    if (sortKey.value === key) {
        sortOrder.value = sortOrder.value === 'asc' ? 'desc' : 'asc';
    } else {
        sortKey.value = key;
        sortOrder.value = 'asc';
    }
};

const fetchPatientTrackers = async () => {
    isLoading.value = true;

    try {
        const response = await fetch('/api/patient-trackers');

        if (!response.ok) {
            throw new Error('Failed to fetch patient trackers');
        }

        const data = await response.json();
        users.value = Array.isArray(data) ? data : data.data || [];
    } catch (error) {
        console.error('Error fetching patient trackers:', error);
        users.value = [];
    } finally {
        isLoading.value = false;
    }
};

// --- Inline Table Editing Logic ---
const vFocus = {
    mounted: (el: HTMLElement) => el.focus()
};

const editing = ref({ id: null as number | null, key: null as string | null });
const editValue = ref<any>(null);

const startEdit = (user: any, key: string) => {
    editing.value = { id: user.id, key };
    editValue.value = user[key];
};

const cancelEdit = () => {
    editing.value = { id: null, key: null };
    editValue.value = null;
};

const saveEdit = async (user: any) => {
    if (editing.value.id !== user.id || editing.value.key !== editing.value.key) return;
    
    const key = editing.value.key;
    if (!key) return;

    const originalValue = user[key];
    const newValue = editValue.value;

    editing.value = { id: null, key: null };
    editValue.value = null;

    if (originalValue === newValue) return;

    user[key] = newValue;

    try {
        const payload = { [key]: newValue };

        const response = await fetch(`/api/patient-trackers/${user.id}`, {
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

        showToast('success', 'Cell updated successfully');
    } catch (error: any) {
        user[key] = originalValue;
        showToast('error', error.message || 'Failed to update cell');
    }
};

const isSavingService = ref(false);

const saveCustomService = async () => {
    if (!newPatient.customProductService?.trim()) return;

    isSavingService.value = true;
    try {
        const response = await fetch('/api/product-services', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
            },
            body: JSON.stringify({ name: newPatient.customProductService.trim() }),
        });

        if (!response.ok) {
            const errData = await response.json();
            throw new Error(errData.message || 'Failed to save to options');
        }

        await fetchProductServices();

        newPatient.productService = newPatient.customProductService.trim();
        newPatient.customProductService = '';

        showToast('success', 'Added to Product/Service options');
    } catch (error: any) {
        console.error('Error saving custom service:', error);
        showToast('error', error.message || 'Failed to save to options');
    } finally {
        isSavingService.value = false;
    }
};

const productServices = ref<any[]>([]);

const fetchProductServices = async () => {
    try {
        const response = await fetch('/api/product-services');
        if (!response.ok) {
            throw new Error('Failed to fetch product services');
        }
        const data = await response.json();
        productServices.value = data;
    } catch (error) {
        console.error('Error fetching product services:', error);
    }
};

const dropdownOptions: Record<string, string[]> = {
    client_status: ['FOLLOW UP', 'ACCEPTED', 'RECALL', 'NOT CONTINUE', 'ON REFERRAL ON GOING'],
    priority: ['BOOKED', 'INSERTED', 'REFERRAL', 'N/A'],
    source: ['Direct Phone', 'Facebook', 'Referral', 'Recall Review', 'Transfer Case', 'Website', 'Mission Australia'],
    referral: ['Local GDP', 'Sophie Mougus', 'Dr . Nathan Vujich', 'Dr. David Thean', 'Pending for Bt', 'For follow up', 'NA'],
    payment: ['Upfront -Pending', 'Upfront Paid', 'Denticare Pending', 'Denticare Added', 'Customer Payment Plan', 'Not sure', 'N/A'],
    labworks_supplier: ['Angel Aligner', 'Invisalign', 'Spark Aligners', 'Nguyen Lab', 'Ari Archform', 'Franz', 'Orthoshop'],
};

const onlineCustomers = ref<any[]>([]);
const clientNameMode = ref<'select' | 'manual'>('select');
const selectedCustomerId = ref<number | string>('');
const isCustomerDropdownOpen = ref(false);
const onlineCustomerSearchQuery = ref('');

const fetchOnlineCustomers = async () => {
    try {
        const response = await fetch('/api/customers');
        if (!response.ok) {
            throw new Error('Failed to fetch online form entries');
        }
        const data = await response.json();
        onlineCustomers.value = Array.isArray(data) ? data : data.data || [];
    } catch (error) {
        console.error('Error fetching online customers:', error);
    }
};

const filteredOnlineCustomers = computed(() => {
    if (!onlineCustomerSearchQuery.value.trim()) {
        return onlineCustomers.value;
    }
    const query = onlineCustomerSearchQuery.value.toLowerCase().trim();
    return onlineCustomers.value.filter((customer: any) => {
        const fullName = `${customer.first_name || ''} ${customer.last_name || ''}`.toLowerCase();
        const email = (customer.email || '').toLowerCase();
        const idStr = String(customer.id || '').toLowerCase();
        const paddedIdStr = String(customer.id || '').padStart(4, '0').toLowerCase();

        return (
            fullName.includes(query) ||
            email.includes(query) ||
            idStr.includes(query) ||
            paddedIdStr.includes(query)
        );
    });
});

const selectedCustomer = computed(() => {
    return onlineCustomers.value.find(
        (c) => String(c.id) === String(selectedCustomerId.value),
    );
});

const selectedCustomerDisplayText = computed(() => {
    if (selectedCustomer.value) {
        return `Entry #${String(selectedCustomer.value.id).padStart(4, '0')} - ${selectedCustomer.value.first_name || ''} ${selectedCustomer.value.last_name || ''}`.trim();
    }
    return 'Select an online form entry...';
});

const selectCustomer = (customer: any) => {
    selectedCustomerId.value = customer.id;
    newPatient.clientName = `${customer.first_name || ''} ${customer.last_name || ''}`.trim();
    if (!newPatient.id && customer.id) {
        newPatient.id = `${String(customer.id).padStart(4, '0')}`;
    }
    isCustomerDropdownOpen.value = false;
};

onMounted(() => {
    fetchPatientTrackers();
    fetchProductServices();
    fetchOnlineCustomers();
    document.addEventListener('click', handleClickOutside);
});

onUnmounted(() => {
    document.removeEventListener('click', handleClickOutside);
});

const isAllSelected = computed(() => {
    return (
        filteredUsers.value.length > 0 &&
        selectedUserIds.value.length === filteredUsers.value.length
    );
});

const toggleSelectAll = () => {
    if (isAllSelected.value) {
        selectedUserIds.value = [];
    } else {
        selectedUserIds.value = filteredUsers.value.map((u) => u.id);
    }
};

const getStatusClass = (status: string) => {
    switch (status?.toLowerCase()) {
        case 'submitted':
        case 'active':
        case 'completed':
        case 'accepted':
            return 'bg-[#0E84D8] text-white';
        case 'downloaded':
        case 'pending':
        case 'follow up':
        case 'recall':
        case 'on referral on going':
            return 'bg-amber-500 text-white';
        case 'incomplete':
        case 'cancelled':
        case 'not continue':
            return 'bg-gray-500 text-white';
        default:
            return 'bg-[#0E84D8] text-white';
    }
};

const formatDate = (dateString: string) => {
    if (!dateString) {
        return '-';
    }

    const date = new Date(dateString);

    if (isNaN(date.getTime())) {
        return dateString;
    }

    return new Intl.DateTimeFormat('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    }).format(date);
};

const filteredUsers = computed(() => {
    let result = [...dateFilteredUsers.value];

    if (searchQuery.value) {
        const lowerQuery = searchQuery.value.toLowerCase();
        result = result.filter(
            (user: any) =>
                (user.client_name &&
                    user.client_name.toLowerCase().includes(lowerQuery)) ||
                (user.first_name &&
                    user.first_name.toLowerCase().includes(lowerQuery)) ||
                (user.last_name &&
                    user.last_name.toLowerCase().includes(lowerQuery)) ||
                (user.agent && user.agent.toLowerCase().includes(lowerQuery)) ||
                (user.patient_id &&
                    String(user.patient_id).toLowerCase().includes(lowerQuery)),
        );
    }

    if (selectedStatus.value) {
        result = result.filter(
            (user: any) => user.client_status === selectedStatus.value,
        );
    }

    if (selectedPriority.value) {
        result = result.filter(
            (user: any) => user.priority === selectedPriority.value,
        );
    }

    if (sortKey.value) {
        result.sort((a, b) => {
            let valA = a[sortKey.value] ?? '';
            let valB = b[sortKey.value] ?? '';

            if (typeof valA === 'string') {
                valA = valA.toLowerCase();
            }

            if (typeof valB === 'string') {
                valB = valB.toLowerCase();
            }

            if (valA < valB) {
                return sortOrder.value === 'asc' ? -1 : 1;
            }

            if (valA > valB) {
                return sortOrder.value === 'asc' ? 1 : -1;
            }

            return 0;
        });
    }

    return result;
});

const isAddModalOpen = ref(false);
const isSubmitting = ref(false);
const submitError = ref('');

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

const initialFormState = {
    id: '',
    agent: '',
    clientName: '',
    quotesGiven: '',
    dateOfAppointment: '',
    deposit: '',
    productService: '',
    customProductService: '',
    clientStatus: '',
    priority: '',
    source: '',
    referral: '',
    payment: '',
    notesInOT: '',
    labworksSupplier: '',
    comment: '',
};

const newPatient = reactive({ ...initialFormState });

const openAddModal = () => {
    submitError.value = '';
    clientNameMode.value = 'select';
    selectedCustomerId.value = '';
    onlineCustomerSearchQuery.value = '';
    isCustomerDropdownOpen.value = false;
    isAddModalOpen.value = true;
};

const closeAddModal = () => {
    isAddModalOpen.value = false;
    submitError.value = '';
    clientNameMode.value = 'select';
    selectedCustomerId.value = '';
    onlineCustomerSearchQuery.value = '';
    isCustomerDropdownOpen.value = false;
    Object.assign(newPatient, initialFormState);
};

const submitNewPatient = async () => {
    submitError.value = '';

    if (!newPatient.clientName.trim()) {
        submitError.value = 'Client Name is required.';
        return;
    }

    isSubmitting.value = true;

    const finalProductService = newPatient.productService === 'Others' 
    ? (newPatient.customProductService || null) 
    : (newPatient.productService || null);

    const payload = {
        patient_id: newPatient.id || null,
        agent: newPatient.agent || null,
        client_name: newPatient.clientName,
        quotes_given: newPatient.quotesGiven || null,
        date_of_appointment: newPatient.dateOfAppointment || null,
        deposit: newPatient.deposit ? parseFloat(newPatient.deposit) : null,
        product_service: finalProductService,
        client_status: newPatient.clientStatus || null,
        priority: newPatient.priority || null,
        source: newPatient.source || null,
        referral: newPatient.referral || null,
        payment: newPatient.payment || null,
        notes_in_ot: newPatient.notesInOT || null,
        labworks_supplier: newPatient.labworksSupplier || null,
        comment: newPatient.comment || null,
    };

    try {
        const response = await fetch('/api/patient-trackers', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
            },
            body: JSON.stringify(payload),
        });

        if (!response.ok) {
            const errData = await response.json();

            throw new Error(
                errData.message || 'Failed to create patient record.',
            );
        }

        await fetchPatientTrackers();
        closeAddModal();
        showToast('success', 'Patient successfully added');
    } catch (error: any) {
        console.error('Error submitting form:', error);
        submitError.value =
            error.message || 'An unexpected error occurred while saving.';
        showToast('error', submitError.value);
    } finally {
        isSubmitting.value = false;
    }
};
</script>

<template>
    <AdminLayout :tasks="tasks">
        <div class="relative flex h-screen overflow-hidden bg-[#F3F5F7] font-sans text-gray-900">
            <!-- Toast Notifications Container -->
            <div class="pointer-events-none fixed left-1/2 top-6 z-[60] flex w-full max-w-md -translate-x-1/2 flex-col gap-3 px-4">
                <!-- Success Toast -->
                <div v-if="toastSuccessMsg" class="pointer-events-auto flex w-full items-center justify-between rounded-lg border border-green-200 bg-green-50 p-4 shadow-lg transition-all duration-300">
                    <div class="flex items-center gap-3">
                        <span class="flex h-6 w-6 items-center justify-center rounded-full bg-green-100 text-green-600">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                        </span>
                        <p class="text-sm font-medium text-green-800">{{ toastSuccessMsg }}</p>
                    </div>
                    <button @click="toastSuccessMsg = ''" class="text-green-600 transition hover:text-green-800">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>

                <!-- Error Toast -->
                <div v-if="toastErrorMsg" class="pointer-events-auto flex w-full items-center justify-between rounded-lg border border-red-200 bg-red-50 p-4 shadow-lg transition-all duration-300">
                    <div class="flex items-center gap-3">
                        <span class="flex h-6 w-6 items-center justify-center rounded-full bg-red-100 text-red-600">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        </span>
                        <p class="text-sm font-medium text-red-800">{{ toastErrorMsg }}</p>
                    </div>
                    <button @click="toastErrorMsg = ''" class="text-red-600 transition hover:text-red-800">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
            </div>

            <div class="flex flex-1 flex-col overflow-hidden">
                <!-- Header -->
                <header class="flex items-center justify-between border-b border-gray-200 bg-white px-6 py-4 shadow-sm">
                    <div>
                        <h1 class="text-xl font-bold text-gray-800">Patient Tracker</h1>
                        <p class="mt-1 text-sm text-gray-500">Monitor patient submissions, statuses, and payments.</p>
                    </div>

                    <!-- Profile Menu -->
                    <div class="flex items-center gap-3">
                        <button class="rounded-lg bg-[#0E84D8] px-4 py-2 text-sm font-medium text-white transition hover:bg-[#1FA8F0]">
                            Export Report
                        </button>

                        <div class="relative-dropdown relative ml-2 border-l border-gray-200 pl-4">
                            <button
                                @click="toggleProfileMenu"
                                class="flex h-9 w-9 items-center justify-center rounded-full bg-blue-100 text-[#0E84D8] shadow-sm transition hover:bg-blue-200 focus:outline-none focus:ring-2 focus:ring-[#0E84D8] focus:ring-offset-2"
                            >
                                <span class="text-sm font-bold">A</span>
                            </button>

                            <div
                                v-if="isProfileMenuOpen"
                                class="absolute right-0 z-30 mt-2 w-48 rounded-lg border border-gray-200 bg-white py-1 shadow-xl"
                            >
                                <button
                                    @click="editProfile"
                                    class="flex w-full items-center gap-2 px-4 py-2 text-left text-sm text-gray-700 hover:bg-gray-50"
                                >
                                    <svg
                                        class="h-4 w-4 text-gray-500"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"
                                        ></path>
                                    </svg>
                                    Edit Profile
                                </button>
                                <div class="my-1 border-t border-gray-100"></div>
                                <button
                                    @click="logout"
                                    class="flex w-full items-center gap-2 px-4 py-2 text-left text-sm text-red-600 hover:bg-red-50"
                                >
                                    <svg
                                        class="h-4 w-4 text-red-500"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"
                                        ></path>
                                    </svg>
                                    Logout
                                </button>
                            </div>
                        </div>
                    </div>
                </header>

                <main class="flex-1 overflow-y-auto p-6">
                    <!-- Date Filter & Sub-Filters Bar -->
                    <div class="mb-6 flex flex-wrap items-center justify-between gap-4 rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                        <div class="flex flex-wrap items-center gap-2">
                            <button
                                @click="dateFilter = 'all'"
                                :class="['rounded-lg px-3.5 py-2 text-xs font-semibold transition', dateFilter === 'all' ? 'bg-[#0E84D8] text-white shadow-xs' : 'bg-gray-50 text-gray-600 hover:bg-gray-100 border border-gray-200']"
                            >
                                All Records
                            </button>
                            <button
                                @click="dateFilter = 'monthly'"
                                :class="['rounded-lg px-3.5 py-2 text-xs font-semibold transition', dateFilter === 'monthly' ? 'bg-[#0E84D8] text-white shadow-xs' : 'bg-gray-50 text-gray-600 hover:bg-gray-100 border border-gray-200']"
                            >
                                Monthly
                            </button>
                            <button
                                @click="dateFilter = 'quarterly'"
                                :class="['rounded-lg px-3.5 py-2 text-xs font-semibold transition', dateFilter === 'quarterly' ? 'bg-[#0E84D8] text-white shadow-xs' : 'bg-gray-50 text-gray-600 hover:bg-gray-100 border border-gray-200']"
                            >
                                Quarterly
                            </button>
                            <button
                                @click="dateFilter = 'yearly'"
                                :class="['rounded-lg px-3.5 py-2 text-xs font-semibold transition', dateFilter === 'yearly' ? 'bg-[#0E84D8] text-white shadow-xs' : 'bg-gray-50 text-gray-600 hover:bg-gray-100 border border-gray-200']"
                            >
                                Yearly
                            </button>
                        </div>

                        <!-- Sub-Filters (Year, Month, Quarter) -->
                        <div class="flex flex-wrap items-center gap-3">
                            <div v-if="dateFilter !== 'all'" class="flex items-center gap-1.5">
                                <span class="text-xs font-medium text-gray-500">Year:</span>
                                <select v-model="selectedYear" class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 focus:border-[#0E84D8] focus:outline-none">
                                    <option v-for="yr in availableYears" :key="yr" :value="yr">{{ yr }}</option>
                                </select>
                            </div>

                            <div v-if="dateFilter === 'monthly'" class="flex items-center gap-1.5">
                                <span class="text-xs font-medium text-gray-500">Month:</span>
                                <select v-model="selectedMonth" class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 focus:border-[#0E84D8] focus:outline-none">
                                    <option :value="0">January</option>
                                    <option :value="1">February</option>
                                    <option :value="2">March</option>
                                    <option :value="3">April</option>
                                    <option :value="4">May</option>
                                    <option :value="5">June</option>
                                    <option :value="6">July</option>
                                    <option :value="7">August</option>
                                    <option :value="8">September</option>
                                    <option :value="9">October</option>
                                    <option :value="10">November</option>
                                    <option :value="11">December</option>
                                </select>
                            </div>

                            <div v-if="dateFilter === 'quarterly'" class="flex items-center gap-1.5">
                                <span class="text-xs font-medium text-gray-500">Quarter:</span>
                                <select v-model="selectedQuarter" class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 focus:border-[#0E84D8] focus:outline-none">
                                    <option :value="1">Q1 (Jan - Mar)</option>
                                    <option :value="2">Q2 (Apr - Jun)</option>
                                    <option :value="3">Q3 (Jul - Sep)</option>
                                    <option :value="4">Q4 (Oct - Dec)</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Total Number of Patient Records Summary Cards Above Graphs -->
                    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="flex items-center justify-between rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wider text-gray-400">Total Records (Filtered)</p>
                                <p class="mt-1 text-2xl font-bold text-[#0E84D8]">{{ dateFilteredUsers.length }}</p>
                            </div>
                            <div class="rounded-full bg-blue-50 p-3 text-[#0E84D8]">
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                            </div>
                        </div>
                        <div class="flex items-center justify-between rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wider text-gray-400">Total All-Time Records</p>
                                <p class="mt-1 text-2xl font-bold text-gray-800">{{ users.length }}</p>
                            </div>
                            <div class="rounded-full bg-gray-100 p-3 text-gray-600">
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012-2m-6 9l2 2 4-4"></path></svg>
                            </div>
                        </div>
                    </div>

                    <!-- Full-Width Graphs Grid -->
                    <div class="mb-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
                        <!-- 1. Client Status Container -->
                        <div class="flex flex-col rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                            <div class="relative h-72 w-full">
                                <Bar :data="clientStatusChartData" :options="clientStatusOptions" />
                            </div>
                        </div>

                        <!-- 2. Appointments Container -->
                        <div class="flex flex-col rounded-xl border border-blue-200 bg-white p-5 shadow-sm">
                            <div class="relative h-72 w-full">
                                <Bar :data="appointmentsChartData" :options="appointmentsOptions" />
                            </div>
                        </div>

                        <!-- 3. Source Of Clients Container -->
                        <div class="flex flex-col rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                            <div class="relative h-72 w-full">
                                <Bar :data="sourceChartData" :options="sourceOptions" />
                            </div>
                        </div>

                        <!-- 4. Payment Type Container -->
                        <div class="flex flex-col rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                            <div class="relative h-72 w-full">
                                <Doughnut :data="paymentChartData" :options="paymentOptions" />
                            </div>
                        </div>
                    </div>

                    <!-- Recent Activity Section -->
                    <div class="mb-6 grid grid-cols-1">
                        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                            <div class="mb-4">
                                <h2 class="text-base font-bold text-gray-800">Recent Tracker Activity</h2>
                            </div>
                            <div class="space-y-4">
                                <div class="flex items-start gap-4 border-b border-gray-100 pb-4">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-green-100 text-green-600">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                    </span>
                                    <div>
                                        <p class="text-sm font-medium text-gray-900">Form Submitted</p>
                                        <p class="text-xs text-gray-500">John Doe submitted the Informed Consent Form.</p>
                                        <p class="mt-0.5 text-xs text-gray-400">10 mins ago</p>
                                    </div>
                                </div>
                                <div class="flex items-start gap-4 border-b border-gray-100 pb-4">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-blue-100 text-blue-600">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                    </span>
                                    <div>
                                        <p class="text-sm font-medium text-gray-900">Payment Received</p>
                                        <p class="text-xs text-gray-500">Jane Smith paid $50.00 deposit via Online Payment.</p>
                                        <p class="mt-0.5 text-xs text-gray-400">1 hour ago</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Table Section Below Graphs -->
                    <div class="mt-6 rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                        <h2 class="mb-5 text-base font-bold text-gray-800">
                            Patient Records
                        </h2>
                        <!-- Table Filters & Search Header -->
                        <div class="mb-4 flex flex-wrap items-center justify-between gap-4">
                            <button
                                @click="openAddModal"
                                class="rounded-lg bg-[#0E84D8] px-4 py-2 text-sm font-medium text-white transition hover:bg-[#1FA8F0] focus:outline-none focus:ring-2 focus:ring-[#0E84D8] focus:ring-offset-2"
                            >
                                Add patient
                            </button>
                            <div class="flex flex-wrap items-center gap-3">
                                <!-- Status Filter -->
                                <select v-model="selectedStatus" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-[#0E84D8] focus:outline-none">
                                    <option value="">All Statuses</option>
                                    <option value="FOLLOW UP">FOLLOW UP</option>
                                    <option value="ACCEPTED">ACCEPTED</option>
                                    <option value="RECALL">RECALL</option>
                                    <option value="NOT CONTINUE">NOT CONTINUE</option>
                                    <option value="ON REFERRAL ON GOING">ON REFERRAL ON GOING</option>
                                </select>

                                <!-- Priority Filter -->
                                <select v-model="selectedPriority" class="rounded-lg border border-gray-300 bg-white py-2 pl-3 pr-7 text-sm focus:border-[#0E84D8] focus:outline-none">
                                    <option value="">All Priorities</option>
                                    <option value="BOOKED">BOOKED</option>
                                    <option value="INSERTED">INSERTED</option>
                                    <option value="REFERRAL">REFERRAL</option>
                                    <option value="N/A">N/A</option>
                                </select>

                                <!-- Search Field -->
                                <input v-model="searchQuery" type="text" placeholder="Search patients..." class="rounded-lg border border-gray-300 px-4 py-2 text-sm focus:border-[#0E84D8] focus:outline-none"/>
                            </div>
                        </div>

                        <!-- Data Table Container matching MonthlyRecallList -->
                        <div class="flex-1 overflow-auto rounded-xl border border-gray-200 bg-white shadow-xs">
                            <table class="w-full border-collapse text-left text-xs text-gray-600">
                                <thead class="sticky top-0 bg-[#0E84D8] text-white uppercase font-semibold tracking-wider z-10">
                                    <tr>
                                        <th class="p-3 border-r border-[#0b6cb8] text-center w-12">
                                            <input type="checkbox" :checked="isAllSelected" @change="toggleSelectAll" class="rounded border-gray-300 text-[#0E84D8] focus:ring-[#0E84D8]" />
                                        </th>
                                        <th v-for="col in visibleColumns" :key="col.key" @click="sortBy(col.key)" class="p-3 border-r border-[#0b6cb8] group cursor-pointer select-none whitespace-nowrap transition hover:bg-[#0b6cb8]">
                                            <div class="flex items-center justify-between gap-1.5">
                                                <span>{{ col.label }}</span>
                                                <span class="text-xs text-white/70">
                                                    <template v-if="sortKey === col.key">
                                                        <span v-if="sortOrder === 'asc'">▲</span>
                                                        <span v-else>▼</span>
                                                    </template>
                                                    <template v-else>
                                                        <span class="opacity-0 group-hover:opacity-100">⇅</span>
                                                    </template>
                                                </span>
                                            </div>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    <tr v-for="user in filteredUsers" :key="user.id" class="hover:bg-[#58C8F4]/10 transition">
                                        <td class="p-3 border-r border-gray-200 text-center" @click.stop>
                                            <input type="checkbox" :value="user.id" v-model="selectedUserIds" class="rounded border-gray-300 text-[#0E84D8] focus:ring-[#0E84D8]" />
                                        </td>
                                        <td v-for="col in visibleColumns" :key="col.key" class="p-3 border-r border-gray-200 whitespace-nowrap text-gray-700 cursor-text transition-colors" @dblclick="startEdit(user, col.key)">
                                            <!-- Inline Editing Form -->
                                            <template v-if="editing.id === user.id && editing.key === col.key">
                                                <select v-if="['quotes_given', 'notes_in_ot'].includes(col.key)" v-model="editValue" v-focus @change="saveEdit(user)" @blur="saveEdit(user)" @keyup.esc="cancelEdit" class="w-full min-w-[100px] rounded border-[#0E84D8] bg-white px-2 py-1 text-xs text-gray-900 shadow-sm ring-1 ring-inset ring-[#0E84D8] focus:outline-none">
                                                    <option value="">Select...</option>
                                                    <option value="Yes">Yes</option>
                                                    <option value="No">No</option>
                                                </select>

                                                <select v-else-if="Object.keys(dropdownOptions).includes(col.key)" v-model="editValue" v-focus @change="saveEdit(user)" @blur="saveEdit(user)" @keyup.esc="cancelEdit" class="w-full min-w-[140px] rounded border-[#0E84D8] bg-white px-2 py-1 text-xs text-gray-900 shadow-sm ring-1 ring-inset ring-[#0E84D8] focus:outline-none">
                                                    <option value="">Select...</option>
                                                    <option v-for="opt in dropdownOptions[col.key]" :key="opt" :value="opt">{{ opt }}</option>
                                                </select>

                                                <select v-else-if="col.key === 'product_service'" v-model="editValue" v-focus @change="saveEdit(user)" @blur="saveEdit(user)" @keyup.esc="cancelEdit" class="w-full min-w-[140px] rounded border-[#0E84D8] bg-white px-2 py-1 text-xs text-gray-900 shadow-sm ring-1 ring-inset ring-[#0E84D8] focus:outline-none">
                                                    <option value="">Select...</option>
                                                    <option v-for="service in productServices" :key="service.id" :value="service.name">
                                                        {{ service.name }}
                                                    </option>
                                                    <option value="Others">Others</option>
                                                </select>

                                                <input v-else-if="col.key === 'date_of_appointment'" type="date" v-model="editValue" v-focus @blur="saveEdit(user)" @keyup.enter="saveEdit(user)" @keyup.esc="cancelEdit" class="w-full min-w-[130px] rounded border-[#0E84D8] bg-white px-2 py-1 text-xs text-gray-900 shadow-sm ring-1 ring-inset ring-[#0E84D8] focus:outline-none"/>

                                                <input v-else type="text" v-model="editValue" v-focus @blur="saveEdit(user)" @keyup.enter="saveEdit(user)" @keyup.esc="cancelEdit" class="w-full min-w-[120px] rounded border-[#0E84D8] bg-white px-2 py-1 text-xs text-gray-900 shadow-sm ring-1 ring-inset ring-[#0E84D8] focus:outline-none"/>
                                            </template>

                                            <!-- Read-only Display -->
                                            <template v-else>
                                                <template v-if="col.key === 'client_status' || col.key === 'patient_status'">
                                                    <span :class="['px-2 py-1 rounded text-[10px] font-bold tracking-wide text-white', getStatusClass(user[col.key])]">
                                                        {{ user[col.key] || 'Submitted' }}
                                                    </span>
                                                </template>
                                                <template v-else-if="user[col.key] === true || user[col.key] === '1'">Yes</template>
                                                <template v-else-if="user[col.key] === false || user[col.key] === '0'">No</template>
                                                <template v-else-if="col.key === 'date_of_appointment'">{{ formatDate(user[col.key]) }}</template>
                                                <template v-else-if="col.key === 'client_name'">
                                                    <span class="font-bold text-gray-900">{{ user[col.key] || '-' }}</span>
                                                </template>
                                                <template v-else-if="col.key === 'patient_id'">
                                                    <span class="font-medium text-gray-700">{{ user[col.key] || '-' }}</span>
                                                </template>
                                                <template v-else>{{ user[col.key] || '-' }}</template>
                                            </template>
                                        </td>
                                    </tr>
                                    <tr v-if="isLoading">
                                        <td :colspan="visibleColumns.length + 1" class="py-12 text-center text-gray-400">Loading patient records...</td>
                                    </tr>
                                    <tr v-else-if="filteredUsers.length === 0">
                                        <td :colspan="visibleColumns.length + 1" class="py-12 text-center text-gray-400">No patient records found matching your filters.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </main>
            </div>

            <!-- Add Patient Modal -->
            <div v-if="isAddModalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 sm:p-6">
                <div class="flex w-full max-w-4xl flex-col overflow-hidden rounded-xl bg-white shadow-xl" style="max-height: 90vh">
                    <div class="flex items-center justify-between border-b border-gray-200 p-6 pb-4">
                        <h3 class="text-lg font-bold text-gray-900">Add New Patient Tracker Record</h3>
                        <button @click="closeAddModal" class="text-gray-400 transition hover:text-gray-600">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                        </button>
                    </div>

                    <div class="flex-1 overflow-y-auto p-6 pt-4">
                        <div v-if="submitError" class="mb-4 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-600">{{ submitError }}</div>

                        <form id="addPatientForm" @submit.prevent="submitNewPatient" class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Patient ID</label>
                                <input 
                                    v-model="newPatient.id" 
                                    disabled
                                    type="text" 
                                    placeholder="e.g. PT-1001" 
                                    class="w-full rounded-lg border border-gray-300 px-4 py-2 text-sm focus:border-[#0E84D8] focus:outline-none focus:ring-1 focus:ring-[#0E84D8] disabled:cursor-not-allowed disabled:bg-gray-100 disabled:text-gray-500"
                                />
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Agent</label>
                                <input v-model="newPatient.agent" type="text" class="w-full rounded-lg border border-gray-300 px-4 py-2 text-sm focus:border-[#0E84D8] focus:outline-none focus:ring-1 focus:ring-[#0E84D8]"/>
                            </div>

                            <div>
                                <div class="mb-1 flex items-center justify-between">
                                    <label class="block text-sm font-medium text-gray-700">
                                        Client Name <span class="text-red-500">*</span>
                                    </label>
                                    <div class="flex items-center gap-3 text-xs">
                                        <label class="inline-flex cursor-pointer items-center gap-1.5 text-gray-600 hover:text-gray-900">
                                            <input type="radio" v-model="clientNameMode" value="select" class="text-[#0E84D8] focus:ring-[#0E84D8]"/> Select from online form
                                        </label>
                                        <label class="inline-flex cursor-pointer items-center gap-1.5 text-gray-600 hover:text-gray-900">
                                            <input type="radio" v-model="clientNameMode" value="manual" class="text-[#0E84D8] focus:ring-[#0E84D8]"/> Type manually
                                        </label>
                                    </div>
                                </div>

                                <div v-if="clientNameMode === 'select'" class="relative">
                                    <button type="button" @click="isCustomerDropdownOpen = !isCustomerDropdownOpen" class="flex w-full items-center justify-between rounded-lg border border-gray-300 bg-white px-4 py-2 text-left text-sm shadow-sm focus:border-[#0E84D8] focus:outline-none focus:ring-1 focus:ring-[#0E84D8]">
                                        <span :class="selectedCustomer ? 'text-gray-900 font-medium' : 'text-gray-500'">{{ selectedCustomerDisplayText }}</span>
                                        <svg class="h-4 w-4 text-gray-400 transition-transform duration-200" :class="{ 'rotate-180': isCustomerDropdownOpen }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                                    </button>

                                    <div v-if="isCustomerDropdownOpen" class="absolute left-0 right-0 top-full z-20 mt-1 flex max-h-60 flex-col overflow-hidden rounded-lg border border-gray-200 bg-white shadow-lg">
                                        <div class="border-b border-gray-100 bg-gray-50 p-2">
                                            <div class="relative">
                                                <input v-model="onlineCustomerSearchQuery" type="text" placeholder="Search entry by name, email, or ID..." class="w-full rounded-md border border-gray-300 py-1.5 pl-8 pr-3 text-xs focus:border-[#0E84D8] focus:outline-none focus:ring-1 focus:ring-[#0E84D8]" @click.stop/>
                                                <svg class="absolute left-2.5 top-2 h-3.5 w-3.5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                                            </div>
                                        </div>

                                        <ul class="max-h-48 overflow-y-auto py-1 text-sm text-gray-700">
                                            <li v-if="filteredOnlineCustomers.length === 0" class="px-4 py-3 text-center text-xs text-gray-500">No matching entries found</li>
                                            <li v-for="customer in filteredOnlineCustomers" :key="customer.id" @click="selectCustomer(customer)" :class="['cursor-pointer px-4 py-2 transition-colors hover:bg-blue-50 hover:text-[#0E84D8]', String(selectedCustomerId) === String(customer.id) ? 'bg-blue-50 font-semibold text-[#0E84D8]' : '']">
                                                <div class="flex items-center justify-between">
                                                    <span>Entry {{ String(customer.id).padStart(4, '0') }} - {{ customer.first_name }} {{ customer.last_name }}</span>
                                                    <span v-if="customer.email" class="text-xs text-gray-400">{{ customer.email }}</span>
                                                </div>
                                            </li>
                                        </ul>
                                    </div>
                                    <div v-if="isCustomerDropdownOpen" class="fixed inset-0 z-10" @click="isCustomerDropdownOpen = false"></div>
                                </div>
                                <div v-else>
                                    <input v-model="newPatient.clientName" type="text" required placeholder="Enter client name..." class="w-full rounded-lg border border-gray-300 px-4 py-2 text-sm focus:border-[#0E84D8] focus:outline-none focus:ring-1 focus:ring-[#0E84D8]"/>
                                </div>
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Quotes Given?</label>
                                <select v-model="newPatient.quotesGiven" class="w-full rounded-lg border border-gray-300 px-4 py-2 text-sm focus:border-[#0E84D8] focus:outline-none focus:ring-1 focus:ring-[#0E84D8]">
                                    <option value="">Select...</option>
                                    <option value="Yes">Yes</option>
                                    <option value="No">No</option>
                                </select>
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Date of Appointment</label>
                                <input v-model="newPatient.dateOfAppointment" type="date" class="w-full rounded-lg border border-gray-300 px-4 py-2 text-sm focus:border-[#0E84D8] focus:outline-none focus:ring-1 focus:ring-[#0E84D8]"/>
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Deposit</label>
                                <input v-model="newPatient.deposit" type="number" step="0.01" placeholder="0.00" class="w-full rounded-lg border border-gray-300 px-4 py-2 text-sm focus:border-[#0E84D8] focus:outline-none focus:ring-1 focus:ring-[#0E84D8]"/>
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Product/Service</label>
                                <select v-model="newPatient.productService" class="w-full rounded-lg border border-gray-300 px-4 py-2 text-sm focus:border-[#0E84D8] focus:outline-none focus:ring-1 focus:ring-[#0E84D8]">
                                    <option value="">Select...</option>
                                    <option v-for="service in productServices" :key="service.id" :value="service.name">{{ service.name }}</option>
                                    <option value="Others">Others</option>
                                </select>
                                <div v-if="newPatient.productService === 'Others'" class="mt-2 flex gap-2">
                                    <input v-model="newPatient.customProductService" type="text" placeholder="Type new product/service" class="w-full rounded-lg border border-gray-300 px-4 py-2 text-sm focus:border-[#0E84D8] focus:outline-none focus:ring-1 focus:ring-[#0E84D8]"/>
                                    <button type="button" @click="saveCustomService" :disabled="isSavingService || !newPatient.customProductService?.trim()" class="shrink-0 rounded-lg bg-gray-100 px-3 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-200 focus:outline-none focus:ring-2 focus:ring-gray-200 disabled:opacity-50">
                                        <span v-if="isSavingService">Saving...</span><span v-else>Save Option</span>
                                    </button>
                                </div>
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Client Status</label>
                                <select v-model="newPatient.clientStatus" class="w-full rounded-lg border border-gray-300 px-4 py-2 text-sm focus:border-[#0E84D8] focus:outline-none focus:ring-1 focus:ring-[#0E84D8]">
                                    <option value="">Select...</option>
                                    <option value="FOLLOW UP">FOLLOW UP</option>
                                    <option value="ACCEPTED">ACCEPTED</option>
                                    <option value="RECALL">RECALL</option>
                                    <option value="NOT CONTINUE">NOT CONTINUE</option>
                                    <option value="ON REFERRAL ON GOING">ON REFERRAL ON GOING</option>
                                </select>
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Priority</label>
                                <select v-model="newPatient.priority" class="w-full rounded-lg border border-gray-300 px-4 py-2 text-sm focus:border-[#0E84D8] focus:outline-none focus:ring-1 focus:ring-[#0E84D8]">
                                    <option value="">Select...</option>
                                    <option value="BOOKED">BOOKED</option>
                                    <option value="INSERTED">INSERTED</option>
                                    <option value="REFERRAL">REFERRAL</option>
                                    <option value="N/A">N/A</option>
                                </select>
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Source</label>
                                <select v-model="newPatient.source" class="w-full rounded-lg border border-gray-300 px-4 py-2 text-sm focus:border-[#0E84D8] focus:outline-none focus:ring-1 focus:ring-[#0E84D8]">
                                    <option value="">Select...</option>
                                    <option value="Direct Phone">Direct Phone</option>
                                    <option value="Facebook">Facebook</option>
                                    <option value="Referral">Referral</option>
                                    <option value="Recall Review">Recall Review</option>
                                    <option value="Transfer Case">Transfer Case</option>
                                    <option value="Website">Website</option>
                                    <option value="Mission Australia">Mission Australia</option>
                                </select>
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Referral</label>
                                <select v-model="newPatient.referral" class="w-full rounded-lg border border-gray-300 px-4 py-2 text-sm focus:border-[#0E84D8] focus:outline-none focus:ring-1 focus:ring-[#0E84D8]">
                                    <option value="">Select...</option>
                                    <option value="Local GDP">Local GDP</option>
                                    <option value="Sophie Mougus">Sophie Mougus</option>
                                    <option value="Dr . Nathan Vujich">Dr . Nathan Vujich</option>
                                    <option value="Dr. David Thean">Dr. David Thean</option>
                                    <option value="Pending for Bt">Pending for Bt</option>
                                    <option value="For follow up">For follow up</option>
                                    <option value="NA">NA</option>
                                </select>
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Payment</label>
                                <select v-model="newPatient.payment" class="w-full rounded-lg border border-gray-300 px-4 py-2 text-sm focus:border-[#0E84D8] focus:outline-none focus:ring-1 focus:ring-[#0E84D8]">
                                    <option value="">Select...</option>
                                    <option value="Upfront -Pending">Upfront -Pending</option>
                                    <option value="Upfront Paid">Upfront Paid</option>
                                    <option value="Denticare Pending">Denticare Pending</option>
                                    <option value="Denticare Added">Denticare Added</option>
                                    <option value="Customer Payment Plan">Customer Payment Plan</option>
                                    <option value="Not sure">Not sure</option>
                                    <option value="N/A">N/A</option>
                                </select>
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Notes In OT?</label>
                                <select v-model="newPatient.notesInOT" class="w-full rounded-lg border border-gray-300 px-4 py-2 text-sm focus:border-[#0E84D8] focus:outline-none focus:ring-1 focus:ring-[#0E84D8]">
                                    <option value="">Select...</option>
                                    <option value="Yes">Yes</option>
                                    <option value="No">No</option>
                                </select>
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Labworks/Supplier</label>
                                <select v-model="newPatient.labworksSupplier" class="w-full rounded-lg border border-gray-300 px-4 py-2 text-sm focus:border-[#0E84D8] focus:outline-none focus:ring-1 focus:ring-[#0E84D8]">
                                    <option value="">Select...</option>
                                    <option value="Angel Aligner">Angel Aligner</option>
                                    <option value="Invisalign">Invisalign</option>
                                    <option value="Spark Aligners">Spark Aligners</option>
                                    <option value="Nguyen Lab">Nguyen Lab</option>
                                    <option value="Ari Archform">Ari Archform</option>
                                    <option value="Franz">Franz</option>
                                    <option value="Orthoshop">Orthoshop</option>
                                </select>
                            </div>

                            <div class="col-span-1 md:col-span-2">
                                <label class="mb-1 block text-sm font-medium text-gray-700">Comment</label>
                                <textarea v-model="newPatient.comment" rows="3" class="w-full rounded-lg border border-gray-300 px-4 py-2 text-sm focus:border-[#0E84D8] focus:outline-none focus:ring-1 focus:ring-[#0E84D8]"></textarea>
                            </div>
                        </form>
                    </div>

                    <div class="flex justify-end gap-3 border-t border-gray-200 p-6 pt-4">
                        <button @click="closeAddModal" type="button" :disabled="isSubmitting" class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-gray-200 disabled:opacity-50">
                            Cancel
                        </button>
                        <button type="submit" form="addPatientForm" :disabled="isSubmitting" class="inline-flex items-center gap-2 rounded-lg bg-[#0E84D8] px-4 py-2 text-sm font-medium text-white transition hover:bg-[#1FA8F0] focus:outline-none focus:ring-2 focus:ring-[#0E84D8] focus:ring-offset-2 disabled:opacity-50">
                            <span v-if="isSubmitting">Saving...</span>
                            <span v-else>Save Patient</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>