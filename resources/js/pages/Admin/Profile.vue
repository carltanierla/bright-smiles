<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import AdminLayout from '@/Components/AdminLayout.vue';

interface AdminProfile {
    id: number;
    account_id: string | null;
    name: string;
    email: string;
    role: string;
    status: 'active' | 'inactive';
    avatar_url: string | null;
    phone: string | null;
    emergency_contact_number: string | null;
    address: string | null;
    birthday: string | null;
    hourly_rate: string | number | null;
    job_title: string | null;
    bio: string | null;
    contract_url: string | null;
    contract_name: string | null;
    id_document_url: string | null;
    id_document_name: string | null;
    created_at: string | null;
}

const props = defineProps<{
    admin: AdminProfile;
}>();

// --- Toast Notification State ---
const toastMessage = ref<string | null>(null);
const showToast = (msg: string) => {
    toastMessage.value = msg;
    setTimeout(() => {
        toastMessage.value = null;
    }, 3500);
};

// --- Avatar Preview & File Input ---
const fileInputRef = ref<HTMLInputElement | null>(null);
const avatarPreview = ref<string | null>(props.admin.avatar_url);

// --- Document File Inputs ---
const contractInputRef = ref<HTMLInputElement | null>(null);
const idDocInputRef = ref<HTMLInputElement | null>(null);

const initials = computed(() => {
    return (props.admin.name || 'A').trim().charAt(0).toUpperCase();
});

const roleBadge = computed(() => {
    const r = (props.admin.role || 'user').toLowerCase();
    if (r === 'superadmin') return { label: 'Super Admin', classes: 'bg-purple-100 text-purple-700 border-purple-200' };
    if (r === 'admin') return { label: 'Administrator', classes: 'bg-[#0E84D8]/15 text-[#0E84D8] border-[#0E84D8]/30' };
    return { label: 'Clinic Staff', classes: 'bg-emerald-100 text-emerald-700 border-emerald-200' };
});

// --- Profile Details Form ---
const profileForm = useForm({
    account_id: props.admin.account_id || `#ADM-${String(props.admin.id).padStart(4, '0')}`,
    name: props.admin.name || '',
    email: props.admin.email || '',
    status: props.admin.status || 'active',
    phone: props.admin.phone || '',
    emergency_contact_number: props.admin.emergency_contact_number || '',
    address: props.admin.address || '',
    birthday: props.admin.birthday || '',
    hourly_rate: props.admin.hourly_rate ?? '',
    job_title: props.admin.job_title || '',
    bio: props.admin.bio || '',
    avatar: null as File | null,
    contract: null as File | null,
    id_document: null as File | null,
});

const triggerAvatarPicker = () => {
    fileInputRef.value?.click();
};

const handleAvatarChange = (e: Event) => {
    const target = e.target as HTMLInputElement;
    const file = target.files?.[0];
    if (!file) return;

    profileForm.avatar = file;
    avatarPreview.value = URL.createObjectURL(file);
};

const removeAvatar = () => {
    if (profileForm.avatar && !props.admin.avatar_url) {
        profileForm.avatar = null;
        avatarPreview.value = null;
        if (fileInputRef.value) fileInputRef.value.value = '';
        return;
    }

    router.delete('/admin/profile/avatar', {
        preserveScroll: true,
        onSuccess: () => {
            profileForm.avatar = null;
            avatarPreview.value = null;
            if (fileInputRef.value) fileInputRef.value.value = '';
            showToast('Profile picture removed.');
        },
    });
};

const handleDocumentChange = (e: Event, field: 'contract' | 'id_document') => {
    const target = e.target as HTMLInputElement;
    const file = target.files?.[0];
    if (!file) return;
    profileForm[field] = file;
};

