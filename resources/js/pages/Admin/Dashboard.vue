<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { ref, computed, onMounted, onUnmounted } from 'vue';
import AdminLayout from '@/Components/AdminLayout.vue';

const page = usePage();
const tasks = computed(() => (page.props.auth as any)?.tasks || []);

// State Management
const users = ref<any[]>([]);
const searchQuery = ref('');
const isLoading = ref(true);
const isProfileMenuOpen = ref(false); // Used for new profile menu

// Image Lightbox Modal State
const previewImage = ref<string | null>(null);

// Context Menu State
const contextMenu = ref({
    isOpen: false,
    x: 0,
    y: 0,
    user: null as any,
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
const isSidebarActionMenuOpen = ref(false); // Added for the new Kebab menu

// Multi-selection State
const selectedUserIds = ref<number[]>([]);

// Filter State
const availableStatuses = ['Submitted', 'Downloaded', 'Incomplete'];
const selectedStatuses = ref<string[]>([]);
const filterSearch = ref('');

// Sort State
const sortKey = ref<string>('id');
const sortOrder = ref<'asc' | 'desc'>('desc');

// Columns Config & Visibility State - (Expanded to include all fetched details)
const allColumns = [
    { key: 'id', label: 'ID' },
    { key: 'patient_status', label: 'Status' },
    { key: 'first_name', label: 'First Name' },
    { key: 'last_name', label: 'Last Name' },
    { key: 'sex', label: 'Sex' },
    { key: 'dob', label: 'DOB' },
    { key: 'mobile_number', label: 'Mobile' },
    { key: 'email', label: 'Email' },
    { key: 'general_dentist', label: 'General Dentist' },
    { key: 'is_financially_responsible', label: 'Financially Responsible' },
    { key: 'familial_status', label: 'Familial Status' },
    { key: 'mailing_address_line1', label: 'Address Line 1' },
    { key: 'mailing_address_line2', label: 'Address Line 2' },
    { key: 'mailing_address_suburb', label: 'Suburb' },
    { key: 'mailing_address_postcode', label: 'Post Code' },
    { key: 'insurance_company', label: 'Insurance Company' },
    { key: 'insurance_hospital_cover', label: 'Hospital Cover' },
    { key: 'insurance_ortho_cover', label: 'Ortho Cover' },
    { key: 'primary_party_relationship', label: 'Primary Party Rel.' },
    { key: 'primary_party_first_name', label: 'Primary Party First Name' },
    { key: 'primary_party_last_name', label: 'Primary Party Last Name' },
    { key: 'primary_party_mobile', label: 'Primary Party Mobile' },
    { key: 'secondary_party_relationship', label: 'Secondary Party Rel.' },
    { key: 'secondary_party_first_name', label: 'Secondary Party First Name' },
    { key: 'secondary_party_last_name', label: 'Secondary Party Last Name' },
    { key: 'secondary_party_mobile', label: 'Secondary Party Mobile' },
    { key: 'additional_notes', label: 'Additional Notes' },
];

// Display the basic core columns by default to keep the initial load clean
const visibleColumnKeys = ref<string[]>(allColumns.map((col) => col.key));

const visibleColumns = computed(() => {
    return allColumns.filter((col) =>
        visibleColumnKeys.value.includes(col.key),
    );
});

// Consent Forms Configuration
const consentSections = [
    { title: 'FINANCIAL CONSENT FORM', key: 'financialConsent1' },
    { title: 'INFORMED CONSENT FORM', key: 'informedConsent' },
    { title: 'FINANCIAL CONSENT', key: 'financialConsent2' },
    { title: 'APPOINTMENT POLICY', key: 'appointmentPolicy' },
];

// Medical Conditions Configuration
const medicalConditionsConfig = [
    {
        id: 'heartProblems',
        label: 'History of Heart Problems or Heart Surgery',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
    {
        id: 'bloodPressure',
        label: 'Blood Pressure problems',
        extraType: 'select',
        extraLabel: 'Type:',
        options: [
            'High blood pressure under control with medications',
            'High blood pressure NOT under control',
            'Low blood pressure under control with medications',
            'Low blood pressure NOT under control',
        ],
    },
    {
        id: 'excessiveBruising',
        label: 'Excessive Bruising or Bleeding',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
    {
        id: 'anaemia',
        label: 'Anaemia',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
    {
        id: 'hepatitis',
        label: 'Hepatitis, Jaundice, or Liver Disease',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
    {
        id: 'kidneyDisease',
        label: 'Kidney Disease',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
    { id: 'diabetes', label: 'Diabetes', extraType: 'diabetes' },
    {
        id: 'boneDisorders',
        label: 'Bone Disorders (including Osteoporosis)',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
    {
        id: 'jointSwelling',
        label: 'Joint swelling or pain (including Arthritis)',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
    {
        id: 'epilepsy',
        label: 'Epilepsy / Seizures / Fainting / Dizziness',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
    {
        id: 'thyroid',
        label: 'Thyroid Problems (including Goitre)',
        extraType: 'select',
        extraLabel: 'Type:',
        options: [
            'Hyper/over-active thyroid',
            'Hypo/under-active thyroid',
            'Other',
        ],
    },
    {
        id: 'tuberculosis',
        label: 'Tuberculosis / Asthma / Bronchitis / Lung Conditions',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
    {
        id: 'anxiety',
        label: 'Anxiety / Depression',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
    {
        id: 'cancer',
        label: 'Cancer or malignancy of any kind',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
    {
        id: 'chemotherapy',
        label: 'Chemotherapy / Radiation therapy',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
    {
        id: 'transplantedOrgan',
        label: 'Transplanted organ / bone marrow / stem cells',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
    {
        id: 'sleepApnoea',
        label: 'Sleep Apnoea / Snoring / Breathing Issues',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
    { id: 'speechProblems', label: 'Speech problems', extraType: 'speech' },
    {
        id: 'tonsilsRemoved',
        label: 'Tonsils Removed',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
    {
        id: 'adenoidsRemoved',
        label: 'Adenoids Removed',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
    {
        id: 'nasalObstruction',
        label: 'Nasal Obstruction',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
    {
        id: 'earaches',
        label: 'Earaches',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
];

const dentalQuestions: Record<string, any> = {
    significantInjuries: {
        label: 'Significant injuries to the face, mouth, or teeth?',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
    thumbSucking: {
        label: 'Thumb-sucking, finger or tongue habit?',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
    grindTeeth: {
        label: 'Grind teeth/sore jaw/clench?',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
    frequentBlisters: {
        label: 'Frequent blisters/canker sores?',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
    extensiveDecay: {
        label: 'Extensive decay',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
    previousExtractions: {
        label: 'Previous dental extractions',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
    difficultySwallowing: {
        label: 'Difficulty swallowing or chewing',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
    painClicking: {
        label: 'Pain or clicking of jaw',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
    wisdomTeeth: {
        label: 'Are any of the inside wisdom teeth hot, cold, or highly loose/sensitive?',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
    seeDentist: {
        label: 'Does the patient see a General Dentist regularly?',
        extraType: 'date',
        extraLabel: 'Approximate date of last visit:',
        alwaysShowExtra: true,
    },
    xrays6Months: { label: 'Have X-rays been taken within the last 6 months?' },
    seenOrthodontist: {
        label: 'Has the patient seen an Orthodontist before?',
        extraType: 'text',
        extraLabel: 'Details (Who, When, Status):',
    },
};

const photoFields = {
    frontal: 'Frontal face (lips relaxed/mouth closed)',
    smile: 'Smile face',
    side: 'Side View of Right side of face',
    teethFront: 'Teeth biting together from Front',
    teethRight: 'Teeth biting together from Right side',
    teethLeft: 'Teeth biting together from Left side',
    teethUpper: 'Upper teeth',
    teethLower: 'Lower teeth',
    xray1: 'X-ray 1 (Panorex/opg)',
    xray2: 'X-ray 2 (Side view of head/ceplametric)',
    referral: 'Picture of your referral (if you have one)',
};

// Profile Menu Handlers
const editProfile = () => {
    isProfileMenuOpen.value = false;
    router.visit('/admin/profile');
};

const logout = () => {
    isProfileMenuOpen.value = false;
    router.post('/admin/logout');
};

const fetchCustomers = async () => {
    isLoading.value = true;

    try {
        const response = await fetch('/api/customers');

        if (!response.ok) {
            throw new Error('Failed to fetch data');
        }

        const data = await response.json();
        users.value = Array.isArray(data) ? data : data.data || [];
    } catch (error) {
        console.error('Error fetching customers:', error);
        users.value = [];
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
    isSidebarActionMenuOpen.value = false; // Close kebab menu on outside click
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

    if (menu === 'filter') {
        isFilterOpen.value = !currentState;
    }

    if (menu === 'sort') {
        isSortOpen.value = !currentState;
    }

    if (menu === 'columns') {
        isColumnsOpen.value = !currentState;
    }

    if (menu === 'actions') {
        isActionsOpen.value = !currentState;
    }

    if (menu === 'profile') {
        isProfileMenuOpen.value = !currentState;
    }
};

const handleClickOutside = (e: MouseEvent) => {
    if (contextMenu.value.isOpen) {
        contextMenu.value.isOpen = false;
    }

    const target = e.target as HTMLElement;

    if (!target.closest('.relative-dropdown')) {
        closeAllDropdowns();
    }
};

onMounted(() => {
    fetchCustomers();
    document.addEventListener('click', handleClickOutside);
});

onUnmounted(() => {
    document.removeEventListener('click', handleClickOutside);
});

// Selection Logic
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
const exportToExcel = () => {
    if (!filteredUsers.value.length) {
        return;
    }

    const exportData = selectedUserIds.value.length
        ? filteredUsers.value.filter((u) =>
              selectedUserIds.value.includes(u.id),
          )
        : filteredUsers.value;

    let tableHtml = '<table border="1"><thead><tr>';
    visibleColumns.value.forEach((col) => {
        tableHtml += `<th style="background-color: #f3f4f6; font-weight: bold;">${col.label}</th>`;
    });
    tableHtml += '</tr></thead><tbody>';

    exportData.forEach((user) => {
        tableHtml += '<tr>';
        visibleColumns.value.forEach((col) => {
            const val = user[col.key] ?? '';
            tableHtml += `<td>${String(val)}</td>`;
        });
        tableHtml += '</tr>';
    });
    tableHtml += '</tbody></table>';

    const excelTemplate = `
        <html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
        <head>
            <!--[if gte mso 9]>
            <xml>
                <x:ExcelWorkbook>
                    <x:ExcelWorksheets>
                        <x:ExcelWorksheet>
                            <x:Name>Patient Submissions</x:Name>
                            <x:WorksheetOptions>
                                <x:DisplayGridlines/>
                            </x:WorksheetOptions>
                        </x:ExcelWorksheet>
                    </x:ExcelWorksheets>
                </x:ExcelWorkbook>
            </xml>
            <![endif]-->
            <meta http-equiv="content-type" content="text/plain; charset=UTF-8"/>
        </head>
        <body>
            ${tableHtml}
        </body>
        </html>
    `;

    const blob = new Blob(['\ufeff' + excelTemplate], {
        type: 'application/vnd.ms-excel;charset=utf-8;',
    });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.setAttribute(
        'download',
        `patient_submissions_${new Date().toISOString().slice(0, 10)}.xls`,
    );
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    URL.revokeObjectURL(url);
    isActionsOpen.value = false;
};

const exportToCSV = () => {
    if (!filteredUsers.value.length) {
        return;
    }

    const exportData = selectedUserIds.value.length
        ? filteredUsers.value.filter((u) =>
              selectedUserIds.value.includes(u.id),
          )
        : filteredUsers.value;

    const headers = visibleColumns.value.map((col) => col.label).join(',');
    const rows = exportData.map((user) =>
        visibleColumns.value
            .map((col) => {
                const val = user[col.key] ?? '';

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
        `patient_submissions_${new Date().toISOString().slice(0, 10)}.csv`,
    );
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    isActionsOpen.value = false;
};

const handleSidebarExportCSV = () => {
    isSidebarActionMenuOpen.value = false;

    if (!sidebar.value.data) {
        return;
    }

    const data = sidebar.value.data;
    const headers = allColumns.map((col) => col.label).join(',');
    const row = allColumns
        .map((col) => {
            const val = data[col.key] ?? '';

            return `"${String(val).replace(/"/g, '""')}"`;
        })
        .join(',');

    const csvContent =
        'data:text/csv;charset=utf-8,' + [headers, row].join('\n');
    const encodedUri = encodeURI(csvContent);
    const link = document.createElement('a');
    link.setAttribute('href', encodedUri);
    link.setAttribute(
        'download',
        `patient_${data.id}_${data.first_name}_${data.last_name}_${new Date().toISOString().slice(0, 10)}.csv`,
    );
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
};

const bulkUpdateStatus = async (newStatus: string) => {
    if (!selectedUserIds.value.length) {
        return;
    }

    users.value.forEach((u) => {
        if (selectedUserIds.value.includes(u.id)) {
            u.patient_status = newStatus;
        }
    });

    try {
        await Promise.all(
            selectedUserIds.value.map((id) =>
                fetch(`/api/customers/${id}`, {
                    method: 'PATCH',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ patient_status: newStatus }),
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
const openContextMenu = (event: MouseEvent, user: any) => {
    contextMenu.value = {
        isOpen: true,
        x: event.clientX,
        y: event.clientY,
        user: user,
    };
};

const updateStatus = async (newStatus: string) => {
    if (contextMenu.value.user) {
        const user = contextMenu.value.user;
        user.patient_status = newStatus;

        try {
            await fetch(`/api/customers/${user.id}`, {
                method: 'PATCH',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ patient_status: newStatus }),
            });
        } catch (e) {
            console.error('Failed to update status on server:', e);
        }
    }

    contextMenu.value.isOpen = false;
};

// Sidebar Handlers
const openSidebar = (user: any) => {
    const raw = JSON.parse(JSON.stringify(user));

    const getImageUrl = (path: string | null | undefined) => {
        if (!path) {
            return null;
        }

        if (path.startsWith('http') || path.startsWith('data:')) {
            return path;
        }

        return `/storage/${path}`;
    };

    // Map Photos
    const mappedPhotos: any = {};

    if (raw.photos) {
        if (raw.photos.frontal) {
            mappedPhotos.frontal = getImageUrl(raw.photos.frontal);
        }

        if (raw.photos.smile) {
            mappedPhotos.smile = getImageUrl(raw.photos.smile);
        }

        if (raw.photos.side) {
            mappedPhotos.side = getImageUrl(raw.photos.side);
        }

        if (raw.photos.teeth_front) {
            mappedPhotos.teethFront = getImageUrl(raw.photos.teeth_front);
        }

        if (raw.photos.teeth_right) {
            mappedPhotos.teethRight = getImageUrl(raw.photos.teeth_right);
        }

        if (raw.photos.teeth_left) {
            mappedPhotos.teethLeft = getImageUrl(raw.photos.teeth_left);
        }

        if (raw.photos.teeth_upper) {
            mappedPhotos.teethUpper = getImageUrl(raw.photos.teeth_upper);
        }

        if (raw.photos.teeth_lower) {
            mappedPhotos.teethLower = getImageUrl(raw.photos.teeth_lower);
        }

        if (raw.photos.xray_1) {
            mappedPhotos.xray1 = getImageUrl(raw.photos.xray_1);
        }

        if (raw.photos.xray_2) {
            mappedPhotos.xray2 = getImageUrl(raw.photos.xray_2);
        }

        if (raw.photos.referral) {
            mappedPhotos.referral = getImageUrl(raw.photos.referral);
        }
    }

    // Map Medical History
    const mappedMedical: any = {};
    const medHistory = raw.medical_history || {};
    medicalConditionsConfig.forEach((cond) => {
        const snakeKey = cond.id.replace(
            /[A-Z]/g,
            (letter) => `_${letter.toLowerCase()}`,
        );
        mappedMedical[cond.id] = {
            checked: !!medHistory[snakeKey],
            details: medHistory[`${snakeKey}_details`] || '',
            type: medHistory[`${snakeKey}_type`] || '',
            status: medHistory[`${snakeKey}_status`] || '',
        };
    });

    // Map Dental History
    const mappedDental: any = {};
    const denHistory = raw.dental_history || {};
    Object.keys(dentalQuestions).forEach((key) => {
        let snakeKey = key.replace(
            /[A-Z]/g,
            (letter) => `_${letter.toLowerCase()}`,
        );

        if (key === 'xrays6Months') {
            snakeKey = 'xrays_6_months';
        }

        mappedDental[key] = denHistory[snakeKey] ? 'Yes' : 'No';
        mappedDental[`${key}Details`] = denHistory[`${snakeKey}_details`] || '';
    });
    mappedDental.lastDentistVisit = denHistory.last_dentist_visit || '';

    sidebar.value.data = {
        ...raw,
        id: raw.id,
        is_read: raw.is_read || false,
        first_name: raw.first_name || '',
        last_name: raw.last_name || '',
        patient_status: raw.patient_status || 'Submitted',
        sex: raw.sex || '',
        dob: raw.dob || '',
        mobile_number: raw.mobile_number || '',
        email: raw.email || '',
        financially_responsible: raw.is_financially_responsible ? 'Yes' : 'No',
        general_dentist: raw.general_dentist || '',
        familial_status: raw.familial_status || '',
        allergies: raw.medical_history?.allergies || raw.allergies || '',
        medications: raw.medical_history?.medications || raw.medications || '',
        additional_notes: raw.additional_notes || '',
        mailing_address: {
            line1: raw.mailing_address_line1 || '',
            line2: raw.mailing_address_line2 || '',
            suburb: raw.mailing_address_suburb || '',
            postCode: raw.mailing_address_postcode || '',
        },
        primary_party: {
            relationship: raw.primary_party_relationship || '',
            first_name: raw.primary_party_first_name || '',
            last_name: raw.primary_party_last_name || '',
            mobile: raw.primary_party_mobile || '',
            secondary_phone: raw.primary_party_secondary_phone || '',
            email: raw.primary_party_email || '',
            address: {
                line1: raw.primary_party_address_line1 || '',
                line2: raw.primary_party_address_line2 || '',
                suburb: raw.primary_party_address_suburb || '',
                postCode: raw.primary_party_address_postcode || '',
            },
        },
        secondary_party: {
            relationship: raw.secondary_party_relationship || '',
            first_name: raw.secondary_party_first_name || '',
            last_name: raw.secondary_party_last_name || '',
            mobile: raw.secondary_party_mobile || '',
            secondary_phone: raw.secondary_party_secondary_phone || '',
            same_as_primary: raw.secondary_party_same_as_primary ? 'Yes' : 'No',
            email: raw.secondary_party_email || '',
            release_info: raw.secondary_party_release_info ? 'Yes' : 'No',
            address: {
                line1: raw.secondary_party_address_line1 || '',
                line2: raw.secondary_party_address_line2 || '',
                suburb: raw.secondary_party_address_suburb || '',
                postCode: raw.secondary_party_address_postcode || '',
            },
        },
        insurance: {
            company: raw.insurance_company || '',
            hospital_cover: raw.insurance_hospital_cover || 'No',
            ortho_cover: raw.insurance_ortho_cover || '',
        },
        medical_history: mappedMedical,
        dental: mappedDental,
        signature: getImageUrl(raw.dental_history?.signature_path),
        consent_signatures: {
            financialConsent1: getImageUrl(
                raw.consent_forms?.financial_consent1_path,
            ),
            informedConsent: getImageUrl(
                raw.consent_forms?.informed_consent_path,
            ),
            financialConsent2: getImageUrl(
                raw.consent_forms?.financial_consent2_path,
            ),
            appointmentPolicy: getImageUrl(
                raw.consent_forms?.appointment_policy_path,
            ),
        },
        add_photos: raw.add_photos ? 'Yes' : 'No',
        photos: mappedPhotos,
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
            await fetch(`/api/customers/${sidebar.value.data.id}`, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(sidebar.value.data),
            });
        }

        const index = users.value.findIndex(
            (u) => u.id === sidebar.value.data.id,
        );

        if (index !== -1) {
            users.value[index] = { ...sidebar.value.data };
        }
    } catch (error) {
        console.error('Error saving customer data:', error);
    } finally {
        closeSidebar();
    }
};

const handleSidebarFileUpload = (event: Event, key: string) => {
    const target = event.target as HTMLInputElement;
    const file = target.files?.[0];

    if (file && sidebar.value.data) {
        const reader = new FileReader();
        reader.onload = (e) => {
            if (!sidebar.value.data.photos) {
                sidebar.value.data.photos = {};
            }

            sidebar.value.data.photos[key] = e.target?.result as string;
        };
        reader.readAsDataURL(file);
    }
};

const removeSidebarPhoto = (key: string) => {
    if (sidebar.value.data?.photos) {
        delete sidebar.value.data.photos[key];
    }
};

const openImageModal = (src: string) => {
    if (src) {
        previewImage.value = src;
    }
};

const closeImageModal = () => {
    previewImage.value = null;
};

const getPrintableConsentText = (key: string) => {
    const styles =
        'font-size: 12px; color: #333; margin-bottom: 15px; line-height: 1.5;';
    const listStyles =
        'padding-left: 20px; margin-top: 5px; margin-bottom: 10px;';
    const headingStyles =
        'font-size: 16px; font-weight: bold; margin-top: 10px; margin-bottom: 5px;';

    switch (key) {
        case 'appointmentPolicy':
            return `
                <div style="${styles}">
                    <p>Thank you for choosing Bright Smiles to take care of your family's orthodontic needs. Please be aware of the following:</p>
                    <ul style="${listStyles}">
                        <li>Our goal is to offer you the best treatment at an affordable price, in the most convenient way, however, it may not always be possible to see you at your preferred time.</li>
                        <li>You should also know that even though Dr Tai may see patients at several locations, the one closest to your address is the location you are accepting treatment at.</li>
                        <li>Although we may be able to see you at a different location, this is solely at the discretion of Dr Tai. Not all procedures are performed at all locations, and changes to your location where allowed may incur additional costs.</li>
                        <li>Please take measures to remember the details of your appointments and attend on time. We do send reminders, however, technological errors can occur, so it is not always possible for us to do so.</li>
                        <li>Our orthodontic appointments are normally scheduled with 1, 2, or 3 month <strong>intervals. It is your responsibility to book these visits</strong> as directed by our clinic.</li>
                        <li>If you miss or cancel your appointment it is your responsibility to rebook this as close to the original date as possible to ensure continuity of care.</li>
                        <li>Our goal is to do our best for you. <strong>Please report any breakages as soon as they occur</strong>, so that your treatment is not compromised.</li>
                        <li style="color: #dc2626; font-weight: bold;">We ask that you give us a minimum of 24 hours' notice to cancel or reschedule an appointment to enable us to make the necessary staffing and clinical arrangements and to avoid missed appointment fees.</li>
                        <li>The Doctor/s are committed to their Continuing Professional Development and they are required to attend overseas / interstate congress meetings and lectures. This may disrupt the doctor/s regular appointment schedule.</li>
                    </ul>
                </div>`;
        case 'financialConsent1':
            return `
                <div style="${styles}">
                    <p>Thank you for the opportunity to facilitate your Orthodontic treatment.</p>
                    <p>Our Practice has a 'pay on the day' policy. As such, we would like to advise you of the fees that may apply to your appointments. When booking your first visit, a non-refundable deposit of $50 is required. This is credited to your account and deducted from your total fee on the day.</p>
                    <p><strong>Note:</strong> Most items quoted during consultation are considered General Dental codes. Please bring your Private Health Insurer's card so that we can help you claim on the day of your appointment. Dr Tai reserves the right to adjust the fees whenever appropriate.</p>
                </div>`;
        case 'financialConsent2':
            return `
                <div style="${styles}">
                    <p><strong>You should be aware of the following financial obligations before agreeing to proceeding with treatment:</strong></p>
                    <h4 style="${headingStyles}">ACCOUNTS</h4>
                    <ul style="${listStyles}">
                        <li>The patient/parent/guardian signing the financial agreement is established as the responsible party for the patient.</li>
                        <li>I / We the person(s) who have signed this agreement as the "guarantor/responsible party" hereby guarantee payment of the patients account and all monies owed by the patient to the clinic.</li>
                        <li>If another person (e.g. a relative) is nominated or agrees to pay for treatment, any monies owing on the account will automatically be the responsibility of the patient or parent/guardian if unpaid.</li>
                        <li>All accounts are Pay-on-the-day unless otherwise stipulated on the contract terms.</li>
                        <li>There will be a <strong>$25.00 charge</strong> for any Fees that you are unable to pay on the day, that are declined by your financial institution, or amounts that are owing for each month that it remains outstanding.</li>
                        <li style="color: #dc2626; font-weight: bold;">Please remember to bring your health fund card to every appointment as your quoted fee does not cover all aspects of your treatment.</li>
                    </ul>
                    <h4 style="${headingStyles}">DEBT COLLECTION & ADDITIONAL CHARGES</h4>
                    <ul style="${listStyles}">
                        <li>If the account holder defaults in all or any of the financial contract, collection costs and legal costs shall be paid by the account holder on demand.</li>
                        <li>Additional charges may be incurred for lost or broken appliances, extended treatment time due to non-compliance, or re-treatment made necessary by the lack of retainer wear.</li>
                        <li>At the end of and at times during treatment, records (photos, x-rays) will need to be taken. <strong>Please note these are not included in the treatment quotation.</strong></li>
                    </ul>
                </div>`;
        case 'informedConsent':
            return `
                <div style="${styles}">
                    <h4 style="${headingStyles}">Results and Length of Treatment</h4>
                    <p>Our ability to straighten your teeth depends on many factors including keeping regular appointments, maintaining good oral hygiene, and patient cooperation. Please understand that changes in the original treatment plan may be necessary when unforeseen things occur and there may be additional expenses in these circumstances. If patients decide to stop or alter their treatment before it is finished the risk of complications is higher and compromises must be accepted.</p>
                    <h4 style="${headingStyles}">Relapse</h4>
                    <p>It is natural for teeth to move as we age, however, wearing retainers will help your teeth stay in position. These need to be worn ~24hrs/day for the first 6-12 months. If you do not wear your retainers enough, you must accept that the teeth may move and that additional treatment may be required to restraighten them.</p>
                    <h4 style="${headingStyles}">Decalcification and Dental Caries</h4>
                    <p>Keeping your teeth clean is vital during treatment. If cavities form or the teeth are at risk of damage, the braces or appliances may need to be removed to allow your dentist to repair the teeth.</p>
                </div>`;
        default:
            return '';
    }
};

const handlePrint = () => {
    isSidebarActionMenuOpen.value = false;

    if (!sidebar.value.data) {
        return;
    }

    const data = sidebar.value.data;

    // Format created_at to DD/MM/YYYY and time to HH:MM AM/PM
    let formattedCreatedAt = '';
    let formattedTime = '';

    if (data.created_at) {
        const dateObj = new Date(data.created_at);

        if (!isNaN(dateObj.getTime())) {
            const day = String(dateObj.getDate()).padStart(2, '0');
            const month = String(dateObj.getMonth() + 1).padStart(2, '0');
            const year = dateObj.getFullYear();
            formattedCreatedAt = `${day}/${month}/${year}`;

            let hours = dateObj.getHours();
            const minutes = String(dateObj.getMinutes()).padStart(2, '0');
            const ampm = hours >= 12 ? 'PM' : 'AM';
            hours = hours % 12;
            hours = hours ? hours : 12; // the hour '0' should be '12'
            formattedTime = `${hours}:${minutes} ${ampm}`;
        } else {
            formattedCreatedAt = data.created_at;
        }
    }

    // Construct title format
    const paddedId = data.id ? String(data.id).padStart(4, '0') : '';
    const documentTitle = `${paddedId}${data.first_name ?? ''}${(data.last_name ?? '').toUpperCase()}onlineformsubmitted${formattedCreatedAt}`;

    // 1. Format Medical History Checkboxes
    const activeMedicalConditions = medicalConditionsConfig
        .filter((cond) => data.medical_history?.[cond.id]?.checked)
        .map((cond) => {
            const info = data.medical_history[cond.id];
            let extra = '';

            if (info.details) {
                extra = `: ${info.details}`;
            }

            if (info.type) {
                extra = `: ${info.type}`;
            }

            return `<li><strong>${cond.label}</strong>${extra}</li>`;
        })
        .join('');

    // 2. Format Dental History Radios
    const dentalHistoryItems = Object.keys(dentalQuestions)
        .map((key) => {
            const q = dentalQuestions[key];
            const ans = data.dental?.[key] || 'No';
            const details = data.dental?.[`${key}Details`]
                ? ` (Details: ${data.dental[`${key}Details`]})`
                : '';

            return `<li><strong>${q.label}</strong>: ${ans}${details}</li>`;
        })
        .join('');

    // 3. Format Consent Form Signatures (Compact Layout)
    const consentSignaturesHtml = consentSections
        .map((consent) => {
            const sigUrl = data.consent_signatures?.[consent.key];
            const sigImg = sigUrl
                ? `<img src="${sigUrl}" style="max-height: 120px; margin-left: 10px; border: 1px solid #eee; padding: 4px; vertical-align: middle;" alt="${consent.title} Signature" />`
                : '<span style="font-size: 13px; font-style: italic; color: #666; margin-left: 10px;">No signature recorded.</span>';

            const sidebarElement = document.getElementById(
                `consent-text-${consent.key}`,
            );
            const printedText = sidebarElement
                ? sidebarElement.innerHTML
                : getPrintableConsentText(consent.key);

            return `<div class="no-break" style="margin-bottom: 15px; border-bottom: 1px solid #ddd; padding-bottom: 10px; break-inside: avoid;">
                <h3 style="font-size: 13px; margin-top: 0; margin-bottom: 4px; text-transform: uppercase;">${consent.title}</h3>
                <div class="consent-content">
                    ${printedText}
                </div>
                <div style="margin-top: 10px; display: flex; align-items: center;">
                    <span class="label" style="display: inline-block; margin: 0;">Patient / Guardian Signature:</span>
                    ${sigImg}
                </div>
            </div>`;
        })
        .join('');

    // 4. Format Photos & X-Rays (4 per row instead of 3, smaller height)
    let photosHtml =
        '<p style="font-size: 13px; font-style: italic; color: #666;">No photos or X-rays provided.</p>';

    if (data.add_photos === 'Yes' && data.photos) {
        const uploadedPhotos = Object.keys(photoFields).filter(
            (key) => data.photos[key],
        );

        if (uploadedPhotos.length > 0) {
            photosHtml =
                '<div style="display: flex; flex-wrap: wrap; gap: 8px; margin-top: 8px;">';
            uploadedPhotos.forEach((key) => {
                const label = photoFields[key];
                photosHtml += `
                    <div class="no-break" style="flex: 0 0 calc(25% - 8px); text-align: center; margin-bottom: 8px; break-inside: avoid;">
                        <span class="label" style="display: block; font-weight: bold; font-size: 13px; color: #000; margin-bottom: 2px; height: 20px; overflow: hidden;">${label}</span>
                        <img src="${data.photos[key]}" style="width: 100%; height: 100px; object-fit: cover; border: 1px solid #ddd; border-radius: 4px;" alt="${label}" />
                    </div>`;
            });
            photosHtml += '</div>';
        }
    }

    // 5. Open a new window for printing
    const printWindow = window.open('', '_blank');

    if (!printWindow) {
        alert('Please allow pop-ups to print the document.');
        return;
    }

    // 6. Construct a clean HTML layout with highly compressed print styles matching the PDF layout
    const html = `
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <title>${documentTitle}</title>
            <style>
                @page { margin: 1cm; }
                body {
                    font-family: Arial, Helvetica, sans-serif;
                    color: #000;
                    line-height: 1.4;
                    padding: 0;
                    max-width: 100%;
                    margin: 0 auto;
                    font-size: 13px;
                }
                h1 { border-bottom: 2px solid #000; padding-bottom: 4px; margin-bottom: 12px; font-size: 16px; font-weight: bold; }
                h2 { border-bottom: 1px solid #ccc; margin-top: 16px; padding-bottom: 4px; margin-bottom: 8px; font-size: 14px; color: #000; page-break-after: avoid; font-weight: bold; }
                h3 { font-size: 13px; margin-top: 10px; margin-bottom: 4px; color: #000; page-break-after: avoid; font-weight: bold; }
                .grid { display: table; width: 100%; border-spacing: 0 6px; }
                .row { display: table-row; }
                .cell { display: table-cell; width: 50%; padding-right: 15px; vertical-align: top; }
                .full-width { display: block; margin-bottom: 6px; }
                .label { font-weight: bold; font-size: 13px; color: #000; text-transform: none; margin-bottom: 2px; }
                .value { font-size: 13px; color: #000; }
                ul { padding-left: 20px; margin-top: 4px; margin-bottom: 8px; }
                li { margin-bottom: 4px; font-size: 13px; }
                .page-break { page-break-before: always; }

                /* Standardize and force compact extracted consent texts */
                .consent-content { font-size: 13px !important; color: #000; line-height: 1.4 !important; }
                .consent-content * { font-size: 13px !important; line-height: 1.4 !important; margin-bottom: 4px !important; }
                .consent-content p { margin-bottom: 6px !important; }
                .consent-content ul { padding-left: 20px !important; list-style-type: disc !important; margin-bottom: 6px !important; }
                .consent-content li { margin-bottom: 4px !important; }
                .consent-content h4, .consent-content h3 { font-size: 13px !important; font-weight: bold !important; margin-top: 8px !important; margin-bottom: 4px !important; }

                /* Catch basic Tailwind classes to strip extra spacing */
                .text-red-600 { color: #dc2626 !important; }
                .font-bold { font-weight: bold !important; }
                .list-disc { list-style-type: disc !important; }
                .space-y-4 > * + * { margin-top: 6px !important; }
                .space-y-3 > * + * { margin-top: 4px !important; }
                .space-y-2 > * + * { margin-top: 3px !important; }
                .p-6 { padding: 0 !important; }
                .mb-6 { margin-bottom: 12px !important; }

                @media print {
                    body { padding: 0; max-width: 100%; }
                    .no-break { break-inside: avoid; page-break-inside: avoid; }
                }
            </style>
        </head>
        <body>
            <div style="font-size: 13px; margin-bottom: 15px;">
                Entry #: ${data.id || ''} - ${data.first_name || ''} Status: ${data.patient_status || 'Submitted'} Submitted: ${formattedCreatedAt} ${formattedTime}
            </div>

               <h1>Patient Details:</h1>

               <div class="cell">
                    <div class="label">Patient Status (Office use only)</div>
                    <div class="value">${data.patient_status || 'Submitted'} (Entry ${data.id ? String(data.id).padStart(4, '0') : '-'})</div>
                </div>

            <div class="grid">
                <div class="row">
                    <div class="cell">
                        <div class="label">First Name (as it appears on Birth Certificate/
                            Driver's Licence)
                            </div>
                        <div class="value">${data.first_name || ''}</div>
                    </div>
                    <div class="cell">
                        <div class="label">Last Name (as it appears on Birth Certificate/
                            Driver's Licence)
                        </div>
                        <div class="value">${data.last_name || ''}</div>
                    </div>
                </div>
            </div>


            <div class="grid">
                <div class="row">
                    <div class="cell">
                        <div class="label">Date of Birth</div>
                        <div class="value">${data.dob || '-'}</div>
                    </div>
                </div>
            </div>

            <div class="grid">
                <div class="row">
                    <div class="cell"><div class="label">Sex</div><div class="value">${data.sex || '-'}</div></div>
                    <div class="cell"><div class="label">Mobile Number</div><div class="value">${data.mobile_number || '-'}</div></div>
                </div>
                <div class="row">
                    <div class="cell"><div class="label">Email Address</div><div class="value">${data.email || '-'}</div></div>
                    <div class="cell"><div class="label">General Dentist</div><div class="value">${data.general_dentist || '-'}</div></div>
                </div>
                <div class="row">
                    <div class="cell"><div class="label">Financially Responsible</div><div class="value">${data.financially_responsible || '-'}</div></div>
                </div>
            </div>

            <h2>Mailing Address</h2>
            <div class="grid">
                <div class="row">
                    <div class="cell"><div class="label">Address Line 1</div><div class="value">${data.mailing_address?.line1 || '-'}</div></div>
                    <div class="cell"><div class="label">Address Line 2</div><div class="value">${data.mailing_address?.line2 || '-'}</div></div>
                </div>
                <div class="row">
                    <div class="cell"><div class="label">Suburb</div><div class="value">${data.mailing_address?.suburb || '-'}</div></div>
                    <div class="cell"><div class="label">Post Code</div><div class="value">${data.mailing_address?.postCode || '-'}</div></div>
                </div>
            </div>

            <h2>Insurance Information</h2>
            <div class="grid">
                <div class="row">
                    <div class="cell"><div class="label">Company</div><div class="value">${data.insurance?.company || '-'}</div></div>
                    <div class="cell"><div class="label">Hospital Cover</div><div class="value">${data.insurance?.hospital_cover || '-'}</div></div>
                </div>
                <div class="row">
                    <div class="cell"><div class="label">Orthodontic Cover</div><div class="value">${data.insurance?.ortho_cover || '-'}</div></div>
                </div>
            </div>

            <h2>Primary Responsible Party</h2>
            <div class="grid">
                <div class="row">
                    <div class="cell"><div class="label">Relationship</div><div class="value">${data.primary_party?.relationship || '-'}</div></div>
                    <div class="cell"><div class="label">Mobile</div><div class="value">${data.primary_party?.mobile || '-'}</div></div>
                </div>
                <div class="row">
                    <div class="cell"><div class="label">First Name</div><div class="value">${data.primary_party?.first_name || '-'}</div></div>
                    <div class="cell"><div class="label">Last Name</div><div class="value">${data.primary_party?.last_name || '-'}</div></div>
                </div>
                <div class="row">
                    <div class="cell"><div class="label">Secondary Phone</div><div class="value">${data.primary_party?.secondary_phone || '-'}</div></div>
                    <div class="cell"><div class="label">Email</div><div class="value">${data.primary_party?.email || '-'}</div></div>
                </div>
            </div>

            <h2>Secondary Responsible Party</h2>
            <div class="grid">
                <div class="row">
                    <div class="cell"><div class="label">Relationship</div><div class="value">${data.secondary_party?.relationship || '-'}</div></div>
                    <div class="cell"><div class="label">Mobile</div><div class="value">${data.secondary_party?.mobile || '-'}</div></div>
                </div>
                <div class="row">
                    <div class="cell"><div class="label">First Name</div><div class="value">${data.secondary_party?.first_name || '-'}</div></div>
                    <div class="cell"><div class="label">Last Name</div><div class="value">${data.secondary_party?.last_name || '-'}</div></div>
                </div>
                <div class="row">
                    <div class="cell"><div class="label">Same as Primary</div><div class="value">${data.secondary_party?.same_as_primary || '-'}</div></div>
                    <div class="cell"><div class="label">Release Info</div><div class="value">${data.secondary_party?.release_info || '-'}</div></div>
                </div>
            </div>

            <h2>Medical History</h2>
            <div class="grid">
                <div class="row">
                    <div class="cell"><div class="label">Allergies</div><div class="value">${data.allergies || 'None recorded'}</div></div>
                    <div class="cell"><div class="label">Current Medications</div><div class="value">${data.medications || 'None recorded'}</div></div>
                </div>
            </div>
            <h3 style="margin-top: 6px;">Conditions</h3>
            ${activeMedicalConditions ? `<ul style="margin-top: 0;">${activeMedicalConditions}</ul>` : '<p style="font-size: 13px; margin-top: 0;">No specific medical conditions checked.</p>'}

            <div class="no-break">
                <h2>Dental History</h2>
                <ul style="margin-top: 0;">${dentalHistoryItems}</ul>
                <div style="margin-top: 10px; display: flex; align-items: center;">
                    <span class="label">Dental History Signature:</span>
                    ${data.signature ? `<img src="${data.signature}" style="max-height: 120px; margin-left: 10px; border: 1px solid #eee; padding: 2px;" />` : '<span style="font-size: 13px; font-style: italic; color: #666; margin-left: 10px;">No signature recorded.</span>'}
                </div>
            </div>

            <div class="page-break"></div>

            <h2>Consent Forms & Signatures</h2>
            ${consentSignaturesHtml}

            <h2>Photos & X-rays</h2>
            ${photosHtml}

        </body>
        </html>
    `;

    printWindow.document.write(html);
    printWindow.document.close();

    setTimeout(() => {
        printWindow.print();
    }, 500);
};

const handleSidebarShare = async () => {
    isSidebarActionMenuOpen.value = false;

    if (!sidebar.value.data?.id) {
        return;
    }

    try {
        await fetch(`/api/customers/${sidebar.value.data.id}/share`, {
            method: 'POST',
        });
    } catch (error) {
        console.error('Error sharing customer:', error);
    }
};

const handleSidebarEmail = async () => {
    isSidebarActionMenuOpen.value = false;

    if (!sidebar.value.data?.id) {
        return;
    }

    try {
        await fetch(`/api/customers/${sidebar.value.data.id}/email`, {
            method: 'POST',
        });
    } catch (error) {
        console.error('Error emailing customer:', error);
    }
};

const handleSidebarToggleRead = async () => {
    isSidebarActionMenuOpen.value = false;

    if (!sidebar.value.data?.id) {
        return;
    }

    const newReadStatus = !sidebar.value.data.is_read;

    try {
        await fetch(`/api/customers/${sidebar.value.data.id}/read-status`, {
            method: 'PATCH',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ is_read: newReadStatus }),
        });

        sidebar.value.data.is_read = newReadStatus;

        const index = users.value.findIndex(
            (u) => u.id === sidebar.value.data.id,
        );

        if (index !== -1) {
            users.value[index].is_read = newReadStatus;
        }
    } catch (error) {
        console.error('Error updating read status:', error);
    }
};

const handleSidebarDelete = async () => {
    isSidebarActionMenuOpen.value = false;

    if (!sidebar.value.data?.id) {
        return;
    }

    if (confirm('Are you sure you want to delete this patient?')) {
        try {
            await fetch(`/api/customers/${sidebar.value.data.id}`, {
                method: 'DELETE',
            });

            users.value = users.value.filter(
                (u) => u.id !== sidebar.value.data.id,
            );
            closeSidebar();
        } catch (error) {
            console.error('Error deleting patient:', error);
        }
    }
};

const getStatusClass = (status: string) => {
    switch (status?.toLowerCase()) {
        case 'submitted':
            return 'bg-[#0E84D8] text-white';
        case 'downloaded':
            return 'bg-[#0E84D8] text-white';
        case 'incomplete':
            return 'bg-amber-500 text-white';
        default:
            return 'bg-amber-500 text-white';
    }
};

const handleSidebarExportExcel = () => {
    isSidebarActionMenuOpen.value = false;

    if (!sidebar.value.data) {
        return;
    }

    const data = sidebar.value.data;

    let tableHtml = '<table border="1"><thead><tr>';
    allColumns.forEach((col) => {
        tableHtml += `<th style="background-color: #f3f4f6; font-weight: bold;">${col.label}</th>`;
    });
    tableHtml += '</tr></thead><tbody><tr>';

    allColumns.forEach((col) => {
        const val = data[col.key] ?? '';
        tableHtml += `<td>${String(val)}</td>`;
    });
    tableHtml += '</tr></tbody></table>';

    const excelTemplate = `
        <html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
        <head>
            <!--[if gte mso 9]>
            <xml>
                <x:ExcelWorkbook>
                    <x:ExcelWorksheets>
                        <x:ExcelWorksheet>
                            <x:Name>Patient Data</x:Name>
                            <x:WorksheetOptions>
                                <x:DisplayGridlines/>
                            </x:WorksheetOptions>
                        </x:ExcelWorksheet>
                    </x:ExcelWorksheets>
                </x:ExcelWorkbook>
            </xml>
            <![endif]-->
            <meta http-equiv="content-type" content="text/plain; charset=UTF-8"/>
        </head>
        <body>
            ${tableHtml}
        </body>
        </html>
    `;

    const blob = new Blob(['\ufeff' + excelTemplate], {
        type: 'application/vnd.ms-excel;charset=utf-8;',
    });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.setAttribute(
        'download',
        `patient_${data.id}_${data.first_name}_${data.last_name}_${new Date().toISOString().slice(0, 10)}.xls`,
    );
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    URL.revokeObjectURL(url);
};

// Computed Filtered & Sorted List
const filteredUsers = computed(() => {
    let result = [...users.value];

    // 1. Text Search Query
    if (searchQuery.value) {
        const lowerQuery = searchQuery.value.toLowerCase();
        result = result.filter(
            (user: any) =>
                (user.first_name &&
                    user.first_name.toLowerCase().includes(lowerQuery)) ||
                (user.last_name &&
                    user.last_name.toLowerCase().includes(lowerQuery)) ||
                (user.email && user.email.toLowerCase().includes(lowerQuery)),
        );
    }

    // 2. Status Filters
    if (selectedStatuses.value.length > 0) {
        result = result.filter((user: any) =>
            selectedStatuses.value.includes(user.patient_status || 'Submitted'),
        );
    }

    // 3. Sorting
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
</script>

<template>
    <AdminLayout :tasks="tasks">
        <div
            class="relative flex h-screen overflow-hidden bg-gray-50 font-sans text-gray-900 print:block print:h-auto print:overflow-visible print:bg-white"
        >
            <!-- Image Lightbox Modal -->
            <transition name="fade">
                <div
                    v-if="previewImage"
                    @click="closeImageModal"
                    class="backdrop-blur-xs fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4 print:hidden"
                >
                    <div
                        class="relative max-h-[90vh] max-w-4xl overflow-hidden rounded-lg bg-white p-2 shadow-2xl"
                        @click.stop
                    >
                        <button
                            @click="closeImageModal"
                            type="button"
                            class="absolute right-3 top-3 z-10 rounded-full bg-white/90 p-1.5 text-gray-600 shadow hover:bg-gray-200"
                        >
                            <svg
                                class="h-5 w-5"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M6 18L18 6M6 6l12 12"
                                ></path>
                            </svg>
                        </button>
                        <img
                            :src="previewImage"
                            alt="Preview"
                            class="max-h-[85vh] max-w-full rounded object-contain"
                        />
                    </div>
                </div>
            </transition>

            <!-- Context Menu -->
            <div
                v-if="contextMenu.isOpen"
                :style="{
                    top: contextMenu.y + 'px',
                    left: contextMenu.x + 'px',
                }"
                class="fixed z-50 w-48 rounded-md border border-gray-200 bg-white py-1 text-sm text-gray-700 shadow-xl print:hidden"
            >
                <div
                    class="border-b border-gray-100 px-3 py-2 text-xs font-semibold uppercase tracking-wider text-gray-500"
                >
                    Change Status
                </div>
                <button
                    @click="updateStatus('Submitted')"
                    class="flex w-full items-center gap-2 px-4 py-2 text-left hover:bg-gray-50"
                >
                    <span class="h-2 w-2 rounded-full bg-[#0E84D8]"></span>
                    Submitted
                </button>
                <button
                    @click="updateStatus('Downloaded')"
                    class="flex w-full items-center gap-2 px-4 py-2 text-left hover:bg-gray-50"
                >
                    <span class="h-2 w-2 rounded-full bg-[#0E84D8]"></span>
                    Downloaded
                </button>
                <button
                    @click="updateStatus('Incomplete')"
                    class="flex w-full items-center gap-2 px-4 py-2 text-left hover:bg-gray-50"
                >
                    <span class="h-2 w-2 rounded-full bg-amber-500"></span>
                    Incomplete
                </button>
                <div class="my-1 border-t border-gray-100"></div>
                <button
                    @click="
                        openSidebar(contextMenu.user);
                        contextMenu.isOpen = false;
                    "
                    class="w-full px-4 py-2 text-left text-[#0E84D8] hover:bg-gray-50"
                >
                    Edit Entry
                </button>
            </div>

            <!-- Dashboard Content -->
            <div class="flex flex-1 flex-col overflow-hidden print:hidden">
                <header
                    class="flex flex-wrap items-center justify-between gap-4 border-b border-gray-200 bg-white px-6 py-4 shadow-sm"
                >
                    <h1 class="text-xl font-bold text-gray-800">
                        Admin Dashboard - Online Form
                    </h1>

                    <!-- Action Toolbar Buttons -->
                    <div class="flex flex-wrap items-center gap-3">
                        <input
                            v-model="searchQuery"
                            type="text"
                            placeholder="Search patients..."
                            class="rounded-lg border border-gray-300 px-4 py-2 text-sm focus:border-[#0E84D8] focus:outline-none"
                        />

                        <!-- Filter Dropdown -->
                        <div class="relative-dropdown relative">
                            <button
                                @click="toggleDropdown('filter')"
                                class="flex items-center gap-1.5 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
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
                                        d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"
                                    />
                                </svg>
                                Filter
                                <span
                                    v-if="selectedStatuses.length"
                                    class="ml-1 rounded-full bg-[#0E84D8]/10 px-1.5 py-0.5 text-xs font-semibold text-[#0E84D8]"
                                >
                                    {{ selectedStatuses.length }}
                                </span>
                            </button>

                            <div
                                v-if="isFilterOpen"
                                class="absolute right-0 z-30 mt-2 w-64 rounded-lg border border-gray-200 bg-white p-3 shadow-xl"
                            >
                                <div
                                    class="mb-2 text-xs font-semibold uppercase tracking-wider text-gray-500"
                                >
                                    Filter by Status
                                </div>
                                <div class="mb-3 space-y-2">
                                    <label
                                        v-for="status in availableStatuses"
                                        :key="status"
                                        class="flex cursor-pointer items-center gap-2 text-sm text-gray-700"
                                    >
                                        <input
                                            type="checkbox"
                                            :checked="
                                                selectedStatuses.includes(
                                                    status,
                                                )
                                            "
                                            @change="toggleStatusFilter(status)"
                                            class="rounded border-gray-300 text-[#0E84D8] focus:ring-[#0E84D8]"
                                        />
                                        {{ status }}
                                    </label>
                                </div>
                                <div
                                    class="flex items-center justify-between border-t border-gray-100 pt-2"
                                >
                                    <button
                                        @click="clearFilters"
                                        class="text-xs text-gray-500 hover:text-gray-800"
                                    >
                                        Clear
                                    </button>
                                    <button
                                        @click="isFilterOpen = false"
                                        class="rounded bg-[#0E84D8] px-2.5 py-1 text-xs text-white hover:bg-[#0b6cb8]"
                                    >
                                        Apply
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Sort Dropdown -->
                        <div class="relative-dropdown relative">
                            <button
                                @click="toggleDropdown('sort')"
                                class="flex items-center gap-1.5 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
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
                                        d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4"
                                    />
                                </svg>
                                Sort
                            </button>

                            <div
                                v-if="isSortOpen"
                                class="absolute right-0 z-30 mt-2 w-60 rounded-lg border border-gray-200 bg-white p-3 shadow-xl"
                            >
                                <div
                                    class="mb-2 text-xs font-semibold uppercase tracking-wider text-gray-500"
                                >
                                    Sort Field
                                </div>
                                <select
                                    v-model="sortKey"
                                    class="mb-3 w-full rounded border border-gray-300 p-1.5 text-xs"
                                >
                                    <option
                                        v-for="col in allColumns"
                                        :key="col.key"
                                        :value="col.key"
                                    >
                                        {{ col.label }}
                                    </option>
                                </select>

                                <div
                                    class="mb-2 text-xs font-semibold uppercase tracking-wider text-gray-500"
                                >
                                    Order
                                </div>
                                <div class="mb-3 flex items-center gap-4">
                                    <label
                                        class="flex cursor-pointer items-center gap-1 text-xs"
                                        ><input
                                            type="radio"
                                            value="asc"
                                            v-model="sortOrder"
                                        />
                                        Ascending</label
                                    >
                                    <label
                                        class="flex cursor-pointer items-center gap-1 text-xs"
                                        ><input
                                            type="radio"
                                            value="desc"
                                            v-model="sortOrder"
                                        />
                                        Descending</label
                                    >
                                </div>

                                <div
                                    class="flex items-center justify-between border-t border-gray-100 pt-2"
                                >
                                    <button
                                        @click="
                                            sortKey = 'id';
                                            sortOrder = 'desc';
                                        "
                                        class="text-xs text-gray-500 hover:text-gray-800"
                                    >
                                        Reset
                                    </button>
                                    <button
                                        @click="isSortOpen = false"
                                        class="rounded bg-[#0E84D8] px-2.5 py-1 text-xs text-white hover:bg-[#0b6cb8]"
                                    >
                                        Apply
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Columns Dropdown -->
                        <div class="relative-dropdown relative">
                            <button
                                @click="toggleDropdown('columns')"
                                class="flex items-center gap-1.5 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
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
                                        d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2m0 10V7"
                                    />
                                </svg>
                                Columns
                            </button>

                            <div
                                v-if="isColumnsOpen"
                                class="absolute right-0 z-30 mt-2 max-h-72 w-56 overflow-y-auto rounded-lg border border-gray-200 bg-white p-3 shadow-xl"
                            >
                                <div
                                    class="mb-2 text-xs font-semibold uppercase tracking-wider text-gray-500"
                                >
                                    Toggle Columns
                                </div>
                                <div class="mb-3 space-y-1.5">
                                    <label
                                        v-for="col in allColumns"
                                        :key="col.key"
                                        class="flex cursor-pointer items-center gap-2 text-sm text-gray-700"
                                    >
                                        <input
                                            type="checkbox"
                                            :checked="
                                                visibleColumnKeys.includes(
                                                    col.key,
                                                )
                                            "
                                            @change="toggleColumn(col.key)"
                                            class="rounded border-gray-300 text-[#0E84D8] focus:ring-[#0E84D8]"
                                        />
                                        {{ col.label }}
                                    </label>
                                </div>
                                <div class="border-t border-gray-100 pt-2">
                                    <button
                                        @click="selectAllColumns"
                                        class="text-xs text-[#0E84D8] hover:underline"
                                    >
                                        Show All
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Actions Dropdown -->
                        <div class="relative-dropdown relative">
                            <button
                                @click="toggleDropdown('actions')"
                                class="flex items-center gap-1.5 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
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
                                        d="M12 5v.01M12 12v.01M12 19v.01M12 6a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2z"
                                    />
                                </svg>
                                Actions
                            </button>

                            <div
                                v-if="isActionsOpen"
                                class="absolute right-0 z-30 mt-2 w-52 rounded-lg border border-gray-200 bg-white py-1 text-sm text-gray-700 shadow-xl"
                            >
                                <button
                                    @click="exportToExcel"
                                    class="flex w-full items-center gap-2 px-4 py-2 text-left hover:bg-gray-50"
                                >
                                    <svg
                                        class="h-4 w-4 text-emerald-600"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                                        />
                                    </svg>
                                    Export Excel
                                </button>
                                <button
                                    @click="exportToCSV"
                                    class="flex w-full items-center gap-2 px-4 py-2 text-left hover:bg-gray-50"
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
                                            d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"
                                        />
                                    </svg>
                                    Export CSV
                                </button>
                                <div
                                    class="my-1 border-t border-gray-100"
                                ></div>
                                <div
                                    class="px-3 py-1 text-xs font-semibold uppercase tracking-wider text-gray-400"
                                >
                                    Bulk Status
                                </div>
                                <button
                                    @click="bulkUpdateStatus('Submitted')"
                                    :disabled="!selectedUserIds.length"
                                    class="flex w-full items-center gap-2 px-4 py-2 text-left hover:bg-gray-50 disabled:opacity-50"
                                >
                                    Mark as Submitted
                                </button>
                                <button
                                    @click="bulkUpdateStatus('Downloaded')"
                                    :disabled="!selectedUserIds.length"
                                    class="flex w-full items-center gap-2 px-4 py-2 text-left hover:bg-gray-50 disabled:opacity-50"
                                >
                                    Mark as Downloaded
                                </button>
                            </div>
                        </div>

                        <!-- Profile Circle Menu Dropdown -->
                        <div
                            class="relative-dropdown relative ml-2 border-l border-gray-200 pl-4"
                        >
                            <button
                                @click="toggleDropdown('profile')"
                                class="flex h-9 w-9 items-center justify-center rounded-full bg-[#0E84D8]/10 text-[#0E84D8] shadow-sm transition hover:bg-[#0E84D8]/20 focus:outline-none focus:ring-2 focus:ring-[#0E84D8] focus:ring-offset-2"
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
                                <div
                                    class="my-1 border-t border-gray-100"
                                ></div>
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
                    <div
                        class="flex-1 overflow-auto rounded-xl border border-gray-200 bg-white shadow-xs"
                    >
                        <table class="w-full border-collapse text-left text-xs text-gray-600">
                            <thead
                                class="sticky top-0 bg-[#0E84D8] text-white uppercase font-semibold tracking-wider z-10"
                            >
                                <tr>
                                    <th class="p-3 border-r border-[#0b6cb8] text-center w-12">
                                        <input
                                            type="checkbox"
                                            :checked="isAllSelected"
                                            @change="toggleSelectAll"
                                            class="rounded border-gray-300 text-[#0E84D8] focus:ring-[#0E84D8]"
                                        />
                                    </th>
                                    <th
                                        v-for="(col, index) in visibleColumns"
                                        :key="col.key"
                                        :class="[
                                            'p-3 border-r border-[#0b6cb8] whitespace-nowrap',
                                            index === visibleColumns.length - 1 ? 'bg-[#0b6cb8]' : ''
                                        ]"
                                    >
                                        {{ col.label }}
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <tr
                                    v-for="user in filteredUsers"
                                    :key="user.id"
                                    @dblclick="openSidebar(user)"
                                    class="hover:bg-[#58C8F4]/10 transition cursor-pointer"
                                >
                                    <td
                                        class="p-3 border-r border-gray-200 text-center"
                                        @click.stop
                                    >
                                        <input
                                            type="checkbox"
                                            :value="user.id"
                                            v-model="selectedUserIds"
                                            class="rounded border-gray-300 text-[#0E84D8] focus:ring-[#0E84D8]"
                                        />
                                    </td>
                                    <td
                                        v-for="col in visibleColumns"
                                        :key="col.key"
                                        class="p-3 border-r border-gray-200 whitespace-nowrap text-gray-700"
                                    >
                                        <template v-if="col.key === 'id'">
                                            <span
                                                class="font-medium text-gray-900"
                                            >
                                                {{
                                                    String(user.id).padStart(
                                                        4,
                                                        '0',
                                                    )
                                                }}
                                            </span>
                                        </template>
                                        <template
                                            v-else-if="
                                                col.key === 'patient_status'
                                            "
                                        >
                                            <span
                                                @contextmenu.prevent="
                                                    openContextMenu(
                                                        $event,
                                                        user,
                                                    )
                                                "
                                                :class="[
                                                    'px-2 py-1 rounded text-[10px] font-bold tracking-wide text-white',
                                                    user.patient_status?.toLowerCase() === 'incomplete' ? 'bg-amber-500' : 'bg-[#0E84D8]'
                                                ]"
                                            >
                                                {{
                                                    user.patient_status ||
                                                    'Submitted'
                                                }}
                                            </span>
                                        </template>
                                        <template
                                            v-else-if="
                                                user[col.key] === true ||
                                                user[col.key] === '1'
                                            "
                                        >
                                            Yes
                                        </template>
                                        <template
                                            v-else-if="
                                                user[col.key] === false ||
                                                user[col.key] === '0'
                                            "
                                        >
                                            No
                                        </template>
                                        <template v-else>
                                            {{ user[col.key] || '-' }}
                                        </template>
                                    </td>
                                </tr>
                                <tr v-if="filteredUsers.length === 0">
                                    <td :colspan="visibleColumns.length + 1" class="py-12 text-center text-gray-400">
                                        No patient records found matching your filters.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </main>
            </div>

            <!-- Sidebar Overlay -->
            <transition name="fade">
                <div
                    v-if="sidebar.isOpen"
                    @click="closeSidebar"
                    class="backdrop-blur-xs fixed inset-0 z-40 bg-gray-900/30 print:hidden"
                ></div>
            </transition>

            <!-- Sidebar Panel -->
            <transition name="slide">
                <div
                    v-if="sidebar.isOpen"
                    class="fixed inset-y-0 right-0 z-50 flex w-full transform flex-col bg-white shadow-2xl transition-transform duration-300 md:max-w-2xl print:relative print:inset-auto print:z-auto print:h-auto print:w-full print:max-w-none print:transform-none print:overflow-visible print:shadow-none"
                >
                    <div
                        class="flex items-center justify-between border-b border-gray-200 bg-gray-50 px-6 py-4"
                    >
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900">
                                {{ sidebar.data.first_name }}
                                {{ sidebar.data.last_name }}
                            </h3>
                            <span class="text-xs text-gray-500"
                                >Entry {{ sidebar.data.id }}</span
                            >
                        </div>
                        <div class="flex items-center gap-2 print:hidden">
                            <!-- Kebab Dropdown Menu Starts Here -->
                            <div
                                class="relative-dropdown relative flex items-center"
                            >
                                <button
                                    type="button"
                                    @click="
                                        isSidebarActionMenuOpen =
                                            !isSidebarActionMenuOpen
                                    "
                                    class="rounded-md border border-gray-300 bg-white p-1.5 text-gray-600 hover:bg-gray-50 hover:text-gray-900 focus:outline-none"
                                >
                                    <svg
                                        class="h-5 w-5"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M12 5v.01M12 12v.01M12 19v.01M12 6a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2z"
                                        />
                                    </svg>
                                </button>

                                <div
                                    v-if="isSidebarActionMenuOpen"
                                    class="absolute right-0 top-full z-50 mt-2 w-48 rounded-lg border border-gray-200 bg-white py-1 shadow-xl"
                                >
                                    <button
                                        @click="handleSidebarShare"
                                        class="flex w-full items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-50"
                                    >
                                        Share
                                    </button>
                                    <button
                                        @click="handleSidebarEmail"
                                        class="flex w-full items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-50"
                                    >
                                        Email
                                    </button>
                                    <button
                                        @click="handleSidebarToggleRead"
                                        class="flex w-full items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-50"
                                    >
                                        Mark as
                                        {{
                                            sidebar.data?.is_read
                                                ? 'Unread'
                                                : 'Read'
                                        }}
                                    </button>
                                    <button
                                        @click="handleSidebarExportCSV"
                                        class="flex w-full items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-50"
                                    >
                                        Export CSV
                                    </button>
                                    <!-- Add your new Export Excel button here -->
                                    <button
                                        @click="handleSidebarExportExcel"
                                        class="flex w-full items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-50"
                                    >
                                        Export Excel
                                    </button>
                                    <button
                                        @click="handlePrint"
                                        class="flex w-full items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-50"
                                    >
                                        Print
                                    </button>
                                    <div
                                        class="my-1 border-t border-gray-100"
                                    ></div>
                                    <button
                                        @click="handleSidebarDelete"
                                        class="flex w-full items-center px-4 py-2 text-sm text-red-600 hover:bg-red-50"
                                    >
                                        Delete
                                    </button>
                                </div>
                            </div>
                            <!-- Kebab Dropdown Menu Ends Here -->
                            <button
                                @click="closeSidebar"
                                type="button"
                                class="rounded-full p-2 text-gray-400 hover:bg-gray-200 hover:text-gray-600"
                            >
                                <svg
                                    class="h-5 w-5"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M6 18L18 6M6 6l12 12"
                                    ></path>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div
                        class="flex-1 overflow-y-auto bg-gray-50 p-6 print:h-auto print:overflow-visible print:bg-white print:p-2"
                    >
                        <form
                            @submit.prevent="saveSidebarData"
                            class="space-y-6"
                            v-if="sidebar.data"
                        >
                            <!-- Status -->
                            <div
                                class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm print:border-none print:shadow-none"
                            >
                                <label
                                    class="mb-2 block text-sm font-semibold text-gray-900"
                                    >Internal Status</label
                                >
                                <select
                                    v-model="sidebar.data.patient_status"
                                    class="rounded-md border border-gray-300 bg-white px-3 py-1.5 text-sm"
                                >
                                    <option value="Submitted">Submitted</option>
                                    <option value="Downloaded">
                                        Downloaded
                                    </option>
                                    <option value="Incomplete">
                                        Incomplete
                                    </option>
                                </select>
                            </div>

                            <!-- Patient Details -->
                            <div
                                class="space-y-4 rounded-lg border border-gray-200 bg-white p-5 shadow-sm print:border-none print:shadow-none"
                            >
                                <h4
                                    class="border-b border-gray-100 pb-2 text-sm font-semibold text-gray-900"
                                >
                                    Patient Details
                                </h4>
                                <div
                                    class="grid grid-cols-1 gap-4 sm:grid-cols-2"
                                >
                                    <div>
                                        <label
                                            class="mb-1 block text-xs font-medium text-gray-500"
                                            >First Name</label
                                        ><input
                                            v-model="sidebar.data.first_name"
                                            type="text"
                                            class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm"
                                        />
                                    </div>
                                    <div>
                                        <label
                                            class="mb-1 block text-xs font-medium text-gray-500"
                                            >Last Name</label
                                        ><input
                                            v-model="sidebar.data.last_name"
                                            type="text"
                                            class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm"
                                        />
                                    </div>
                                    <div>
                                        <label
                                            class="mb-1 block text-xs font-medium text-gray-500"
                                            >Sex</label
                                        >
                                        <select
                                            v-model="sidebar.data.sex"
                                            class="w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm"
                                        >
                                            <option value="Male">Male</option>
                                            <option value="Female">
                                                Female
                                            </option>
                                        </select>
                                    </div>
                                    <div>
                                        <label
                                            class="mb-1 block text-xs font-medium text-gray-500"
                                            >DOB</label
                                        ><input
                                            v-model="sidebar.data.dob"
                                            type="date"
                                            class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm"
                                        />
                                    </div>
                                    <div>
                                        <label
                                            class="mb-1 block text-xs font-medium text-gray-500"
                                            >Mobile</label
                                        ><input
                                            v-model="sidebar.data.mobile_number"
                                            type="tel"
                                            class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm"
                                        />
                                    </div>
                                    <div>
                                        <label
                                            class="mb-1 block text-xs font-medium text-gray-500"
                                            >Email</label
                                        ><input
                                            v-model="sidebar.data.email"
                                            type="email"
                                            class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm"
                                        />
                                    </div>
                                    <div>
                                        <label
                                            class="mb-1 block text-xs font-medium text-gray-500"
                                            >General Dentist</label
                                        ><input
                                            v-model="
                                                sidebar.data.general_dentist
                                            "
                                            type="text"
                                            class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm"
                                        />
                                    </div>
                                    <div>
                                        <label
                                            class="mb-1 block text-xs font-medium text-gray-500"
                                            >Financially Responsible?</label
                                        >
                                        <select
                                            v-model="
                                                sidebar.data
                                                    .financially_responsible
                                            "
                                            class="w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm"
                                        >
                                            <option value="Yes">Yes</option>
                                            <option value="No">No</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <!-- Mailing Address -->
                            <div
                                class="space-y-4 rounded-lg border border-gray-200 bg-white p-5 shadow-sm print:border-none print:shadow-none"
                            >
                                <h4
                                    class="border-b border-gray-100 pb-2 text-sm font-semibold text-gray-900"
                                >
                                    Mailing Address
                                </h4>
                                <div
                                    class="grid grid-cols-1 gap-4 sm:grid-cols-2"
                                >
                                    <div class="sm:col-span-2">
                                        <label
                                            class="mb-1 block text-xs font-medium text-gray-500"
                                            >Address Line 1</label
                                        ><input
                                            v-model="
                                                sidebar.data.mailing_address
                                                    .line1
                                            "
                                            type="text"
                                            class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm"
                                        />
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label
                                            class="mb-1 block text-xs font-medium text-gray-500"
                                            >Address Line 2</label
                                        ><input
                                            v-model="
                                                sidebar.data.mailing_address
                                                    .line2
                                            "
                                            type="text"
                                            class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm"
                                        />
                                    </div>
                                    <div>
                                        <label
                                            class="mb-1 block text-xs font-medium text-gray-500"
                                            >Suburb</label
                                        ><input
                                            v-model="
                                                sidebar.data.mailing_address
                                                    .suburb
                                            "
                                            type="text"
                                            class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm"
                                        />
                                    </div>
                                    <div>
                                        <label
                                            class="mb-1 block text-xs font-medium text-gray-500"
                                            >Post Code</label
                                        ><input
                                            v-model="
                                                sidebar.data.mailing_address
                                                    .postCode
                                            "
                                            type="text"
                                            class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm"
                                        />
                                    </div>
                                </div>
                            </div>

                            <!-- Insurance Information -->
                            <div
                                class="space-y-4 rounded-lg border border-gray-200 bg-white p-5 shadow-sm print:border-none print:shadow-none"
                            >
                                <h4
                                    class="border-b border-gray-100 pb-2 text-sm font-semibold text-gray-900"
                                >
                                    Insurance Information
                                </h4>
                                <div
                                    class="grid grid-cols-1 gap-4 sm:grid-cols-2"
                                >
                                    <div>
                                        <label
                                            class="mb-1 block text-xs font-medium text-gray-500"
                                            >Insurance Company</label
                                        ><input
                                            v-model="
                                                sidebar.data.insurance.company
                                            "
                                            type="text"
                                            class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm"
                                        />
                                    </div>
                                    <div>
                                        <label
                                            class="mb-1 block text-xs font-medium text-gray-500"
                                            >Hospital Cover</label
                                        ><input
                                            v-model="
                                                sidebar.data.insurance
                                                    .hospital_cover
                                            "
                                            type="text"
                                            class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm"
                                        />
                                    </div>
                                    <div>
                                        <label
                                            class="mb-1 block text-xs font-medium text-gray-500"
                                            >Orthodontic Cover</label
                                        ><input
                                            v-model="
                                                sidebar.data.insurance
                                                    .ortho_cover
                                            "
                                            type="text"
                                            class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm"
                                        />
                                    </div>
                                </div>
                            </div>

                            <!-- Primary Responsible Party -->
                            <div
                                class="space-y-4 rounded-lg border border-gray-200 bg-white p-5 shadow-sm print:border-none print:shadow-none"
                            >
                                <h4
                                    class="border-b border-gray-100 pb-2 text-sm font-semibold text-gray-900"
                                >
                                    Primary Responsible Party
                                </h4>
                                <div
                                    class="grid grid-cols-1 gap-4 sm:grid-cols-2"
                                >
                                    <div>
                                        <label
                                            class="mb-1 block text-xs font-medium text-gray-500"
                                            >Relationship</label
                                        ><input
                                            v-model="
                                                sidebar.data.primary_party
                                                    .relationship
                                            "
                                            type="text"
                                            class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm"
                                        />
                                    </div>
                                    <div>
                                        <label
                                            class="mb-1 block text-xs font-medium text-gray-500"
                                            >First Name</label
                                        ><input
                                            v-model="
                                                sidebar.data.primary_party
                                                    .first_name
                                            "
                                            type="text"
                                            class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm"
                                        />
                                    </div>
                                    <div>
                                        <label
                                            class="mb-1 block text-xs font-medium text-gray-500"
                                            >Last Name</label
                                        ><input
                                            v-model="
                                                sidebar.data.primary_party
                                                    .last_name
                                            "
                                            type="text"
                                            class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm"
                                        />
                                    </div>
                                    <div>
                                        <label
                                            class="mb-1 block text-xs font-medium text-gray-500"
                                            >Mobile</label
                                        ><input
                                            v-model="
                                                sidebar.data.primary_party
                                                    .mobile
                                            "
                                            type="text"
                                            class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm"
                                        />
                                    </div>
                                    <div>
                                        <label
                                            class="mb-1 block text-xs font-medium text-gray-500"
                                            >Secondary Phone</label
                                        ><input
                                            v-model="
                                                sidebar.data.primary_party
                                                    .secondary_phone
                                            "
                                            type="text"
                                            class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm"
                                        />
                                    </div>
                                    <div>
                                        <label
                                            class="mb-1 block text-xs font-medium text-gray-500"
                                            >Email</label
                                        ><input
                                            v-model="
                                                sidebar.data.primary_party.email
                                            "
                                            type="email"
                                            class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm"
                                        />
                                    </div>
                                </div>
                            </div>

                            <!-- Secondary Responsible Party -->
                            <div
                                class="space-y-4 rounded-lg border border-gray-200 bg-white p-5 shadow-sm print:border-none print:shadow-none"
                            >
                                <h4
                                    class="border-b border-gray-100 pb-2 text-sm font-semibold text-gray-900"
                                >
                                    Secondary Responsible Party
                                </h4>
                                <div
                                    class="grid grid-cols-1 gap-4 sm:grid-cols-2"
                                >
                                    <div>
                                        <label
                                            class="mb-1 block text-xs font-medium text-gray-500"
                                            >Same as Primary?</label
                                        >
                                        <select
                                            v-model="
                                                sidebar.data.secondary_party
                                                    .same_as_primary
                                            "
                                            class="w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm"
                                        >
                                            <option value="Yes">Yes</option>
                                            <option value="No">No</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label
                                            class="mb-1 block text-xs font-medium text-gray-500"
                                            >Release Info?</label
                                        >
                                        <select
                                            v-model="
                                                sidebar.data.secondary_party
                                                    .release_info
                                            "
                                            class="w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm"
                                        >
                                            <option value="Yes">Yes</option>
                                            <option value="No">No</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label
                                            class="mb-1 block text-xs font-medium text-gray-500"
                                            >Relationship</label
                                        ><input
                                            v-model="
                                                sidebar.data.secondary_party
                                                    .relationship
                                            "
                                            type="text"
                                            class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm"
                                        />
                                    </div>
                                    <div>
                                        <label
                                            class="mb-1 block text-xs font-medium text-gray-500"
                                            >First Name</label
                                        ><input
                                            v-model="
                                                sidebar.data.secondary_party
                                                    .first_name
                                            "
                                            type="text"
                                            class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm"
                                        />
                                    </div>
                                    <div>
                                        <label
                                            class="mb-1 block text-xs font-medium text-gray-500"
                                            >Last Name</label
                                        ><input
                                            v-model="
                                                sidebar.data.secondary_party
                                                    .last_name
                                            "
                                            type="text"
                                            class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm"
                                        />
                                    </div>
                                    <div>
                                        <label
                                            class="mb-1 block text-xs font-medium text-gray-500"
                                            >Mobile</label
                                        ><input
                                            v-model="
                                                sidebar.data.secondary_party
                                                    .mobile
                                            "
                                            type="text"
                                            class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm"
                                        />
                                    </div>
                                </div>
                            </div>

                            <!-- Medical History Checklist -->
                            <div
                                class="space-y-4 rounded-lg border border-gray-200 bg-white p-5 shadow-sm print:border-none print:shadow-none"
                            >
                                <h4
                                    class="border-b border-gray-100 pb-2 text-sm font-semibold text-gray-900"
                                >
                                    Medical History
                                </h4>
                                <div
                                    v-for="cond in medicalConditionsConfig"
                                    :key="cond.id"
                                    class="flex flex-col gap-2 border-b border-gray-100 pb-3"
                                >
                                    <label
                                        class="flex items-center gap-2 text-sm text-gray-700"
                                    >
                                        <input
                                            type="checkbox"
                                            v-model="
                                                sidebar.data.medical_history[
                                                    cond.id
                                                ].checked
                                            "
                                            class="rounded border-gray-300 text-[#0E84D8] focus:ring-[#0E84D8]"
                                        />
                                        <span>{{ cond.label }}</span>
                                    </label>
                                    <div
                                        v-if="
                                            sidebar.data.medical_history[
                                                cond.id
                                            ].checked
                                        "
                                        class="pl-6"
                                    >
                                        <input
                                            v-if="cond.extraType === 'text'"
                                            v-model="
                                                sidebar.data.medical_history[
                                                    cond.id
                                                ].details
                                            "
                                            type="text"
                                            :placeholder="cond.extraLabel"
                                            class="w-full rounded-md border border-gray-300 px-3 py-1.5 text-xs"
                                        />
                                        <select
                                            v-if="cond.extraType === 'select'"
                                            v-model="
                                                sidebar.data.medical_history[
                                                    cond.id
                                                ].type
                                            "
                                            class="w-full rounded-md border border-gray-300 bg-white px-3 py-1.5 text-xs"
                                        >
                                            <option
                                                v-for="opt in cond.options"
                                                :key="opt"
                                                :value="opt"
                                            >
                                                {{ opt }}
                                            </option>
                                        </select>
                                    </div>
                                </div>
                                <div>
                                    <label
                                        class="mb-1 block text-xs font-medium text-gray-500"
                                        >Allergies</label
                                    >
                                    <textarea
                                        v-model="sidebar.data.allergies"
                                        rows="2"
                                        class="w-full rounded-md border border-gray-300 p-2 text-sm"
                                    ></textarea>
                                </div>
                                <div>
                                    <label
                                        class="mb-1 block text-xs font-medium text-gray-500"
                                        >Current Medications</label
                                    >
                                    <textarea
                                        v-model="sidebar.data.medications"
                                        rows="2"
                                        class="w-full rounded-md border border-gray-300 p-2 text-sm"
                                    ></textarea>
                                </div>
                            </div>

                            <!-- Dental History Questions -->
                            <div
                                class="space-y-4 rounded-lg border border-gray-200 bg-white p-5 shadow-sm print:border-none print:shadow-none"
                            >
                                <h4
                                    class="border-b border-gray-100 pb-2 text-sm font-semibold text-gray-900"
                                >
                                    Dental History
                                </h4>
                                <div
                                    v-for="(q, key) in dentalQuestions"
                                    :key="key"
                                    class="flex flex-col gap-2 border-b border-gray-100 pb-3"
                                >
                                    <span class="text-sm text-gray-700">{{
                                        q.label
                                    }}</span>
                                    <div class="flex items-center gap-4">
                                        <label
                                            class="flex items-center gap-1 text-xs"
                                            ><input
                                                type="radio"
                                                :name="key"
                                                value="Yes"
                                                v-model="
                                                    sidebar.data.dental[key]
                                                "
                                            />
                                            Yes</label
                                        >
                                        <label
                                            class="flex items-center gap-1 text-xs"
                                            ><input
                                                type="radio"
                                                :name="key"
                                                value="No"
                                                v-model="
                                                    sidebar.data.dental[key]
                                                "
                                            />
                                            No</label
                                        >
                                    </div>
                                    <div
                                        v-if="
                                            sidebar.data.dental[key] ===
                                                'Yes' && q.extraType
                                        "
                                        class="pl-2"
                                    >
                                        <input
                                            v-if="q.extraType === 'text'"
                                            v-model="
                                                sidebar.data.dental[
                                                    key + 'Details'
                                                ]
                                            "
                                            type="text"
                                            :placeholder="q.extraLabel"
                                            class="w-full rounded-md border border-gray-300 px-3 py-1.5 text-xs"
                                        />
                                        <input
                                            v-if="q.extraType === 'date'"
                                            v-model="
                                                sidebar.data.dental
                                                    .lastDentistVisit
                                            "
                                            type="date"
                                            class="w-full rounded-md border border-gray-300 px-3 py-1.5 text-xs"
                                        />
                                    </div>
                                </div>
                                <div class="border-t border-gray-100 pt-3">
                                    <label
                                        class="mb-2 block text-xs font-semibold text-gray-700"
                                    >
                                        Patient / Guardian Signature:
                                    </label>
                                    <div
                                        v-if="sidebar.data.signature"
                                        class="inline-block rounded-lg border border-gray-200 bg-gray-50 p-2"
                                    >
                                        <img
                                            :src="sidebar.data.signature"
                                            alt="Dental History Signature"
                                            class="h-36 cursor-pointer object-contain hover:opacity-95"
                                            @click="
                                                openImageModal(
                                                    sidebar.data.signature,
                                                )
                                            "
                                        />
                                    </div>
                                    <span
                                        v-else
                                        class="text-xs italic text-gray-400"
                                    >
                                        No signature recorded.
                                    </span>
                                </div>
                            </div>

                            <!-- Photos & X-Rays -->
                            <div
                                v-if="sidebar.data.add_photos === 'Yes'"
                                class="space-y-4 rounded-lg border border-gray-200 bg-white p-5 shadow-sm print:border-none print:shadow-none"
                            >
                                <h4
                                    class="border-b border-gray-100 pb-2 text-sm font-semibold text-gray-900"
                                >
                                    Photos & X-rays
                                </h4>
                                <div
                                    class="grid grid-cols-2 gap-4 sm:grid-cols-3"
                                >
                                    <div
                                        v-for="(label, key) in photoFields"
                                        :key="key"
                                        class="rounded border border-gray-200 p-2 text-center"
                                    >
                                        <span
                                            class="mb-2 block truncate text-xs font-medium text-gray-600"
                                            :title="label"
                                            >{{ label }}</span
                                        >
                                        <div
                                            v-if="sidebar.data.photos?.[key]"
                                            class="group relative"
                                        >
                                            <img
                                                :src="sidebar.data.photos[key]"
                                                alt=""
                                                class="h-24 w-full cursor-pointer rounded object-cover"
                                                @click="
                                                    openImageModal(
                                                        sidebar.data.photos[
                                                            key
                                                        ],
                                                    )
                                                "
                                            />
                                            <button
                                                @click.prevent="
                                                    removeSidebarPhoto(key)
                                                "
                                                class="absolute right-1 top-1 rounded-full bg-red-600 p-1 text-white opacity-0 transition-opacity group-hover:opacity-100 print:hidden"
                                            >
                                                ✕
                                            </button>
                                        </div>
                                        <input
                                            v-else
                                            type="file"
                                            @change="
                                                handleSidebarFileUpload(
                                                    $event,
                                                    key,
                                                )
                                            "
                                            class="w-full text-xs print:hidden"
                                        />
                                    </div>
                                </div>
                            </div>

                            <!-- Consent Forms Display -->
                            <div
                                class="space-y-4 rounded-lg border border-gray-200 bg-white p-5 shadow-sm print:border-none print:shadow-none"
                            >
                                <h4
                                    class="border-b border-gray-100 pb-2 text-sm font-semibold text-gray-900"
                                >
                                    Consent Forms
                                </h4>
                                <div
                                    v-for="(consent, index) in consentSections"
                                    :key="index"
                                    class="mb-8 overflow-hidden rounded-xl border border-slate-200"
                                >
                                    <div
                                        class="border-b border-slate-200 bg-slate-100 px-6 py-4"
                                    >
                                        <h3
                                            class="text-lg font-bold text-slate-800"
                                        >
                                            {{ consent.title }}
                                        </h3>
                                    </div>

                                    <div class="p-6">
                                        <!-- Transcribed Text Container from OnlineForm.vue -->
                                        <div
                                            :id="'consent-text-' + consent.key"
                                            class="mb-6 max-h-[450px] space-y-4 overflow-y-auto rounded-lg border border-slate-200 bg-slate-50 p-6 text-sm leading-relaxed text-slate-700 shadow-inner"
                                        >
                                            <!-- APPOINTMENT POLICY -->
                                            <div
                                                v-if="
                                                    consent.key ===
                                                    'appointmentPolicy'
                                                "
                                                class="space-y-3"
                                            >
                                                <p>
                                                    Thank you for choosing
                                                    Bright Smiles to take care
                                                    of your family's orthodontic
                                                    needs. Please be aware of
                                                    the following:
                                                </p>
                                                <ul
                                                    class="list-disc space-y-2 pl-5"
                                                >
                                                    <li>
                                                        Our goal is to offer you
                                                        the best treatment at an
                                                        affordable price, in the
                                                        most convenient way,
                                                        however, it may not
                                                        always be possible to
                                                        see you at your
                                                        preferred time.
                                                    </li>
                                                    <li>
                                                        You should also know
                                                        that even though Dr Tai
                                                        may see patients at
                                                        several locations, the
                                                        one closest to your
                                                        address is the location
                                                        you are accepting
                                                        treatment at.
                                                    </li>
                                                    <li>
                                                        Although we may be able
                                                        to see you at a
                                                        different location, this
                                                        is solely at the
                                                        discretion of Dr Tai.
                                                        Not all procedures are
                                                        performed at all
                                                        locations, and changes
                                                        to your location where
                                                        allowed may incur
                                                        additional costs.
                                                    </li>
                                                    <li>
                                                        Please take measures to
                                                        remember the details of
                                                        your appointments and
                                                        attend on time. We do
                                                        send reminders, however,
                                                        technological errors can
                                                        occur, so it is not
                                                        always possible for us
                                                        to do so.
                                                    </li>
                                                    <li>
                                                        Our orthodontic
                                                        appointments are
                                                        normally scheduled with
                                                        1, 2, or 3 month
                                                        <strong
                                                            >intervals. It is
                                                            your responsibility
                                                            to book these
                                                            visits</strong
                                                        >
                                                        as directed by our
                                                        clinic. These
                                                        appointments are at our
                                                        clinic and should be
                                                        scheduled in advance and
                                                        at the end of each
                                                        visit.
                                                    </li>
                                                    <li>
                                                        If you miss or cancel
                                                        your appointment it is
                                                        your responsibility to
                                                        rebook this as close to
                                                        the original date as
                                                        possible to ensure
                                                        continuity of care.
                                                    </li>
                                                    <li>
                                                        Our goal is to do our
                                                        best for you.
                                                        <strong
                                                            >Please report any
                                                            breakages as soon as
                                                            they occur</strong
                                                        >, so that your
                                                        treatment is not
                                                        compromised. The doctor
                                                        will also need to
                                                        allocate more time to
                                                        repair the breakage so
                                                        that other patients are
                                                        not waiting.
                                                    </li>
                                                    <li
                                                        class="font-semibold text-red-600"
                                                    >
                                                        We ask that you give us
                                                        a minimum of 24 hours'
                                                        notice to cancel or
                                                        reschedule an
                                                        appointment to enable us
                                                        to make the necessary
                                                        staffing and clinical
                                                        arrangements and to
                                                        avoid missed appointment
                                                        fees.
                                                    </li>
                                                    <li>
                                                        The Doctor/s are
                                                        committed to their
                                                        Continuing Professional
                                                        Development and they are
                                                        required to attend
                                                        overseas / interstate
                                                        congress meetings and
                                                        lectures. This may
                                                        disrupt the doctor/s
                                                        regular appointment
                                                        schedule, however, every
                                                        endeavour to minimise
                                                        disruption to patient
                                                        treatment will be made
                                                        where possible.
                                                    </li>
                                                </ul>
                                            </div>

                                            <!-- FINANCIAL CONSENT FORM (1) -->
                                            <div
                                                v-else-if="
                                                    consent.key ===
                                                    'financialConsent1'
                                                "
                                                class="space-y-4"
                                            >
                                                <p>
                                                    Thank you for the
                                                    opportunity to facilitate
                                                    your Orthodontic treatment.
                                                </p>
                                                <p>
                                                    Our Practice has a 'pay on
                                                    the day' policy. As such, we
                                                    would like to advise you of
                                                    the fees that may apply to
                                                    your appointments.
                                                </p>
                                                <p>
                                                    When booking your first
                                                    visit, a non-refundable
                                                    deposit of $50 is required.
                                                    This is credited to your
                                                    account and deducted from
                                                    your total fee on the day.
                                                </p>

                                                <div
                                                    class="overflow-x-auto rounded-lg border border-slate-200"
                                                >
                                                    <table
                                                        class="w-full text-left text-xs"
                                                    >
                                                        <thead
                                                            class="bg-slate-200 font-semibold text-slate-800"
                                                        >
                                                            <tr>
                                                                <th
                                                                    class="p-2.5"
                                                                >
                                                                    Procedure
                                                                </th>
                                                                <th
                                                                    class="p-2.5"
                                                                >
                                                                    Item Code
                                                                </th>
                                                                <th
                                                                    class="p-2.5"
                                                                >
                                                                    Fee
                                                                </th>
                                                            </tr>
                                                        </thead>
                                                        <tbody
                                                            class="divide-y divide-slate-200 bg-white"
                                                        >
                                                            <tr>
                                                                <td class="p-2">
                                                                    Initial
                                                                    Consultation
                                                                </td>
                                                                <td class="p-2">
                                                                    Item #011
                                                                </td>
                                                                <td class="p-2">
                                                                    $150
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td class="p-2">
                                                                    Extended
                                                                    Consultation
                                                                </td>
                                                                <td class="p-2">
                                                                    Item #017
                                                                </td>
                                                                <td class="p-2">
                                                                    $200
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td class="p-2">
                                                                    Digital
                                                                    Study Models
                                                                </td>
                                                                <td class="p-2">
                                                                    Item #071 x
                                                                    2
                                                                </td>
                                                                <td class="p-2">
                                                                    $150 ($75
                                                                    upper and
                                                                    $75 lower)
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td class="p-2">
                                                                    Photos
                                                                    Intraoral
                                                                </td>
                                                                <td class="p-2">
                                                                    Item #072
                                                                </td>
                                                                <td class="p-2">
                                                                    $75
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td class="p-2">
                                                                    Photos
                                                                    Extraoral
                                                                </td>
                                                                <td class="p-2">
                                                                    Item #073
                                                                </td>
                                                                <td class="p-2">
                                                                    $75
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td class="p-2">
                                                                    Diagnostic
                                                                    Modelling
                                                                </td>
                                                                <td class="p-2">
                                                                    Item #074
                                                                </td>
                                                                <td class="p-2">
                                                                    $100 (move
                                                                    teeth to
                                                                    evaluate
                                                                    predicted
                                                                    outcomes)
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td class="p-2">
                                                                    Panoramic
                                                                    Radiograph
                                                                </td>
                                                                <td class="p-2">
                                                                    Item #037
                                                                </td>
                                                                <td class="p-2">
                                                                    $100
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td class="p-2">
                                                                    Lateral
                                                                    Cephalogram
                                                                </td>
                                                                <td class="p-2">
                                                                    Item #036
                                                                </td>
                                                                <td class="p-2">
                                                                    $100
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td class="p-2">
                                                                    Cephalometric
                                                                    Analysis
                                                                </td>
                                                                <td class="p-2">
                                                                    Item #081
                                                                </td>
                                                                <td class="p-2">
                                                                    $50
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td class="p-2">
                                                                    Panoramic
                                                                    Analysis
                                                                </td>
                                                                <td class="p-2">
                                                                    Item #082
                                                                </td>
                                                                <td class="p-2">
                                                                    $50
                                                                </td>
                                                            </tr>
                                                        </tbody>
                                                    </table>
                                                </div>
                                                <p
                                                    class="text-xs italic text-slate-500"
                                                >
                                                    ***This may be discounted
                                                    depending on diagnostic
                                                    requirements
                                                </p>

                                                <h4
                                                    class="pt-2 font-bold text-slate-800"
                                                >
                                                    Deband records at the end of
                                                    your treatment:
                                                </h4>
                                                <div
                                                    class="overflow-x-auto rounded-lg border border-slate-200"
                                                >
                                                    <table
                                                        class="w-full divide-y divide-slate-200 bg-white text-left text-xs"
                                                    >
                                                        <tbody>
                                                            <tr>
                                                                <td class="p-2">
                                                                    Consultation
                                                                </td>
                                                                <td class="p-2">
                                                                    Item #011
                                                                </td>
                                                                <td class="p-2">
                                                                    $150
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td class="p-2">
                                                                    Digital
                                                                    Study Models
                                                                </td>
                                                                <td class="p-2">
                                                                    Item #071x2
                                                                </td>
                                                                <td class="p-2">
                                                                    $150 ($75
                                                                    upper and
                                                                    $75 lower)
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td class="p-2">
                                                                    Photos
                                                                    Intraoral
                                                                </td>
                                                                <td class="p-2">
                                                                    Item #072
                                                                </td>
                                                                <td class="p-2">
                                                                    $75
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td class="p-2">
                                                                    Photos
                                                                    Extraoral
                                                                </td>
                                                                <td class="p-2">
                                                                    Item #073
                                                                </td>
                                                                <td class="p-2">
                                                                    $75
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td class="p-2">
                                                                    Panoramic
                                                                    Radiograph
                                                                </td>
                                                                <td class="p-2">
                                                                    Item #037
                                                                </td>
                                                                <td class="p-2">
                                                                    $100
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td class="p-2">
                                                                    Lateral
                                                                    Cephalogram
                                                                </td>
                                                                <td class="p-2">
                                                                    Item #036
                                                                </td>
                                                                <td class="p-2">
                                                                    $100
                                                                </td>
                                                            </tr>
                                                        </tbody>
                                                    </table>
                                                </div>

                                                <h4
                                                    class="pt-2 font-bold text-slate-800"
                                                >
                                                    Extra charges that may incur
                                                    during treatment if
                                                    required:
                                                </h4>
                                                <div
                                                    class="overflow-x-auto rounded-lg border border-slate-200"
                                                >
                                                    <table
                                                        class="w-full divide-y divide-slate-200 bg-white text-left text-xs"
                                                    >
                                                        <tbody>
                                                            <tr>
                                                                <td class="p-2">
                                                                    Cephalometric
                                                                    Analysis
                                                                </td>
                                                                <td class="p-2">
                                                                    Item #081
                                                                </td>
                                                                <td class="p-2">
                                                                    $50
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td class="p-2">
                                                                    Panoramic
                                                                    Analysis
                                                                </td>
                                                                <td class="p-2">
                                                                    Item #082
                                                                </td>
                                                                <td class="p-2">
                                                                    $50
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td class="p-2">
                                                                    Simple
                                                                    Referral
                                                                    Letter
                                                                </td>
                                                                <td class="p-2">
                                                                    Item #019
                                                                </td>
                                                                <td class="p-2">
                                                                    $50
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td class="p-2">
                                                                    Referral
                                                                    Report
                                                                </td>
                                                                <td class="p-2">
                                                                    Item #019
                                                                </td>
                                                                <td class="p-2">
                                                                    $200
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td class="p-2">
                                                                    Reshaping of
                                                                    teeth
                                                                </td>
                                                                <td class="p-2">
                                                                    Item #171
                                                                </td>
                                                                <td class="p-2">
                                                                    $30 (per
                                                                    tooth)
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td class="p-2">
                                                                    Gingivectomy
                                                                </td>
                                                                <td class="p-2">
                                                                    Item #231
                                                                </td>
                                                                <td class="p-2">
                                                                    $50 (per
                                                                    tooth)
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td class="p-2">
                                                                    Plastic
                                                                    Retainer
                                                                </td>
                                                                <td class="p-2">
                                                                    Item #811
                                                                </td>
                                                                <td class="p-2">
                                                                    $250 (per
                                                                    arch)
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td class="p-2">
                                                                    Bonded
                                                                    Retainer
                                                                </td>
                                                                <td class="p-2">
                                                                    Item #845
                                                                </td>
                                                                <td class="p-2">
                                                                    $500 (per
                                                                    arch)
                                                                </td>
                                                            </tr>
                                                        </tbody>
                                                    </table>
                                                </div>

                                                <p
                                                    class="pt-1 font-semibold text-slate-800"
                                                >
                                                    Note: Most of the items that
                                                    are quoted above are
                                                    considered General Dental
                                                    codes
                                                </p>
                                                <p>
                                                    Please bring your Private
                                                    Health Insurer's card (e.g.,
                                                    Medibank, HBF, NIB, HCF,
                                                    etc) so that we can help you
                                                    claim on the day of your
                                                    appointment. Dr Tai reserves
                                                    the right to adjust the fees
                                                    whenever appropriate.
                                                </p>
                                                <p>
                                                    The fees above are
                                                    indicative of the associated
                                                    procedures and are
                                                    autonomous to any treatment
                                                    decisions you may make,
                                                    including whether or not to
                                                    proceed with treatment.
                                                </p>
                                            </div>

                                            <!-- FINANCIAL CONSENT (2) -->
                                            <div
                                                v-else-if="
                                                    consent.key ===
                                                    'financialConsent2'
                                                "
                                                class="space-y-4"
                                            >
                                                <p
                                                    class="font-semibold text-slate-800"
                                                >
                                                    You should be aware of the
                                                    following financial
                                                    obligations before agreeing
                                                    to proceeding with treatment
                                                </p>

                                                <h4
                                                    class="border-b pb-1 font-bold uppercase tracking-wide text-slate-800"
                                                >
                                                    ACCOUNTS
                                                </h4>
                                                <ul
                                                    class="list-disc space-y-2 pl-5"
                                                >
                                                    <li>
                                                        The
                                                        patient/parent/guardian
                                                        signing the financial
                                                        agreement is established
                                                        as the responsible party
                                                        for the patient,
                                                        including instances in
                                                        which a divorce decree
                                                        specifies shared
                                                        responsibilities.
                                                    </li>
                                                    <li>
                                                        I / We the person(s) who
                                                        have signed this
                                                        agreement as the
                                                        "guarantor/responsible
                                                        party" hereby guarantee
                                                        payment of the patients
                                                        account and all monies
                                                        owed by the patient to
                                                        the clinic.
                                                    </li>
                                                    <li>
                                                        If another person (e.g.
                                                        a relative) is nominated
                                                        or agrees to pay for
                                                        treatment, any monies
                                                        owing on the account
                                                        that are not paid by
                                                        this person whether it
                                                        be related to the
                                                        quotation or charges
                                                        accumulated during or
                                                        after the end of
                                                        treatment, will
                                                        automatically be the
                                                        responsibility of the
                                                        patient or
                                                        parent/guardian.
                                                    </li>
                                                    <li>
                                                        All accounts are
                                                        Pay-on-the-day unless
                                                        otherwise stipulated on
                                                        the contract terms.
                                                    </li>
                                                    <li>
                                                        For payments made
                                                        upfront we accept
                                                        Electronic Funds
                                                        Transfers (EFT), Credit
                                                        cards, Debit cards, and
                                                        Cash - Please ensure you
                                                        receive an itemized
                                                        receipt (especially for
                                                        Cash deposits) to ensure
                                                        staff are always able to
                                                        check that this money
                                                        has be accounted for
                                                        properly in our
                                                        reconciliation.
                                                    </li>
                                                    <li>
                                                        There will be a
                                                        <strong
                                                            >$25.00
                                                            charge</strong
                                                        >
                                                        for any Fees that you
                                                        are unable to pay on the
                                                        day, that are declined
                                                        by your financial
                                                        institution, or amounts
                                                        that are owing for each
                                                        month that it remains
                                                        outstanding.
                                                    </li>
                                                    <li>
                                                        <span
                                                            class="font-semibold text-red-600"
                                                            >Please remember to
                                                            bring your health
                                                            fund card to every
                                                            appointment as your
                                                            quoted fee does not
                                                            cover all aspects of
                                                            your
                                                            treatment;</span
                                                        >
                                                        <span>
                                                            only the standard
                                                            orthodontics with
                                                            your nominated
                                                            appliance (e.g.
                                                            plate, clear
                                                            aligners, or
                                                            braces).
                                                        </span>
                                                        <strong
                                                            >We sincerely try
                                                            our best to ensure
                                                            there are no "hidden
                                                            fees", but it is not
                                                            always possible to
                                                            anticipate all
                                                            procedures that may
                                                            be required during
                                                            the several years
                                                            that it may take to
                                                            complete your
                                                            treatment.</strong
                                                        >
                                                        As a gesture of
                                                        goodwill, many
                                                        procedures that may be
                                                        required during this
                                                        time may be discounted
                                                        significantly during
                                                        treatment if you have
                                                        remembered to bring your
                                                        health fund card to your
                                                        appointment.
                                                    </li>
                                                </ul>

                                                <h4
                                                    class="border-b pb-1 pt-2 font-bold uppercase tracking-wide text-slate-800"
                                                >
                                                    DEBT COLLECTION
                                                </h4>
                                                <ul
                                                    class="list-disc space-y-2 pl-5"
                                                >
                                                    <li>
                                                        If the account holder
                                                        defaults in all or any
                                                        of the financial
                                                        contract any dishonoured
                                                        cheques, fees,
                                                        collection costs, legal
                                                        costs whatsoever charged
                                                        on scale shall be paid
                                                        by the account holder on
                                                        demand.
                                                    </li>
                                                    <li>
                                                        If the account holder
                                                        defaults in all or any
                                                        of their obligations
                                                        under their financial
                                                        contract being a person
                                                        dies, commits an act of
                                                        bankruptcy or
                                                        receivership any
                                                        security given or monies
                                                        paid by the account
                                                        holder may be lawfully
                                                        recovered by Bright
                                                        Smiles Bunbury
                                                        Orthodontic Centre
                                                    </li>
                                                </ul>

                                                <h4
                                                    class="border-b pb-1 pt-2 font-bold uppercase tracking-wide text-slate-800"
                                                >
                                                    ADDITIONAL CHARGES
                                                </h4>
                                                <ul
                                                    class="list-disc space-y-2 pl-5"
                                                >
                                                    <li>
                                                        Additional charges may
                                                        be incurred for lost or
                                                        broken appliances,
                                                        extended treatment time
                                                        due to non-compliance,
                                                        or re-treatment made
                                                        necessary by the lack of
                                                        retainer wear.
                                                    </li>
                                                    <li>
                                                        At the end of and at
                                                        times during treatment
                                                        (especially before
                                                        surgery), records
                                                        (photos, x-rays & scan)
                                                        will need to be taken.
                                                        <strong
                                                            >Please note these
                                                            are not included in
                                                            the treatment
                                                            quotation.</strong
                                                        >
                                                    </li>
                                                </ul>
                                            </div>

                                            <!-- INFORMED CONSENT -->
                                            <div
                                                v-else-if="
                                                    consent.key ===
                                                    'informedConsent'
                                                "
                                                class="space-y-4"
                                            >
                                                <img
                                                    src="/images/BrightSmiles.png"
                                                    onerror="
                                                        this.onerror = null;
                                                        this.src =
                                                            'https://placehold.co/300x80/000000/ffffff?text=Bright+Smiles&font=Montserrat';
                                                    "
                                                    alt="Bright Smiles Orthodontics"
                                                    class="mb-6 h-10 object-contain"
                                                />
                                                <h4
                                                    class="border-b pb-1 text-base font-bold uppercase tracking-wide text-slate-800"
                                                >
                                                    BrightSmiles Bunbury
                                                    Orthodontic Centre —
                                                    Informed Consent Form
                                                </h4>

                                                <div
                                                    class="grid grid-cols-1 gap-4 md:grid-cols-2"
                                                >
                                                    <div>
                                                        <h5
                                                            class="font-bold text-slate-800"
                                                        >
                                                            Results and Length
                                                            of Treatment
                                                        </h5>
                                                        <p
                                                            class="text-xs leading-relaxed"
                                                        >
                                                            Our ability to
                                                            straighten your
                                                            teeth depends on
                                                            many factors
                                                            including keeping
                                                            regular
                                                            appointments,
                                                            maintaining good
                                                            oral hygiene, and
                                                            patient cooperation.
                                                            Please understand
                                                            that changes in the
                                                            original treatment
                                                            plan may be
                                                            necessary when
                                                            unforeseen things
                                                            occur and there may
                                                            be additional
                                                            expenses in these
                                                            circumstances. Our
                                                            goal is to achieve
                                                            an improvement and
                                                            give you the best
                                                            result we can within
                                                            your financial
                                                            means, in a
                                                            professionally
                                                            acceptable
                                                            timeframe.
                                                        </p>
                                                        <p
                                                            class="mt-1 text-xs leading-relaxed"
                                                        >
                                                            If patients decide
                                                            to stop or alter
                                                            their treatment
                                                            before it is
                                                            finished the risk of
                                                            complications is
                                                            higher and
                                                            compromises must be
                                                            accepted. Whilst we
                                                            recognise your right
                                                            to make decisions
                                                            during your
                                                            treatment, our
                                                            clinic is not liable
                                                            for any consequences
                                                            if you decide to
                                                            take matters into
                                                            your own hands.
                                                        </p>
                                                    </div>

                                                    <div>
                                                        <h5
                                                            class="font-bold text-slate-800"
                                                        >
                                                            Relapse
                                                        </h5>
                                                        <p
                                                            class="text-xs leading-relaxed"
                                                        >
                                                            It is natural for
                                                            teeth move as we
                                                            age, however,
                                                            wearing retainers
                                                            will help your teeth
                                                            stay in position.
                                                            These need to be
                                                            worn ~24hrs/day for
                                                            the first 6-12
                                                            months. After this
                                                            time, may be able to
                                                            reduce this to
                                                            ~12hrs/day (night
                                                            time) if the teeth
                                                            have not moved and
                                                            there is no
                                                            tightness or
                                                            pressure felt after
                                                            the period of time
                                                            the retainer/s have
                                                            not be worn. If you
                                                            do not wear your
                                                            retainers enough,
                                                            you must accept that
                                                            the teeth may move
                                                            and if that
                                                            additional treatment
                                                            may be required to
                                                            restraighten them if
                                                            you decide to do
                                                            this.
                                                        </p>
                                                    </div>

                                                    <div>
                                                        <h5
                                                            class="font-bold text-slate-800"
                                                        >
                                                            Decalcification and
                                                            Dental Caries
                                                        </h5>
                                                        <p
                                                            class="text-xs leading-relaxed"
                                                        >
                                                            Keeping your teeth
                                                            clean is vital
                                                            during treatment. If
                                                            cavities form or the
                                                            teeth are at risk of
                                                            damage, the
                                                            orthodontist may be
                                                            forced to stop
                                                            treatment
                                                            prematurely.
                                                            Therefore, it is
                                                            important that you
                                                            see your dentist
                                                            every 6 months
                                                            during your
                                                            orthodontic
                                                            treatment.
                                                        </p>
                                                    </div>

                                                    <div>
                                                        <h5
                                                            class="font-bold text-slate-800"
                                                        >
                                                            Root Shortening
                                                        </h5>
                                                        <p
                                                            class="text-xs leading-relaxed"
                                                        >
                                                            The roots of teeth
                                                            become shorter
                                                            during orthodontic
                                                            treatment. The
                                                            amount is usually
                                                            less than 1mm per
                                                            year, but in rare
                                                            cases it may be a
                                                            lot more and cause
                                                            the teeth to be
                                                            become loose;
                                                            affecting the
                                                            longevity of the
                                                            teeth involved. As a
                                                            precaution, if your
                                                            teeth become very
                                                            loose during
                                                            treatment please let
                                                            us know immediately.
                                                        </p>
                                                    </div>

                                                    <div>
                                                        <h5
                                                            class="font-bold text-slate-800"
                                                        >
                                                            Nerve Damage
                                                        </h5>
                                                        <p
                                                            class="text-xs leading-relaxed"
                                                        >
                                                            Orthodontic
                                                            treatment is safe
                                                            and does not cause
                                                            significant nerve
                                                            damage. Previous
                                                            trauma may, however,
                                                            worsen during
                                                            treatment and if
                                                            this occurs
                                                            additional forms of
                                                            treatment may be
                                                            required.
                                                        </p>
                                                    </div>

                                                    <div>
                                                        <h5
                                                            class="font-bold text-slate-800"
                                                        >
                                                            Gum Disease
                                                        </h5>
                                                        <p
                                                            class="text-xs leading-relaxed"
                                                        >
                                                            Severe gum disease
                                                            or recession may
                                                            develop or worsen
                                                            during orthodontic
                                                            treatment due to
                                                            many factors, most
                                                            often due to
                                                            inadequate oral
                                                            hygiene. If you
                                                            already have
                                                            advanced gum disease
                                                            you must have your
                                                            general dentist or a
                                                            periodontist,
                                                            monitor this every
                                                            3-6 months because
                                                            if your gums become
                                                            too unhealthy, we
                                                            may have to stop or
                                                            pause your
                                                            treatment.
                                                        </p>
                                                    </div>

                                                    <div>
                                                        <h5
                                                            class="font-bold text-slate-800"
                                                        >
                                                            Extractions and
                                                            Exposures
                                                        </h5>
                                                        <p
                                                            class="text-xs leading-relaxed"
                                                        >
                                                            Some cases will
                                                            require the removal
                                                            of teeth to provide
                                                            the space for
                                                            straightening. At
                                                            other times, a tooth
                                                            underneath the gum
                                                            may need to be
                                                            exposed and guided
                                                            into the mouth and
                                                            its correct
                                                            position. There are
                                                            additional risks
                                                            associated with each
                                                            of the above which
                                                            you should discuss
                                                            with your
                                                            orthodontist and
                                                            surgeon prior
                                                            treatment.
                                                        </p>
                                                    </div>

                                                    <div>
                                                        <h5
                                                            class="font-bold text-slate-800"
                                                        >
                                                            Impacted, Ankylosed,
                                                            or Unerupted Teeth
                                                        </h5>
                                                        <p
                                                            class="text-xs leading-relaxed"
                                                        >
                                                            Impacted teeth are a
                                                            complex problem that
                                                            occurs for many
                                                            reasons and early
                                                            treatment is often
                                                            required to be
                                                            successful. We will
                                                            try our best with
                                                            such teeth, however,
                                                            not all teeth can be
                                                            saved or aligned as
                                                            some may be fused to
                                                            the bone and require
                                                            removal.
                                                        </p>
                                                    </div>

                                                    <div>
                                                        <h5
                                                            class="font-bold text-slate-800"
                                                        >
                                                            Jaw Surgery
                                                        </h5>
                                                        <p
                                                            class="text-xs leading-relaxed"
                                                        >
                                                            Oral surgery may be
                                                            necessary to correct
                                                            severe crowding or
                                                            jaw issues. If this
                                                            is required, the
                                                            financial costs,
                                                            risks associated
                                                            with anaesthesia and
                                                            proper healing must
                                                            be considered prior
                                                            to treatment. You
                                                            should discuss these
                                                            with your Oral &
                                                            Maxillofacial
                                                            Surgeon prior to
                                                            making your decision
                                                            to start treatment.
                                                        </p>
                                                    </div>

                                                    <div>
                                                        <h5
                                                            class="font-bold text-slate-800"
                                                        >
                                                            Existing
                                                            Restorations &
                                                            Compromised Teeth
                                                        </h5>
                                                        <p
                                                            class="text-xs leading-relaxed"
                                                        >
                                                            Weak or compromised
                                                            teeth such as those
                                                            with large fillings
                                                            will generally
                                                            continue to weaken
                                                            or break during
                                                            life. They may also
                                                            break down during
                                                            your orthodontic
                                                            treatment and this
                                                            is a risk that you
                                                            must accept if you
                                                            choose to proceed.
                                                            As such, fillings,
                                                            crowns, and even
                                                            root canals may also
                                                            be needed or require
                                                            replacing if changes
                                                            occur during
                                                            treatment.
                                                        </p>
                                                    </div>

                                                    <div>
                                                        <h5
                                                            class="font-bold text-slate-800"
                                                        >
                                                            Additional
                                                            Procedures may be
                                                            needed & add costs
                                                        </h5>
                                                        <p
                                                            class="text-xs leading-relaxed"
                                                        >
                                                            Due to the wide
                                                            variation in the
                                                            number of teeth,
                                                            their size and
                                                            shape, etc.,
                                                            achievement of an
                                                            ideal result (for
                                                            example, complete
                                                            closure of a space)
                                                            may not be possible
                                                            for all patients. In
                                                            some cases, cosmetic
                                                            or other forms of
                                                            dental treatment
                                                            (e.g. filing down or
                                                            reshaping the teeth
                                                            with the drill or
                                                            cosmetic filling)
                                                            may be also be
                                                            required and
                                                            represent additional
                                                            costs not included
                                                            in the orthodontic
                                                            treatment fee
                                                            quoted.
                                                        </p>
                                                    </div>

                                                    <div>
                                                        <h5
                                                            class="font-bold text-slate-800"
                                                        >
                                                            Jaw Pain, Clicking,
                                                            and Other Problems
                                                        </h5>
                                                        <p
                                                            class="text-xs leading-relaxed"
                                                        >
                                                            Jaw problems such as
                                                            clicking, or pain
                                                            are generally
                                                            unrelated to tooth
                                                            movement, however,
                                                            if you do experience
                                                            this or it worsens
                                                            at the same time as
                                                            your treatment, you
                                                            should contact us as
                                                            we may need to refer
                                                            you to a dental jaw
                                                            joint specialist. In
                                                            rare circumstances
                                                            surgery may be
                                                            involved to treat
                                                            such problems and if
                                                            so this will
                                                            increase the cost of
                                                            treatment.
                                                        </p>
                                                    </div>

                                                    <div>
                                                        <h5
                                                            class="font-bold text-slate-800"
                                                        >
                                                            General Health
                                                            Problems or
                                                            Allergies
                                                        </h5>
                                                        <p
                                                            class="text-xs leading-relaxed"
                                                        >
                                                            General health
                                                            problems or
                                                            allergies can affect
                                                            orthodontic
                                                            treatment and as
                                                            such you should keep
                                                            your orthodontist
                                                            informed of all the
                                                            healthcare providers
                                                            you see, medical
                                                            health issues, and
                                                            the medications that
                                                            you may take. If you
                                                            think you have or
                                                            develop medical
                                                            concerns regarding
                                                            your treatment it is
                                                            your responsibility
                                                            to have your doctor
                                                            send an official
                                                            letter to us
                                                            expressing these
                                                            concerns before we
                                                            can act on them
                                                            officially.
                                                        </p>
                                                    </div>

                                                    <div>
                                                        <h5
                                                            class="font-bold text-slate-800"
                                                        >
                                                            SMOKING & TOBACCO
                                                            USE
                                                        </h5>
                                                        <p
                                                            class="text-xs leading-relaxed"
                                                        >
                                                            Smoking has been
                                                            shown to compromise
                                                            health of the bone,
                                                            teeth, and gums. As
                                                            such, we do not
                                                            recommended
                                                            proceeding with
                                                            treatment if you
                                                            plan to smoke
                                                            excessively or
                                                            consistently during
                                                            treatment. If you do
                                                            you are at a much
                                                            higher risk of
                                                            complications and
                                                            must carefully
                                                            consider the
                                                            possibility of a
                                                            compromised result.
                                                        </p>
                                                    </div>
                                                </div>

                                                <p
                                                    class="pt-1 text-xs leading-relaxed"
                                                >
                                                    If any of the complications
                                                    mentioned above do occur, a
                                                    referral may be necessary to
                                                    your family dentist or
                                                    another dental or medical
                                                    specialist for further
                                                    treatment. Please note that
                                                    the fees for these services
                                                    are not included in the cost
                                                    for orthodontic treatment.
                                                </p>

                                                <p
                                                    class="text-xs font-semibold leading-relaxed text-red-600"
                                                >
                                                    Please understand that no
                                                    treatment will be 100%
                                                    effective, nor can any
                                                    predict exactly what will
                                                    happen in the future. We are
                                                    committed to our goal of
                                                    achieving our best for you,
                                                    however, if for any reason
                                                    treatment is stopped, please
                                                    understand that the fee is
                                                    non-refundable as most of
                                                    the cost is associated with
                                                    diagnosis, planning, and
                                                    fabrication, and insertion
                                                    of the appliances.
                                                </p>

                                                <div
                                                    class="mt-2 space-y-3 border-t pt-3"
                                                >
                                                    <h5
                                                        class="font-bold text-slate-800"
                                                    >
                                                        CONSENT TO UNDERGO
                                                        TREATMENT
                                                    </h5>
                                                    <p
                                                        class="text-xs leading-relaxed"
                                                    >
                                                        I fully understand the
                                                        risks associated with
                                                        and hereby consent to
                                                        the undertaking of
                                                        orthodontic treatment,
                                                        it's associated
                                                        procedures, the making
                                                        of diagnostic records,
                                                        including photos,
                                                        x-rays, and dental scans
                                                        before, during and at
                                                        its completion, by the
                                                        doctor(s) and staff
                                                        involved.
                                                    </p>

                                                    <h5
                                                        class="font-bold text-slate-800"
                                                    >
                                                        RELEASE OF PATIENT
                                                        INFORMATION
                                                    </h5>
                                                    <p
                                                        class="text-xs leading-relaxed"
                                                    >
                                                        I hereby authorise the
                                                        doctor/s to provide
                                                        other health care
                                                        providers with my/the
                                                        patient's health
                                                        information as deemed
                                                        appropriate.
                                                    </p>

                                                    <h5
                                                        class="font-bold text-slate-800"
                                                    >
                                                        MEDIA RELEASE
                                                    </h5>
                                                    <p
                                                        class="text-xs leading-relaxed"
                                                    >
                                                        Showcasing before and
                                                        after photos and videos
                                                        taken during your visits
                                                        helps to educate our
                                                        online followers and
                                                        those who want to see
                                                        the quality and results
                                                        of our treatment. As
                                                        such, it would mean the
                                                        world to us if you would
                                                        let us use such records
                                                        for this purpose.
                                                    </p>
                                                    <p
                                                        class="text-xs leading-relaxed"
                                                    >
                                                        I hereby give my
                                                        permission for the use
                                                        of orthodontic records,
                                                        including photographs or
                                                        videos made at my
                                                        appointments to be used
                                                        by the clinic and
                                                        doctor/s for purpose
                                                        above and in
                                                        professional
                                                        consultations, research,
                                                        education, or
                                                        publication in
                                                        professional journals.
                                                    </p>

                                                    <h5
                                                        class="font-bold text-slate-800"
                                                    >
                                                        KEEPING YOUR INFORMATION
                                                        UP-TO-DATE
                                                    </h5>
                                                    <p
                                                        class="text-xs italic leading-relaxed"
                                                    >
                                                        *Please note that it is
                                                        your responsibility to
                                                        update our practice
                                                        whenever the information
                                                        you have provided to us
                                                        changes. This is not
                                                        limited to, although
                                                        especially relates to
                                                        your healthcare
                                                        providers and
                                                        financial/billing
                                                        details.*
                                                    </p>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Patient Signature for Consent Form -->
                                        <div
                                            v-if="
                                                sidebar.data
                                                    .consent_signatures?.[
                                                    consent.key
                                                ]
                                            "
                                            class="mt-4 border-t border-slate-200 pt-4"
                                        >
                                            <label
                                                class="mb-2 block text-xs font-semibold text-slate-700"
                                                >Patient / Guardian
                                                Signature</label
                                            >
                                            <div
                                                class="inline-block rounded-lg border border-slate-200 bg-slate-50 p-2"
                                            >
                                                <img
                                                    :src="
                                                        sidebar.data
                                                            .consent_signatures[
                                                            consent.key
                                                        ]
                                                    "
                                                    alt="Consent Signature"
                                                    class="h-36 cursor-pointer object-contain hover:opacity-95"
                                                    @click="
                                                        openImageModal(
                                                            sidebar.data
                                                                .consent_signatures[
                                                                consent.key
                                                            ],
                                                        )
                                                    "
                                                />
                                            </div>
                                        </div>
                                        <div
                                            v-else
                                            class="mt-4 border-t border-slate-200 pt-4 text-xs italic text-gray-400"
                                        >
                                            No signature recorded for this
                                            consent form.
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Notes -->
                            <div
                                class="space-y-2 rounded-lg border border-gray-200 bg-white p-5 shadow-sm print:border-none print:shadow-none"
                            >
                                <h4 class="text-sm font-semibold text-gray-900">
                                    Additional Notes
                                </h4>
                                <textarea
                                    v-model="sidebar.data.additional_notes"
                                    rows="3"
                                    class="w-full rounded-md border border-gray-300 p-2 text-sm"
                                ></textarea>
                            </div>

                            <!-- Submit Buttons -->
                            <div
                                class="flex justify-end gap-3 border-t border-gray-200 pt-4 print:hidden"
                            >
                                <button
                                    type="button"
                                    @click="closeSidebar"
                                    class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100"
                                >
                                    Cancel
                                </button>
                                <button
                                    type="submit"
                                    class="rounded-lg bg-[#0E84D8] px-4 py-2 text-sm font-semibold text-white hover:bg-[#0b6cb8]"
                                >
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
.fade-leave-active {
    transition: opacity 0.2s ease;
}
.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}
.slide-enter-active,
.slide-leave-active {
    transition: transform 0.3s ease;
}
.slide-enter-from,
.slide-leave-to {
    transform: translateX(100%);
}
</style>