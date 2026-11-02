<script setup lang="ts">
import { ref, computed } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import AdminLayout from '@/Components/AdminLayout.vue';

interface Task {
    id: number;
    title: string;
    description: string;
    status: 'todo' | 'in_progress' | 'review' | 'for_follow_up' | 'completed';
    priority: 'low' | 'medium' | 'high';
    privacy: 'public' | 'private' | 'team';
    task_type: 'daily' | 'weekly' | 'monthly';
    assigned_to: string;
    due_date: string;
}

const props = defineProps<{
    tasks: Task[];
}>();

const searchFilter = ref('');
const privacyFilter = ref('all');
const taskTypeFilter = ref('all');
const showProductivityModal = ref(false);

const columns = [
    { key: 'todo', label: 'To Do', color: 'border-gray-300 bg-gray-100 text-gray-700' },
    { key: 'in_progress', label: 'In Progress', color: 'border-blue-300 bg-blue-50 text-blue-700' },
    { key: 'review', label: 'Review', color: 'border-amber-300 bg-amber-50 text-amber-700' },
    { key: 'for_follow_up', label: 'For Follow Up', color: 'border-purple-300 bg-purple-50 text-purple-700' },
    { key: 'completed', label: 'Completed', color: 'border-emerald-300 bg-emerald-50 text-emerald-700' },
];

const showModal = ref(false);
const isEditing = ref(false);
const activeTaskId = ref<number | null>(null);

const form = useForm({
    title: '',
    description: '',
    status: 'todo' as Task['status'],
    priority: 'medium' as Task['priority'],
    privacy: 'team' as Task['privacy'],
    task_type: 'daily' as Task['task_type'],
    assigned_to: '',
    due_date: '',
});

const openCreateModal = (defaultStatus = 'todo') => {
    isEditing.value = false;
    activeTaskId.value = null;
    form.reset();
    form.status = defaultStatus as Task['status'];
    showModal.value = true;
};

const openEditModal = (task: Task) => {
    isEditing.value = true;
    activeTaskId.value = task.id;
    form.title = task.title;
    form.description = task.description || '';
    form.status = task.status;
    form.priority = task.priority;
    form.privacy = task.privacy;
    form.task_type = task.task_type || 'daily';
    form.assigned_to = task.assigned_to || '';
    form.due_date = task.due_date || '';
    showModal.value = true;
};

const submitTask = () => {
    if (isEditing.value && activeTaskId.value) {
        form.put(`/admin/tasks/${activeTaskId.value}`, {
            onSuccess: () => {
                showModal.value = false;
                form.reset();
            },
        });
    } else {
        form.post('/admin/tasks', {
            onSuccess: () => {
                showModal.value = false;
                form.reset();
            },
        });
    }
};

const deleteTask = (id: number) => {
    if (confirm('Are you sure you want to delete this task?')) {
        router.delete(`/admin/tasks/${id}`);
    }
};

const updateTaskStatus = (task: Task, newStatus: Task['status']) => {
    router.put(`/admin/tasks/${task.id}`, {
        ...task,
        status: newStatus,
    }, {
        preserveScroll: true,
    });
};

const filteredTasks = computed(() => {
    return props.tasks.filter(task => {
        const matchesSearch = task.title.toLowerCase().includes(searchFilter.value.toLowerCase()) ||
            (task.assigned_to && task.assigned_to.toLowerCase().includes(searchFilter.value.toLowerCase()));
        
        const matchesPrivacy = privacyFilter.value === 'all' || task.privacy === privacyFilter.value;
        const matchesTaskType = taskTypeFilter.value === 'all' || (task.task_type || 'daily') === taskTypeFilter.value;
        return matchesSearch && matchesPrivacy && matchesTaskType;
    });
});

// --- Productivity Tracker Computed Metrics ---
const dailyTasks = computed(() => props.tasks.filter(t => (t.task_type || 'daily') === 'daily'));
const dailyCompleted = computed(() => dailyTasks.value.filter(t => t.status === 'completed').length);
const dailyPercentage = computed(() => dailyTasks.value.length ? Math.round((dailyCompleted.value / dailyTasks.value.length) * 100) : 0);