const removeDocument = (field: 'contract' | 'id_document') => {
    // If only selected locally and not uploaded yet
    if (profileForm[field]) {
        profileForm[field] = null;
        if (field === 'contract' && contractInputRef.value) contractInputRef.value.value = '';
        if (field === 'id_document' && idDocInputRef.value) idDocInputRef.value.value = '';
        return;
    }

    // Delete already saved document on server
    router.delete(`/admin/profile/document/${field}`, {
        preserveScroll: true,
        onSuccess: () => {
            showToast(field === 'contract' ? 'Contract removed.' : 'ID document removed.');
        },
    });
};

const submitProfile = () => {
    profileForm.post('/admin/profile', {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            profileForm.avatar = null;
            profileForm.contract = null;
            profileForm.id_document = null;
            if (contractInputRef.value) contractInputRef.value.value = '';
            if (idDocInputRef.value) idDocInputRef.value.value = '';
            showToast('Profile information saved successfully!');
        },
    });
};

// --- Password Update Form ---
const showCurrentPw = ref(false);
const showNewPw = ref(false);
const showConfirmPw = ref(false);

const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const submitPassword = () => {
    passwordForm.put('/admin/profile/password', {
        preserveScroll: true,
        onSuccess: () => {
            passwordForm.reset();
            showToast('Password updated successfully!');
        },
    });
};
</script>