const weeklyTasks = computed(() => props.tasks.filter(t => t.task_type === 'weekly'));
const weeklyCompleted = computed(() => weeklyTasks.value.filter(t => t.status === 'completed').length);
const weeklyPercentage = computed(() => weeklyTasks.value.length ? Math.round((weeklyCompleted.value / weeklyTasks.value.length) * 100) : 0);

const monthlyTasks = computed(() => props.tasks.filter(t => t.task_type === 'monthly'));
const monthlyCompleted = computed(() => monthlyTasks.value.filter(t => t.status === 'completed').length);
const monthlyPercentage = computed(() => monthlyTasks.value.length ? Math.round((monthlyCompleted.value / monthlyTasks.value.length) * 100) : 0);

const employeeProductivity = computed(() => {
    const map: Record<string, { 
        name: string; 
        total: number; 
        completed: number; 
        dailyTotal: number; 
        dailyCompleted: number; 
        weeklyTotal: number; 
        weeklyCompleted: number; 
        monthlyTotal: number; 
        monthlyCompleted: number 
    }> = {};
    
    props.tasks.forEach(task => {
        const assignee = task.assigned_to && task.assigned_to.trim() !== '' ? task.assigned_to : 'Unassigned';
        if (!map[assignee]) {
            map[assignee] = {
                name: assignee,
                total: 0,
                completed: 0,
                dailyTotal: 0,
                dailyCompleted: 0,
                weeklyTotal: 0,
                weeklyCompleted: 0,
                monthlyTotal: 0,
                monthlyCompleted: 0,
            };
        }
        
        map[assignee].total++;
        if (task.status === 'completed') map[assignee].completed++;

        const type = task.task_type || 'daily';
        if (type === 'daily') {
            map[assignee].dailyTotal++;
            if (task.status === 'completed') map[assignee].dailyCompleted++;
        } else if (type === 'weekly') {
            map[assignee].weeklyTotal++;
            if (task.status === 'completed') map[assignee].weeklyCompleted++;
        } else if (type === 'monthly') {
            map[assignee].monthlyTotal++;
            if (task.status === 'completed') map[assignee].monthlyCompleted++;
        }
    });

    return Object.values(map).map(emp => ({
        ...emp,
        overallPercentage: emp.total ? Math.round((emp.completed / emp.total) * 100) : 0,
        dailyPercentage: emp.dailyTotal ? Math.round((emp.dailyCompleted / emp.dailyTotal) * 100) : 0,
        weeklyPercentage: emp.weeklyTotal ? Math.round((emp.weeklyCompleted / emp.weeklyTotal) * 100) : 0,
        monthlyPercentage: emp.monthlyTotal ? Math.round((emp.monthlyCompleted / emp.monthlyTotal) * 100) : 0,
    }));
});
// ---------------------------------------------

const getPriorityBadge = (priority: string) => {
    switch (priority) {
        case 'high': return 'bg-red-100 text-red-700 border-red-200';
        case 'medium': return 'bg-yellow-100 text-yellow-700 border-yellow-200';
        default: return 'bg-gray-100 text-gray-600 border-gray-200';
    }
};

const getPrivacyBadge = (privacy: string) => {
    switch (privacy) {
        case 'private': return 'bg-purple-100 text-purple-700 border-purple-200';
        case 'public': return 'bg-blue-100 text-blue-700 border-blue-200';
        default: return 'bg-emerald-100 text-emerald-700 border-emerald-200';
    }
};

const getTaskTypeBadge = (type: string) => {
    switch (type) {
        case 'daily': return 'bg-sky-100 text-sky-700 border-sky-200';
        case 'weekly': return 'bg-violet-100 text-violet-700 border-violet-200';
        case 'monthly': return 'bg-pink-100 text-pink-700 border-pink-200';
        default: return 'bg-sky-100 text-sky-700 border-sky-200';
    }
};
</script>

<template>
    <AdminLayout>
        <div class="flex h-full flex-col">
            <!-- Header Section -->
            <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">Team Task Management</h1>
                    <p class="text-sm text-gray-500">Organize, assign, and track team workflows efficiently.</p>
                </div>
                <div class="flex items-center gap-3">
                    <button
                        @click="showProductivityModal = true"
                        class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-xs transition hover:bg-gray-50"
                    >
                        <svg class="h-4 w-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                        </svg>
                        Productivity Report
                    </button>
                    <button
                        @click="openCreateModal('todo')"
                        class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-xs transition hover:bg-indigo-700"
                    >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        New Task
                    </button>
                </div>
            </div>

            <!-- Productivity Tracker Overview Cards -->
            <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
                <!-- Daily Tasks Card -->
                <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase text-sky-600">Daily Tasks</span>
                        <span class="rounded-md bg-sky-50 px-2 py-0.5 text-xs font-bold text-sky-700">{{ dailyPercentage }}%</span>
                    </div>
                    <div class="mt-2 flex items-baseline justify-between">
                        <span class="text-2xl font-extrabold text-gray-900">{{ dailyCompleted }} / {{ dailyTasks.length }}</span>
                        <span class="text-xs text-gray-500">Completed</span>
                    </div>
                    <div class="mt-3 h-2 w-full overflow-hidden rounded-full bg-gray-100">
                        <div class="h-full bg-sky-500 transition-all duration-500" :style="{ width: `${dailyPercentage}%` }"></div>
                    </div>
                </div>

                <!-- Weekly Tasks Card -->
                <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase text-violet-600">Weekly Tasks</span>
                        <span class="rounded-md bg-violet-50 px-2 py-0.5 text-xs font-bold text-violet-700">{{ weeklyPercentage }}%</span>
                    </div>
                    <div class="mt-2 flex items-baseline justify-between">
                        <span class="text-2xl font-extrabold text-gray-900">{{ weeklyCompleted }} / {{ weeklyTasks.length }}</span>
                        <span class="text-xs text-gray-500">Completed</span>
                    </div>
                    <div class="mt-3 h-2 w-full overflow-hidden rounded-full bg-gray-100">
                        <div class="h-full bg-violet-500 transition-all duration-500" :style="{ width: `${weeklyPercentage}%` }"></div>
                    </div>
                </div>

                <!-- Monthly Tasks Card -->
                <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase text-pink-600">Monthly Tasks</span>
                        <span class="rounded-md bg-pink-50 px-2 py-0.5 text-xs font-bold text-pink-700">{{ monthlyPercentage }}%</span>
                    </div>
                    <div class="mt-2 flex items-baseline justify-between">
                        <span class="text-2xl font-extrabold text-gray-900">{{ monthlyCompleted }} / {{ monthlyTasks.length }}</span>
                        <span class="text-xs text-gray-500">Completed</span>
                    </div>
                    <div class="mt-3 h-2 w-full overflow-hidden rounded-full bg-gray-100">
                        <div class="h-full bg-pink-500 transition-all duration-500" :style="{ width: `${monthlyPercentage}%` }"></div>
                    </div>
                </div>
            </div>

            <!-- Task Type Tabs Bar (Daily, Weekly, Monthly) -->
            <div class="mb-4 flex flex-wrap items-center gap-2 border-b border-gray-200 pb-3">
                <button
                    @click="taskTypeFilter = 'all'"
                    :class="['rounded-lg px-3.5 py-2 text-xs font-semibold transition', taskTypeFilter === 'all' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white text-gray-600 hover:bg-gray-100 border border-gray-200']"
                >
                    All Tasks
                </button>
                <button
                    @click="taskTypeFilter = 'daily'"
                    :class="['rounded-lg px-3.5 py-2 text-xs font-semibold transition', taskTypeFilter === 'daily' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white text-gray-600 hover:bg-gray-100 border border-gray-200']"
                >
                    Daily Tasks
                </button>
                <button
                    @click="taskTypeFilter = 'weekly'"
                    :class="['rounded-lg px-3.5 py-2 text-xs font-semibold transition', taskTypeFilter === 'weekly' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white text-gray-600 hover:bg-gray-100 border border-gray-200']"
                >
                    Weekly Tasks
                </button>
                <button
                    @click="taskTypeFilter = 'monthly'"
                    :class="['rounded-lg px-3.5 py-2 text-xs font-semibold transition', taskTypeFilter === 'monthly' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white text-gray-600 hover:bg-gray-100 border border-gray-200']"
                >
                    Monthly Tasks
                </button>
            </div>

            <!-- Filters Bar -->
            <div class="mb-6 flex flex-wrap items-center justify-between gap-4 rounded-xl border border-gray-200 bg-white p-4 shadow-xs">
                <div class="flex flex-1 items-center gap-3">
                    <div class="relative w-full max-w-xs">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </span>
                        <input
                            v-model="searchFilter"
                            type="text"
                            placeholder="Search tasks or assignee..."
                            class="w-full rounded-lg border border-gray-300 py-2 pl-9 pr-4 text-sm focus:border-indigo-500 focus:outline-hidden focus:ring-1 focus:ring-indigo-500"
                        />
                    </div>
                    <select
                        v-model="privacyFilter"
                        class="rounded-lg border border-gray-300 py-2 pl-3 pr-7 text-sm focus:border-indigo-500 focus:outline-hidden focus:ring-1 focus:ring-indigo-500"
                    >
                        <option value="all">All Privacy Levels</option>
                        <option value="team">Team (Default)</option>
                        <option value="public">Public</option>
                        <option value="private">Private</option>
                    </select>
                </div>
                <div class="text-xs font-medium text-gray-500">
                    Total Tasks: <span class="font-bold text-gray-800">{{ filteredTasks.length }}</span>
                </div>
            </div>

            <!-- Kanban Board Columns (5 Columns including For Follow Up) -->
            <div class="grid flex-1 grid-cols-1 gap-6 overflow-x-auto pb-4 md:grid-cols-5">
                <div
                    v-for="col in columns"
                    :key="col.key"
                    class="flex flex-col rounded-xl border border-gray-200 bg-gray-50/50 p-4 shadow-xs"
                >
                    <!-- Column Header -->
                    <div class="mb-4 flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span :class="['rounded-full px-2.5 py-0.5 text-xs font-bold border', col.color]">
                                {{ col.label }}
                            </span>
                            <span class="text-xs font-semibold text-gray-500">
                                ({{ filteredTasks.filter(t => t.status === col.key).length }})
                            </span>
                        </div>
                        <button
                            @click="openCreateModal(col.key)"
                            class="rounded p-1 text-gray-400 hover:bg-gray-200 hover:text-gray-600"
                            title="Add task in column"
                        >
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                        </button>
                    </div>

                    <!-- Task Cards Container -->
                    <div class="flex flex-1 flex-col gap-3 overflow-y-auto pr-1">
                        <div
                            v-for="task in filteredTasks.filter(t => t.status === col.key)"
                            :key="task.id"
                            class="group relative flex flex-col gap-2 rounded-xl border border-gray-200 bg-white p-4 shadow-xs transition hover:shadow-md"
                        >
                            <!-- Top metadata: Priority, Type & Privacy -->
                            <div class="flex flex-wrap items-center justify-between gap-1.5">
                                <div class="flex items-center gap-1.5">
                                    <span :class="['rounded-md border px-2 py-0.5 text-[10px] font-semibold uppercase', getPriorityBadge(task.priority)]">
                                        {{ task.priority }}
                                    </span>
                                    <span :class="['rounded-md border px-2 py-0.5 text-[10px] font-semibold capitalize', getTaskTypeBadge(task.task_type || 'daily')]">
                                        {{ task.task_type || 'daily' }}
                                    </span>
                                </div>
                                <span :class="['rounded-md border px-2 py-0.5 text-[10px] font-semibold capitalize', getPrivacyBadge(task.privacy)]">
                                    {{ task.privacy }}
                                </span>
                            </div>

                            <!-- Title & Description -->
                            <div>
                                <h3 class="text-sm font-bold text-gray-900">{{ task.title }}</h3>
                                <p v-if="task.description" class="mt-1 text-xs text-gray-500 line-clamp-2">
                                    {{ task.description }}
                                </p>
                            </div>

                            <!-- Assignee & Due Date -->
                            <div class="mt-2 flex items-center justify-between border-t border-gray-100 pt-2 text-[11px] text-gray-500">
                                <div class="flex items-center gap-1 font-medium text-gray-700">
                                    <svg class="h-3.5 w-3.5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                    </svg>
                                    {{ task.assigned_to || 'Unassigned' }}
                                </div>
                                <div v-if="task.due_date" class="text-gray-400">
                                    {{ task.due_date }}
                                </div>
                            </div>

                            <!-- Actions / Status Quick Changer -->
                            <div class="mt-2 flex items-center justify-between opacity-0 transition-opacity group-hover:opacity-100">
                                <div class="flex items-center gap-1">
                                    <select
                                        @change="(e) => updateTaskStatus(task, (e.target as HTMLSelectElement).value as Task['status'])"
                                        :value="task.status"
                                        class="rounded border border-gray-200 bg-gray-50 py-0.5 px-1.5 text-[10px] text-gray-600 focus:outline-hidden"
                                    >
                                        <option value="todo">To Do</option>
                                        <option value="in_progress">In Progress</option>
                                        <option value="review">Review</option>
                                        <option value="for_follow_up">For Follow Up</option>
                                        <option value="completed">Completed</option>
                                    </select>
                                </div>
                                <div class="flex items-center gap-1">
                                    <button
                                        @click="openEditModal(task)"
                                        class="rounded p-1 text-gray-400 hover:bg-indigo-50 hover:text-indigo-600"
                                        title="Edit Task"
                                    >
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                        </svg>
                                    </button>
                                    <button
                                        @click="deleteTask(task.id)"
                                        class="rounded p-1 text-gray-400 hover:bg-red-50 hover:text-red-600"
                                        title="Delete Task"
                                    >
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Empty Column State -->
                        <div
                            v-if="filteredTasks.filter(t => t.status === col.key).length === 0"
                            class="flex flex-col items-center justify-center rounded-xl border border-dashed border-gray-200 p-6 text-center"
                        >
                            <p class="text-xs text-gray-400">No tasks in {{ col.label }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Detailed Productivity Report Modal -->
            <div v-if="showProductivityModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="w-full max-w-4xl rounded-2xl bg-white p-6 shadow-xl">
                    <div class="mb-4 flex items-center justify-between border-b border-gray-100 pb-3">
                        <div>
                            <h2 class="text-lg font-bold text-gray-900">Employee Productivity Report</h2>
                            <p class="text-xs text-gray-500">Completion rate breakdown per staff member for Daily, Weekly, and Monthly tasks.</p>
                        </div>
                        <button
                            @click="showProductivityModal = false"
                            class="rounded-lg p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-600"
                        >
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-gray-50 text-gray-600 uppercase font-semibold">
                                <tr>
                                    <th class="p-3">Employee</th>
                                    <th class="p-3">Overall Progress</th>
                                    <th class="p-3">Daily Tasks</th>
                                    <th class="p-3">Weekly Tasks</th>
                                    <th class="p-3">Monthly Tasks</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <tr v-for="emp in employeeProductivity" :key="emp.name" class="hover:bg-gray-50/50">
                                    <td class="p-3 font-bold text-gray-900 flex items-center gap-2">
                                        <div class="flex h-7 w-7 items-center justify-center rounded-full bg-indigo-100 text-indigo-700 font-bold">
                                            {{ emp.name.charAt(0).toUpperCase() }}
                                        </div>
                                        {{ emp.name }}
                                    </td>
                                    <td class="p-3">
                                        <div class="flex items-center gap-2">
                                            <div class="h-2 w-24 overflow-hidden rounded-full bg-gray-100">
                                                <div class="h-full bg-indigo-600" :style="{ width: `${emp.overallPercentage}%` }"></div>
                                            </div>
                                            <span class="font-bold text-gray-700">{{ emp.overallPercentage }}%</span>
                                            <span class="text-gray-400">({{ emp.completed }}/{{ emp.total }})</span>
                                        </div>
                                    </td>
                                    <td class="p-3">
                                        <span class="font-semibold text-sky-700">{{ emp.dailyPercentage }}%</span>
                                        <span class="text-gray-400 text-[11px]"> ({{ emp.dailyCompleted }}/{{ emp.dailyTotal }})</span>
                                    </td>
                                    <td class="p-3">
                                        <span class="font-semibold text-violet-700">{{ emp.weeklyPercentage }}%</span>
                                        <span class="text-gray-400 text-[11px]"> ({{ emp.weeklyCompleted }}/{{ emp.weeklyTotal }})</span>
                                    </td>
                                    <td class="p-3">
                                        <span class="font-semibold text-pink-700">{{ emp.monthlyPercentage }}%</span>
                                        <span class="text-gray-400 text-[11px]"> ({{ emp.monthlyCompleted }}/{{ emp.monthlyTotal }})</span>
                                    </td>
                                </tr>
                                <tr v-if="employeeProductivity.length === 0">
                                    <td colspan="5" class="p-6 text-center text-gray-400">No employee task data available.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-6 flex justify-end border-t border-gray-100 pt-4">
                        <button
                            @click="showProductivityModal = false"
                            class="rounded-lg bg-gray-900 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-800"
                        >
                            Close
                        </button>
                    </div>
                </div>
            </div>

            <!-- Create / Edit Task Modal -->
            <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl">
                    <div class="mb-4 flex items-center justify-between border-b border-gray-100 pb-3">
                        <h2 class="text-lg font-bold text-gray-900">
                            {{ isEditing ? 'Edit Task' : 'Create New Task' }}
                        </h2>
                        <button
                            @click="showModal = false"
                            class="rounded-lg p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-600"
                        >
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <form @submit.prevent="submitTask" class="space-y-4">
                        <div>
                            <label class="block text-xs font-semibold uppercase text-gray-600">Task Title</label>
                            <input
                                v-model="form.title"
                                type="text"
                                required
                                placeholder="e.g. Check sterilization logs"
                                class="mt-1 w-full rounded-lg border border-gray-300 py-2 px-3 text-sm focus:border-indigo-500 focus:outline-hidden focus:ring-1 focus:ring-indigo-500"
                            />
                            <div v-if="form.errors.title" class="mt-1 text-xs text-red-600">{{ form.errors.title }}</div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase text-gray-600">Description</label>
                            <textarea
                                v-model="form.description"
                                rows="3"
                                placeholder="Add optional details or instructions..."
                                class="mt-1 w-full rounded-lg border border-gray-300 py-2 px-3 text-sm focus:border-indigo-500 focus:outline-hidden focus:ring-1 focus:ring-indigo-500"
                            ></textarea>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold uppercase text-gray-600">Task Type</label>
                                <select
                                    v-model="form.task_type"
                                    class="mt-1 w-full rounded-lg border border-gray-300 py-2 px-3 text-sm focus:border-indigo-500 focus:outline-hidden focus:ring-1 focus:ring-indigo-500"
                                >
                                    <option value="daily">Daily</option>
                                    <option value="weekly">Weekly</option>
                                    <option value="monthly">Monthly</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold uppercase text-gray-600">Status</label>
                                <select
                                    v-model="form.status"
                                    class="mt-1 w-full rounded-lg border border-gray-300 py-2 px-3 text-sm focus:border-indigo-500 focus:outline-hidden focus:ring-1 focus:ring-indigo-500"
                                >
                                    <option value="todo">To Do</option>
                                    <option value="in_progress">In Progress</option>
                                    <option value="review">Review</option>
                                    <option value="for_follow_up">For Follow Up</option>
                                    <option value="completed">Completed</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold uppercase text-gray-600">Priority</label>
                                <select
                                    v-model="form.priority"
                                    class="mt-1 w-full rounded-lg border border-gray-300 py-2 px-3 text-sm focus:border-indigo-500 focus:outline-hidden focus:ring-1 focus:ring-indigo-500"
                                >
                                    <option value="low">Low</option>
                                    <option value="medium">Medium</option>
                                    <option value="high">High</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold uppercase text-gray-600">Privacy Setting</label>
                                <select
                                    v-model="form.privacy"
                                    class="mt-1 w-full rounded-lg border border-gray-300 py-2 px-3 text-sm focus:border-indigo-500 focus:outline-hidden focus:ring-1 focus:ring-indigo-500"
                                >
                                    <option value="team">Team (Visible to all staff)</option>
                                    <option value="public">Public (Visible client-facing)</option>
                                    <option value="private">Private (Restricted)</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold uppercase text-gray-600">Assigned To</label>
                                <input
                                    v-model="form.assigned_to"
                                    type="text"
                                    placeholder="Staff Member Name"
                                    class="mt-1 w-full rounded-lg border border-gray-300 py-2 px-3 text-sm focus:border-indigo-500 focus:outline-hidden focus:ring-1 focus:ring-indigo-500"
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold uppercase text-gray-600">Due Date</label>
                                <input
                                    v-model="form.due_date"
                                    type="date"
                                    class="mt-1 w-full rounded-lg border border-gray-300 py-2 px-3 text-sm focus:border-indigo-500 focus:outline-hidden focus:ring-1 focus:ring-indigo-500"
                                />
                            </div>
                        </div>

                        <div class="mt-6 flex justify-end gap-3 border-t border-gray-100 pt-4">
                            <button
                                type="button"
                                @click="showModal = false"
                                class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-50"
                            >
                                {{ isEditing ? 'Save Changes' : 'Create Task' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>