<template>
    <Head title="My Profile | Bright Smiles Orthodontics" />

    <AdminLayout>
        <div class="mx-auto max-w-5xl space-y-6 pb-10">
            <!-- Success Toast -->
            <transition name="fade">
                <div
                    v-if="toastMessage"
                    class="fixed bottom-6 right-6 z-50 flex items-center gap-2.5 rounded-xl border border-emerald-200 bg-emerald-600 px-4 py-3 text-xs font-semibold text-white shadow-xl"
                >
                    <i class="fa-solid fa-circle-check text-sm"></i>
                    <span>{{ toastMessage }}</span>
                </div>
            </transition>

            <!-- Top Profile Header Banner -->
            <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-xs">
                <div class="h-28 bg-gradient-to-r from-[#0E84D8] via-[#1FA8F0] to-[#58C8F4]"></div>
                <div class="px-6 pb-6">
                    <div class="relative -mt-12 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                        <div class="flex flex-col items-start gap-4 sm:flex-row sm:items-end">
                            <!-- Avatar Preview with Quick Camera Button -->
                            <div class="relative group">
                                <div class="flex h-24 w-24 items-center justify-center overflow-hidden rounded-2xl border-4 border-white bg-[#F05A28] shadow-md">
                                    <img
                                        v-if="avatarPreview"
                                        :src="avatarPreview"
                                        :alt="admin.name"
                                        class="h-full w-full object-cover"
                                    />
                                    <span v-else class="text-3xl font-extrabold text-white">
                                        {{ initials }}
                                    </span>
                                </div>
                                <button
                                    type="button"
                                    @click="triggerAvatarPicker"
                                    title="Change profile photo"
                                    class="absolute -bottom-1.5 -right-1.5 flex h-8 w-8 items-center justify-center rounded-full border-2 border-white bg-[#0E84D8] text-white shadow-sm transition hover:bg-[#1FA8F0]"
                                >
                                    <i class="fa-solid fa-camera text-xs"></i>
                                </button>
                            </div>

                            <div class="pb-1">
                                <div class="flex flex-wrap items-center gap-2.5">
                                    <h1 class="text-xl font-extrabold text-slate-900">{{ admin.name }}</h1>
                                    <span :class="['rounded-full border px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wide', roleBadge.classes]">
                                        {{ roleBadge.label }}
                                    </span>
                                    <span
                                        :class="[
                                            'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-bold',
                                            profileForm.status === 'active'
                                                ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                                                : 'border-rose-200 bg-rose-50 text-rose-700'
                                        ]"
                                    >
                                        <span :class="['h-1.5 w-1.5 rounded-full', profileForm.status === 'active' ? 'bg-emerald-500' : 'bg-rose-500']"></span>
                                        {{ profileForm.status === 'active' ? 'Active (Hired)' : 'Inactive (Not Hired Anymore)' }}
                                    </span>
                                </div>
                                <p class="mt-0.5 text-xs font-medium text-slate-500">
                                    {{ admin.job_title || 'Bright Smiles Orthodontics Team' }} &bull; {{ admin.email }}
                                </p>
                            </div>
                        </div>

                        <div v-if="admin.created_at" class="text-xs text-slate-400">
                            Member since <span class="font-semibold text-slate-600">{{ admin.created_at }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Content Grid -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <!-- Left Column: Profile Picture & Account Summary -->
                <div class="space-y-6">
                    <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                        <h2 class="text-sm font-bold text-slate-900">Profile Picture</h2>
                        <p class="mt-1 text-xs text-slate-500">
                            Upload a clear headshot so clinic staff can recognize your account across tasks and schedules.
                        </p>

                        <div class="mt-5 flex flex-col items-center rounded-xl border border-dashed border-slate-300 bg-[#F3F5F7]/60 p-5 text-center">
                            <div class="mb-3 flex h-20 w-20 items-center justify-center overflow-hidden rounded-full border-2 border-white bg-[#F05A28] shadow-sm">
                                <img
                                    v-if="avatarPreview"
                                    :src="avatarPreview"
                                    :alt="admin.name"
                                    class="h-full w-full object-cover"
                                />
                                <span v-else class="text-2xl font-bold text-white">{{ initials }}</span>
                            </div>

                            <input
                                ref="fileInputRef"
                                type="file"
                                accept="image/png,image/jpeg,image/webp"
                                class="hidden"
                                @change="handleAvatarChange"
                            />

                            <div class="flex flex-wrap items-center justify-center gap-2">
                                <button
                                    type="button"
                                    @click="triggerAvatarPicker"
                                    class="rounded-lg bg-[#0E84D8] px-3.5 py-1.5 text-xs font-semibold text-white shadow-2xs transition hover:bg-[#1FA8F0]"
                                >
                                    Choose Photo
                                </button>
                                <button
                                    v-if="avatarPreview"
                                    type="button"
                                    @click="removeAvatar"
                                    class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-600 transition hover:bg-rose-100"
                                >
                                    Remove
                                </button>
                            </div>
                            <p class="mt-2.5 text-[11px] text-slate-400">JPG, PNG, or WEBP up to 2MB</p>
                            <p v-if="profileForm.errors.avatar" class="mt-1.5 text-xs font-medium text-rose-600">
                                {{ profileForm.errors.avatar }}
                            </p>
                        </div>
                    </div>

                    <!-- Account Status Card (Editable Account ID & Status) -->
                    <div class="space-y-4 rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                        <div>
                            <h2 class="text-sm font-bold text-slate-900">Account Overview</h2>
                            <p class="mt-0.5 text-[11px] text-slate-500">Manage staff ID and employment status.</p>
                        </div>

                        <div class="flex items-center justify-between border-b border-slate-100 pb-2.5 text-xs">
                            <span class="text-slate-500">Access Role</span>
                            <span class="font-bold uppercase text-slate-800">{{ admin.role }}</span>
                        </div>

                        <!-- Editable Account ID -->
                        <div class="border-b border-slate-100 pb-3">
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">Account ID</label>
                            <input
                                v-model="profileForm.account_id"
                                type="text"
                                placeholder="#ADM-0001"
                                class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono text-xs font-semibold text-slate-800 transition focus:border-[#0E84D8] focus:outline-none focus:ring-2 focus:ring-[#0E84D8]/20"
                            />
                            <p v-if="profileForm.errors.account_id" class="mt-1 text-[11px] text-rose-600">
                                {{ profileForm.errors.account_id }}
                            </p>
                        </div>

                        <!-- Editable Employment Status -->
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">Employment Status</label>
                            <select
                                v-model="profileForm.status"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-800 transition focus:border-[#0E84D8] focus:outline-none focus:ring-2 focus:ring-[#0E84D8]/20"
                            >
                                <option value="active">Active (Hired)</option>
                                <option value="inactive">Inactive (Not Hired Anymore)</option>
                            </select>
                            <p v-if="profileForm.errors.status" class="mt-1 text-[11px] text-rose-600">
                                {{ profileForm.errors.status }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Edit Details, Documents & Security -->
                <div class="space-y-6 lg:col-span-2">
                    <!-- Personal & Clinic Details Form -->
                    <form @submit.prevent="submitProfile" class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                        <div class="border-b border-slate-100 pb-4">
                            <h2 class="text-base font-bold text-slate-900">Personal & Clinic Information</h2>
                            <p class="mt-0.5 text-xs text-slate-500">
                                Update your personal details, compensation rate, clinic position, and HR documents.
                            </p>
                        </div>

                        <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <!-- Full Name -->
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-slate-700">Full Name *</label>
                                <input
                                    v-model="profileForm.name"
                                    type="text"
                                    required
                                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-xs font-medium text-slate-800 transition focus:border-[#0E84D8] focus:outline-none focus:ring-2 focus:ring-[#0E84D8]/20"
                                />
                                <p v-if="profileForm.errors.name" class="mt-1 text-[11px] text-rose-600">{{ profileForm.errors.name }}</p>
                            </div>

                            <!-- Email Address -->
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-slate-700">Email Address *</label>
                                <input
                                    v-model="profileForm.email"
                                    type="email"
                                    required
                                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-xs font-medium text-slate-800 transition focus:border-[#0E84D8] focus:outline-none focus:ring-2 focus:ring-[#0E84D8]/20"
                                />
                                <p v-if="profileForm.errors.email" class="mt-1 text-[11px] text-rose-600">{{ profileForm.errors.email }}</p>
                            </div>

                            <!-- Phone Number -->
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-slate-700">Phone Number</label>
                                <input
                                    v-model="profileForm.phone"
                                    type="text"
                                    placeholder="+61 400 000 000"
                                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-xs font-medium text-slate-800 transition focus:border-[#0E84D8] focus:outline-none focus:ring-2 focus:ring-[#0E84D8]/20"
                                />
                                <p v-if="profileForm.errors.phone" class="mt-1 text-[11px] text-rose-600">{{ profileForm.errors.phone }}</p>
                            </div>

                            <!-- Emergency Contact Number -->
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-slate-700">Emergency Contact Number</label>
                                <input
                                    v-model="profileForm.emergency_contact_number"
                                    type="text"
                                    placeholder="+61 400 111 222"
                                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-xs font-medium text-slate-800 transition focus:border-[#0E84D8] focus:outline-none focus:ring-2 focus:ring-[#0E84D8]/20"
                                />
                                <p v-if="profileForm.errors.emergency_contact_number" class="mt-1 text-[11px] text-rose-600">
                                    {{ profileForm.errors.emergency_contact_number }}
                                </p>
                            </div>

                            <!-- Birthday -->
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-slate-700">Birthday</label>
                                <input
                                    v-model="profileForm.birthday"
                                    type="date"
                                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-xs font-medium text-slate-800 transition focus:border-[#0E84D8] focus:outline-none focus:ring-2 focus:ring-[#0E84D8]/20"
                                />
                                <p v-if="profileForm.errors.birthday" class="mt-1 text-[11px] text-rose-600">{{ profileForm.errors.birthday }}</p>
                            </div>

                            <!-- Hourly Rate -->
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-slate-700">Hourly Rate ($)</label>
                                <div class="relative">
                                    <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-xs font-semibold text-slate-400">$</span>
                                    <input
                                        v-model="profileForm.hourly_rate"
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        placeholder="0.00"
                                        class="w-full rounded-xl border border-slate-300 py-2 pl-7 pr-3.5 text-xs font-medium text-slate-800 transition focus:border-[#0E84D8] focus:outline-none focus:ring-2 focus:ring-[#0E84D8]/20"
                                    />
                                </div>
                                <p v-if="profileForm.errors.hourly_rate" class="mt-1 text-[11px] text-rose-600">{{ profileForm.errors.hourly_rate }}</p>
                            </div>

                            <!-- Job Title / Position -->
                            <div class="sm:col-span-2">
                                <label class="mb-1.5 block text-xs font-semibold text-slate-700">Clinic Role / Job Title</label>
                                <input
                                    v-model="profileForm.job_title"
                                    type="text"
                                    placeholder="e.g. Clinic Coordinator, Treatment Coordinator"
                                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-xs font-medium text-slate-800 transition focus:border-[#0E84D8] focus:outline-none focus:ring-2 focus:ring-[#0E84D8]/20"
                                />
                                <p v-if="profileForm.errors.job_title" class="mt-1 text-[11px] text-rose-600">{{ profileForm.errors.job_title }}</p>
                            </div>

                            <!-- Address -->
                            <div class="sm:col-span-2">
                                <label class="mb-1.5 block text-xs font-semibold text-slate-700">Address</label>
                                <input
                                    v-model="profileForm.address"
                                    type="text"
                                    placeholder="Street address, suburb, state, postcode"
                                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-xs font-medium text-slate-800 transition focus:border-[#0E84D8] focus:outline-none focus:ring-2 focus:ring-[#0E84D8]/20"
                                />
                                <p v-if="profileForm.errors.address" class="mt-1 text-[11px] text-rose-600">{{ profileForm.errors.address }}</p>
                            </div>

                            <!-- Bio / Notes -->
                            <div class="sm:col-span-2">
                                <label class="mb-1.5 block text-xs font-semibold text-slate-700">Bio / Staff Notes</label>
                                <textarea
                                    v-model="profileForm.bio"
                                    rows="3"
                                    placeholder="Short introduction, shift availability, or responsibilities..."
                                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-xs font-medium text-slate-800 transition focus:border-[#0E84D8] focus:outline-none focus:ring-2 focus:ring-[#0E84D8]/20"
                                ></textarea>
                                <p v-if="profileForm.errors.bio" class="mt-1 text-[11px] text-rose-600">{{ profileForm.errors.bio }}</p>
                            </div>
                        </div>

                        <!-- Employment Documents Section (Contract & ID Upload) -->
                        <div class="mt-6 border-t border-slate-100 pt-5">
                            <h3 class="text-sm font-bold text-slate-900">Employment Documents (Contract & IDs)</h3>
                            <p class="mt-0.5 text-xs text-slate-500">
                                Upload signed employment contracts and valid government-issued IDs (PDF, JPG, PNG, or WEBP up to 5MB).
                            </p>

                            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <!-- Contract Upload Card -->
                                <div class="rounded-xl border border-dashed border-slate-300 bg-[#F3F5F7]/60 p-4">
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs font-bold text-slate-800">Employment Contract</span>
                                        <span class="rounded bg-slate-200/80 px-1.5 py-0.5 text-[10px] font-semibold text-slate-600">PDF / Image</span>
                                    </div>

                                    <!-- Current or Pending File Info -->
                                    <div v-if="profileForm.contract" class="mt-2.5 flex items-center justify-between rounded-lg border border-[#0E84D8]/30 bg-[#0E84D8]/10 px-2.5 py-1.5 text-[11px] text-[#0E84D8]">
                                        <span class="truncate font-semibold">{{ profileForm.contract.name }}</span>
                                        <button type="button" @click="removeDocument('contract')" class="ml-2 font-bold text-rose-600 hover:underline">
                                            Clear
                                        </button>
                                    </div>
                                    <div v-else-if="admin.contract_url" class="mt-2.5 flex items-center justify-between rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-[11px] text-emerald-700">
                                        <a :href="admin.contract_url" target="_blank" class="truncate font-semibold underline hover:text-emerald-900">
                                            View Uploaded Contract
                                        </a>
                                        <button type="button" @click="removeDocument('contract')" class="ml-2 font-bold text-rose-600 hover:underline">
                                            Remove
                                        </button>
                                    </div>
                                    <p v-else class="mt-2 text-[11px] text-slate-400">No contract uploaded yet.</p>

                                    <input
                                        ref="contractInputRef"
                                        type="file"
                                        accept=".pdf,image/png,image/jpeg,image/webp"
                                        class="hidden"
                                        @change="(e) => handleDocumentChange(e, 'contract')"
                                    />

                                    <button
                                        type="button"
                                        @click="contractInputRef?.click()"
                                        class="mt-3 w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-2xs transition hover:bg-slate-50"
                                    >
                                        <i class="fa-solid fa-file-arrow-up mr-1.5 text-[#0E84D8]"></i>
                                        {{ admin.contract_url || profileForm.contract ? 'Replace Contract' : 'Upload Contract' }}
                                    </button>
                                    <p v-if="profileForm.errors.contract" class="mt-1 text-[11px] text-rose-600">{{ profileForm.errors.contract }}</p>
                                </div>

                                <!-- Government ID Upload Card -->
                                <div class="rounded-xl border border-dashed border-slate-300 bg-[#F3F5F7]/60 p-4">
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs font-bold text-slate-800">Identification (ID)</span>
                                        <span class="rounded bg-slate-200/80 px-1.5 py-0.5 text-[10px] font-semibold text-slate-600">PDF / Image</span>
                                    </div>

                                    <!-- Current or Pending File Info -->
                                    <div v-if="profileForm.id_document" class="mt-2.5 flex items-center justify-between rounded-lg border border-[#0E84D8]/30 bg-[#0E84D8]/10 px-2.5 py-1.5 text-[11px] text-[#0E84D8]">
                                        <span class="truncate font-semibold">{{ profileForm.id_document.name }}</span>
                                        <button type="button" @click="removeDocument('id_document')" class="ml-2 font-bold text-rose-600 hover:underline">
                                            Clear
                                        </button>
                                    </div>
                                    <div v-else-if="admin.id_document_url" class="mt-2.5 flex items-center justify-between rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-[11px] text-emerald-700">
                                        <a :href="admin.id_document_url" target="_blank" class="truncate font-semibold underline hover:text-emerald-900">
                                            View Uploaded ID
                                        </a>
                                        <button type="button" @click="removeDocument('id_document')" class="ml-2 font-bold text-rose-600 hover:underline">
                                            Remove
                                        </button>
                                    </div>
                                    <p v-else class="mt-2 text-[11px] text-slate-400">No ID document uploaded yet.</p>

                                    <input
                                        ref="idDocInputRef"
                                        type="file"
                                        accept=".pdf,image/png,image/jpeg,image/webp"
                                        class="hidden"
                                        @change="(e) => handleDocumentChange(e, 'id_document')"
                                    />

                                    <button
                                        type="button"
                                        @click="idDocInputRef?.click()"
                                        class="mt-3 w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-2xs transition hover:bg-slate-50"
                                    >
                                        <i class="fa-solid fa-id-card mr-1.5 text-[#0E84D8]"></i>
                                        {{ admin.id_document_url || profileForm.id_document ? 'Replace ID' : 'Upload ID' }}
                                    </button>
                                    <p v-if="profileForm.errors.id_document" class="mt-1 text-[11px] text-rose-600">{{ profileForm.errors.id_document }}</p>
                                </div>
                            </div>
                        </div>

                        <div class="mt-5 flex items-center justify-end gap-3 border-t border-slate-100 pt-4">
                            <button
                                type="submit"
                                :disabled="profileForm.processing"
                                class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-[#0E84D8] to-[#1FA8F0] px-5 py-2.5 text-xs font-bold text-white shadow-md shadow-[#0E84D8]/20 transition hover:opacity-95 disabled:opacity-50"
                            >
                                <i v-if="profileForm.processing" class="fa-solid fa-spinner fa-spin"></i>
                                <span>{{ profileForm.processing ? 'Saving...' : 'Save Profile Changes' }}</span>
                            </button>
                        </div>
                    </form>

                    <!-- Change Password Form -->
                    <form @submit.prevent="submitPassword" class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                        <div class="border-b border-slate-100 pb-4">
                            <h2 class="text-base font-bold text-slate-900">Change Password</h2>
                            <p class="mt-0.5 text-xs text-slate-500">
                                Use a strong, unique password to protect clinic administrative access.
                            </p>
                        </div>

                        <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <!-- Current Password -->
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-slate-700">Current Password</label>
                                <div class="relative">
                                    <input
                                        v-model="passwordForm.current_password"
                                        :type="showCurrentPw ? 'text' : 'password'"
                                        required
                                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2 pr-9 text-xs font-medium text-slate-800 transition focus:border-[#0E84D8] focus:outline-none focus:ring-2 focus:ring-[#0E84D8]/20"
                                    />
                                    <button
                                        type="button"
                                        @click="showCurrentPw = !showCurrentPw"
                                        class="absolute inset-y-0 right-2.5 flex items-center text-slate-400 hover:text-slate-600"
                                    >
                                        <i :class="['fa-solid text-xs', showCurrentPw ? 'fa-eye-slash' : 'fa-eye']"></i>
                                    </button>
                                </div>
                                <p v-if="passwordForm.errors.current_password" class="mt-1 text-[11px] text-rose-600">
                                    {{ passwordForm.errors.current_password }}
                                </p>
                            </div>

                            <!-- New Password -->
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-slate-700">New Password</label>
                                <div class="relative">
                                    <input
                                        v-model="passwordForm.password"
                                        :type="showNewPw ? 'text' : 'password'"
                                        required
                                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2 pr-9 text-xs font-medium text-slate-800 transition focus:border-[#0E84D8] focus:outline-none focus:ring-2 focus:ring-[#0E84D8]/20"
                                    />
                                    <button
                                        type="button"
                                        @click="showNewPw = !showNewPw"
                                        class="absolute inset-y-0 right-2.5 flex items-center text-slate-400 hover:text-slate-600"
                                    >
                                        <i :class="['fa-solid text-xs', showNewPw ? 'fa-eye-slash' : 'fa-eye']"></i>
                                    </button>
                                </div>
                                <p v-if="passwordForm.errors.password" class="mt-1 text-[11px] text-rose-600">
                                    {{ passwordForm.errors.password }}
                                </p>
                            </div>

                            <!-- Confirm Password -->
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-slate-700">Confirm Password</label>
                                <div class="relative">
                                    <input
                                        v-model="passwordForm.password_confirmation"
                                        :type="showConfirmPw ? 'text' : 'password'"
                                        required
                                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2 pr-9 text-xs font-medium text-slate-800 transition focus:border-[#0E84D8] focus:outline-none focus:ring-2 focus:ring-[#0E84D8]/20"
                                    />
                                    <button
                                        type="button"
                                        @click="showConfirmPw = !showConfirmPw"
                                        class="absolute inset-y-0 right-2.5 flex items-center text-slate-400 hover:text-slate-600"
                                    >
                                        <i :class="['fa-solid text-xs', showConfirmPw ? 'fa-eye-slash' : 'fa-eye']"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="mt-5 flex items-center justify-end border-t border-slate-100 pt-4">
                            <button
                                type="submit"
                                :disabled="passwordForm.processing"
                                class="inline-flex items-center gap-2 rounded-xl bg-slate-800 px-5 py-2.5 text-xs font-bold text-white transition hover:bg-slate-700 disabled:opacity-50"
                            >
                                <i v-if="passwordForm.processing" class="fa-solid fa-spinner fa-spin"></i>
                                <span>{{ passwordForm.processing ? 'Updating...' : 'Update Password' }}</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>

<style scoped>
.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.25s ease;
}
.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}
</style>