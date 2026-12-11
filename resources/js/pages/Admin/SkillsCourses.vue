<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import AdminLayout from '@/Components/AdminLayout.vue';

const videoUploadProgress = ref<number | null>(null);
const isUploadingVideo = ref(false);
const videoUploadError = ref<string | null>(null);

interface User {
    id: number;
    name: string;
    email: string;
    role: 'user' | 'admin' | 'superadmin';
}

interface Question {
    id: number;
    question: string;
    options: string[];
    correct_option_index: number;
}

interface Quiz {
    id: number;
    title: string;
    passing_score: number;
    questions: Question[];
}

interface Comment {
    id: number;
    user_id: number;
    comment: string;
    user?: { name: string };
    created_at: string;
}


interface Lesson {
    id: number;
    title: string;
    video_url?: string | null;
    video_path?: string | null;
    video_file_url?: string | null;
    video_mime_type?: string | null;
    video_size?: number | null;
    pdf_path?: string | null;
    description?: string;
    quiz?: Quiz;
    comments?: Comment[];
}

interface Chapter {
    id: number;
    title: string;
    lessons: Lesson[];
}

interface Course {
    id: number;
    title: string;
    description?: string;
    cover_image?: string;
    chapters: Chapter[];
}

interface SearchMatch {
    course: Course;
    matchedCourse: boolean;
    matchedChapters: Chapter[];
    matchedLessons: { lesson: Lesson; chapter: Chapter; matchedOn: string }[];
}

const props = defineProps<{
    courses: Course[];
    auth?: {
        user?: User;
    };
}>();

// Helper: upload directly to R2 via presigned URL with live progress
const uploadVideoDirectToR2 = async (file: File, chapterId: number) => {
    videoUploadError.value = null;
    videoUploadProgress.value = 0;
    isUploadingVideo.value = true;

    try {
        const csrfToken =
            document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        const presignRes = await fetch('/admin/lessons/presign-video', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({
                chapter_id: chapterId,
                filename: file.name,
                content_type: file.type || 'application/octet-stream',
                size: file.size,
            }),
        });

        if (!presignRes.ok) {
            const errData = await presignRes.json().catch(() => ({}));
            throw new Error(errData.message || 'Failed to prepare video upload.');
        }

        const presignData = await presignRes.json();

        await new Promise<void>((resolve, reject) => {
            const xhr = new XMLHttpRequest();
            xhr.open('PUT', presignData.upload_url, true);

            const headers = presignData.headers || {};
            Object.entries(headers).forEach(([k, v]) => {
                if (k.toLowerCase() !== 'host') {
                    xhr.setRequestHeader(k, String(v));
                }
            });

            xhr.upload.onprogress = (event) => {
                if (event.lengthComputable) {
                    videoUploadProgress.value = Math.round((event.loaded / event.total) * 100);
                }
            };

            xhr.onload = () => {
                if (xhr.status >= 200 && xhr.status < 300) {
                    resolve();
                } else {
                    reject(new Error(`Storage upload failed (HTTP ${xhr.status}).`));
                }
            };

            xhr.onerror = () => reject(new Error('Network/CORS error while uploading video to storage.'));
            xhr.send(file);
        });

        return {
            video_path: presignData.path as string,
            video_mime_type: file.type || 'video/mp4',
            video_size: file.size,
        };
    } finally {
        isUploadingVideo.value = false;
    }
};

const isAdminOrSuperAdmin = computed(() => {
    const role = props.auth?.user?.role;
    return role === 'admin' || role === 'superadmin';
});

const ACCEPTED_VIDEO_EXTENSIONS = '.mp4,.mov,.m4v,.webm,.ogg,.ogv,.avi,.mkv,.wmv,.flv,.3gp,video/*';

const formatFileSize = (bytes?: number | null) => {
    if (!bytes || bytes <= 0) return '';
    const units = ['B', 'KB', 'MB', 'GB'];
    const i = Math.min(Math.floor(Math.log(bytes) / Math.log(1024)), units.length - 1);
    const val = bytes / Math.pow(1024, i);
    return `${val.toFixed(i >= 2 ? 1 : 0)} ${units[i]}`;
};

const getLessonVideoSource = (lesson?: Lesson | null) => {
    if (!lesson) return '';
    if (lesson.video_file_url) return lesson.video_file_url;
    if (lesson.video_path) return `/storage/${lesson.video_path}`;
    return '';
};

const hasLessonVideo = (lesson?: Lesson | null) => {
    return Boolean(lesson && (lesson.video_file_url || lesson.video_path || lesson.video_url));
};

// Search, Library View & Filtering State
const searchQuery = ref('');
const libraryView = ref<'grid' | 'compact'>('grid');
const showAllCourses = ref(false);

const normalizedQuery = computed(() => searchQuery.value.trim().toLowerCase());

// Deep search across Courses, Chapters, Lessons, and Quizzes
const searchMatchesByCourseId = computed<Record<number, SearchMatch>>(() => {
    const map: Record<number, SearchMatch> = {};
    const q = normalizedQuery.value;
    if (!q) return map;

    for (const course of props.courses) {
        const matchedCourse =
            course.title.toLowerCase().includes(q) ||
            Boolean(course.description && course.description.toLowerCase().includes(q));

        const matchedChapters: Chapter[] = [];
        const matchedLessons: { lesson: Lesson; chapter: Chapter; matchedOn: string }[] = [];

        for (const chapter of course.chapters || []) {
            if (chapter.title.toLowerCase().includes(q)) {
                matchedChapters.push(chapter);
            }

            for (const lesson of chapter.lessons || []) {
                const titleMatch = lesson.title.toLowerCase().includes(q);
                const descMatch = Boolean(lesson.description && lesson.description.toLowerCase().includes(q));
                const quizMatch = Boolean(
                    lesson.quiz &&
                    (lesson.quiz.title.toLowerCase().includes(q) ||
                        lesson.quiz.questions?.some((ques) => ques.question.toLowerCase().includes(q)))
                );

                if (titleMatch || descMatch || quizMatch) {
                    const reasons: string[] = [];
                    if (titleMatch) reasons.push('Lesson');
                    if (descMatch) reasons.push('Notes');
                    if (quizMatch) reasons.push('Quiz');

                    matchedLessons.push({
                        lesson,
                        chapter,
                        matchedOn: reasons.join(' · '),
                    });
                }
            }
        }

        if (matchedCourse || matchedChapters.length > 0 || matchedLessons.length > 0) {
            map[course.id] = {
                course,
                matchedCourse,
                matchedChapters,
                matchedLessons,
            };
        }
    }

    return map;
});

const filteredCourses = computed(() => {
    if (!normalizedQuery.value) return props.courses;
    return props.courses.filter((c) => Boolean(searchMatchesByCourseId.value[c.id]));
});

const totalLessonMatches = computed(() =>
    Object.values(searchMatchesByCourseId.value).reduce((sum, m) => sum + m.matchedLessons.length, 0)
);

const totalChapterMatches = computed(() =>
    Object.values(searchMatchesByCourseId.value).reduce((sum, m) => sum + m.matchedChapters.length, 0)
);

const displayedCourses = computed(() => {
    if (normalizedQuery.value || showAllCourses.value) {
        return filteredCourses.value;
    }
    return filteredCourses.value.slice(0, 4);
});

// Active Course & Lesson Selection
const activeCourseId = ref<number | null>(null);
const activeLessonId = ref<number | null>(null);

// Learning Theater UI States
const activeTab = ref<'overview' | 'quiz' | 'discussion'>('overview');
const isSidebarOpen = ref(true);
const collapsedChapters = ref<Record<number, boolean>>({});
const addingLessonToChapterId = ref<number | null>(null);

watch(
    () => props.courses,
    (newCourses) => {
        if (newCourses.length > 0) {
            if (!activeCourseId.value || !newCourses.some((c) => c.id === activeCourseId.value)) {
                activeCourseId.value = newCourses[0].id;
                activeLessonId.value = newCourses[0].chapters[0]?.lessons[0]?.id || null;
            }
        } else {
            activeCourseId.value = null;
            activeLessonId.value = null;
        }
    },
    { immediate: true }
);

watch(normalizedQuery, (q) => {
    if (!q) return;
    for (const match of Object.values(searchMatchesByCourseId.value)) {
        for (const item of match.matchedLessons) {
            collapsedChapters.value[item.chapter.id] = false;
        }
        for (const ch of match.matchedChapters) {
            collapsedChapters.value[ch.id] = false;
        }
    }
});

const activeCourse = computed(() => {
    if (!activeCourseId.value) return props.courses[0] || null;
    return props.courses.find((c) => c.id === activeCourseId.value) || props.courses[0] || null;
});

const allLessonsFlat = computed(() => {
    if (!activeCourse.value) return [];
    const list: Lesson[] = [];
    activeCourse.value.chapters.forEach((ch) => {
        if (ch.lessons) list.push(...ch.lessons);
    });
    return list;
});

const activeLesson = computed(() => {
    if (allLessonsFlat.value.length === 0) return null;
    if (!activeLessonId.value) return allLessonsFlat.value[0];
    return allLessonsFlat.value.find((l) => l.id === activeLessonId.value) || allLessonsFlat.value[0];
});

const activeLessonIndex = computed(() => {
    if (!activeLesson.value) return -1;
    return allLessonsFlat.value.findIndex((l) => l.id === activeLesson.value?.id);
});

const prevLesson = computed(() => {
    return activeLessonIndex.value > 0 ? allLessonsFlat.value[activeLessonIndex.value - 1] : null;
});

const nextLesson = computed(() => {
    return activeLessonIndex.value >= 0 && activeLessonIndex.value < allLessonsFlat.value.length - 1
        ? allLessonsFlat.value[activeLessonIndex.value + 1]
        : null;
});

watch(activeLesson, (newLesson) => {
    if (activeTab.value === 'quiz' && !newLesson?.quiz) {
        activeTab.value = 'overview';
    }
});

const isChapterSearchMatch = (chapterTitle: string) => {
    const q = normalizedQuery.value;
    return Boolean(q && chapterTitle.toLowerCase().includes(q));
};

const isLessonSearchMatch = (lesson: Lesson) => {
    const q = normalizedQuery.value;
    if (!q) return false;
    return (
        lesson.title.toLowerCase().includes(q) ||
        Boolean(lesson.description && lesson.description.toLowerCase().includes(q)) ||
        Boolean(
            lesson.quiz &&
            (lesson.quiz.title.toLowerCase().includes(q) ||
                lesson.quiz.questions?.some((ques) => ques.question.toLowerCase().includes(q)))
        )
    );
};

// Modals & Quiz State
const showCourseModal = ref(false);
const showEditLessonModal = ref(false);
const userAnswers = ref<Record<number, number>>({});
const quizResult = ref<{ score: number; passed: boolean } | null>(null);

// Chapter Editing State
const editingChapterId = ref<number | null>(null);
const chapterEditForm = useForm({
    title: '',
});

// Forms
const courseForm = useForm({
    title: '',
    description: '',
    cover_image: '',
});

const chapterForm = useForm({
    title: '',
});

const lessonForm = useForm({
    title: '',
    video_file: null as File | null,
    video_path: '' as string,
    video_mime_type: '' as string,
    video_size: null as number | null,
    description: '',
    pdf_file: null as File | null,
});

const lessonEditForm = useForm({
    id: null as number | null,
    chapter_id: null as number | null,
    title: '',
    video_file: null as File | null,
    video_path: '' as string,
    video_mime_type: '' as string,
    video_size: null as number | null,
    remove_video: false,
    description: '',
    pdf_file: null as File | null,
});

const commentForm = useForm({
    comment: '',
});

// File input handlers
const handleLessonVideoChange = (e: Event, targetForm: typeof lessonForm | typeof lessonEditForm) => {
    const input = e.target as HTMLInputElement;
    targetForm.video_file = input.files && input.files[0] ? input.files[0] : null;
    if (targetForm.video_file && 'remove_video' in targetForm) {
        targetForm.remove_video = false;
    }
};

const handleLessonPdfChange = (e: Event, targetForm: typeof lessonForm | typeof lessonEditForm) => {
    const input = e.target as HTMLInputElement;
    targetForm.pdf_file = input.files && input.files[0] ? input.files[0] : null;
};

// Legacy embed helper if any older lesson still uses video_url
const getLegacyEmbedUrl = (url?: string | null) => {
    if (!url) return '';
    if (url.includes('youtube.com/watch?v=')) {
        const videoId = url.split('v=')[1]?.split('&')[0];
        return `https://www.youtube.com/embed/${videoId}`;
    }
    if (url.includes('youtu.be/')) {
        const videoId = url.split('youtu.be/')[1]?.split('?')[0];
        return `https://www.youtube.com/embed/${videoId}`;
    }
    if (url.includes('loom.com/share/')) {
        const videoId = url.split('loom.com/share/')[1]?.split('?')[0];
        return `https://www.loom.com/embed/${videoId}`;
    }
    return url;
};

const selectCourse = (course: Course, preferredLessonId?: number) => {
    activeCourseId.value = course.id;
    if (preferredLessonId) {
        activeLessonId.value = preferredLessonId;
    } else {
        const match = searchMatchesByCourseId.value[course.id];
        activeLessonId.value =
            match?.matchedLessons[0]?.lesson.id ||
            course.chapters[0]?.lessons[0]?.id ||
            null;
    }
    quizResult.value = null;
    userAnswers.value = {};
    activeTab.value = 'overview';
};

const selectLesson = (lesson: Lesson) => {
    activeLessonId.value = lesson.id;
    quizResult.value = null;
    userAnswers.value = {};
};

const toggleChapterCollapse = (chapterId: number) => {
    collapsedChapters.value[chapterId] = !collapsedChapters.value[chapterId];
};

const getTotalLessonsCount = (course: Course) => {
    return course.chapters?.reduce((acc, ch) => acc + (ch.lessons?.length || 0), 0) || 0;
};

const submitCourse = () => {
    if (!isAdminOrSuperAdmin.value) return;
    courseForm.post('/admin/courses', {
        onSuccess: () => {
            courseForm.reset();
            showCourseModal.value = false;
        },
    });
};

const deleteCourse = (id: number) => {
    if (!isAdminOrSuperAdmin.value) return;
    if (confirm('Are you sure you want to delete this course and its entire content?')) {
        router.delete(`/admin/courses/${id}`);
    }
};

const addChapter = (courseId: number) => {
    if (!isAdminOrSuperAdmin.value) return;
    chapterForm.post(`/admin/courses/${courseId}/chapters`, {
        onSuccess: () => chapterForm.reset(),
    });
};

const startEditChapter = (chapter: Chapter) => {
    if (!isAdminOrSuperAdmin.value) return;
    editingChapterId.value = chapter.id;
    chapterEditForm.title = chapter.title;
};

const updateChapter = (chapterId: number) => {
    if (!isAdminOrSuperAdmin.value) return;
    chapterEditForm.put(`/admin/chapters/${chapterId}`, {
        onSuccess: () => {
            editingChapterId.value = null;
            chapterEditForm.reset();
        },
    });
};

const deleteChapter = (chapterId: number) => {
    if (!isAdminOrSuperAdmin.value) return;
    if (confirm('Are you sure you want to delete this chapter and its lessons?')) {
        router.delete(`/admin/chapters/${chapterId}`);
    }
};

const openAddLesson = (chapterId: number) => {
    if (addingLessonToChapterId.value === chapterId) {
        addingLessonToChapterId.value = null;
    } else {
        addingLessonToChapterId.value = chapterId;
        lessonForm.reset();
    }
};

const addLesson = async (chapterId: number) => {
    if (!isAdminOrSuperAdmin.value || isUploadingVideo.value) return;

    try {
        if (lessonForm.video_file) {
            const uploaded = await uploadVideoDirectToR2(lessonForm.video_file, chapterId);
            lessonForm.video_path = uploaded.video_path;
            lessonForm.video_mime_type = uploaded.video_mime_type;
            lessonForm.video_size = uploaded.video_size;
        }

        lessonForm
            .transform((data) => ({
                title: data.title,
                video_path: data.video_path || null,
                video_mime_type: data.video_mime_type || null,
                video_size: data.video_size || null,
                description: data.description,
                pdf_file: data.pdf_file,
            }))
            .post(`/admin/chapters/${chapterId}/lessons`, {
                forceFormData: true,
                onSuccess: () => {
                    lessonForm.reset();
                    videoUploadProgress.value = null;
                    addingLessonToChapterId.value = null;
                },
            });
    } catch (err: any) {
        videoUploadError.value = err?.message || 'Video upload failed.';
    }
};

const openEditLesson = (lesson: Lesson, chapterId?: number) => {
    if (!isAdminOrSuperAdmin.value) return;
    lessonEditForm.reset();
    videoUploadError.value = null;
    videoUploadProgress.value = null;
    lessonEditForm.id = lesson.id;
    lessonEditForm.chapter_id = chapterId || lesson.chapter_id || activeCourse.value?.chapters[0]?.id || null;
    lessonEditForm.title = lesson.title;
    lessonEditForm.video_file = null;
    lessonEditForm.video_path = '';
    lessonEditForm.video_mime_type = '';
    lessonEditForm.video_size = null;
    lessonEditForm.remove_video = false;
    lessonEditForm.description = lesson.description || '';
    lessonEditForm.pdf_file = null;
    showEditLessonModal.value = true;
};

const updateLesson = async () => {
    if (!isAdminOrSuperAdmin.value || !lessonEditForm.id || isUploadingVideo.value) return;

    try {
        if (lessonEditForm.video_file && lessonEditForm.chapter_id) {
            const uploaded = await uploadVideoDirectToR2(lessonEditForm.video_file, lessonEditForm.chapter_id);
            lessonEditForm.video_path = uploaded.video_path;
            lessonEditForm.video_mime_type = uploaded.video_mime_type;
            lessonEditForm.video_size = uploaded.video_size;
        }

        lessonEditForm
            .transform((data) => ({
                title: data.title,
                video_path: data.video_path || null,
                video_mime_type: data.video_mime_type || null,
                video_size: data.video_size || null,
                remove_video: data.remove_video,
                description: data.description,
                pdf_file: data.pdf_file,
            }))
            .post(`/admin/lessons/${lessonEditForm.id}`, {
                forceFormData: true,
                onSuccess: () => {
                    showEditLessonModal.value = false;
                    videoUploadProgress.value = null;
                    lessonEditForm.reset();
                },
            });
    } catch (err: any) {
        videoUploadError.value = err?.message || 'Video upload failed.';
    }
};

const deleteLesson = (lessonId: number) => {
    if (!isAdminOrSuperAdmin.value) return;
    if (confirm('Are you sure you want to delete this lesson?')) {
        router.delete(`/admin/lessons/${lessonId}`);
    }
};

const postComment = (lessonId: number) => {
    commentForm.post(`/admin/lessons/${lessonId}/comments`, {
        onSuccess: () => commentForm.reset(),
    });
};

const deleteComment = (commentId: number) => {
    if (confirm('Are you sure you want to delete this comment?')) {
        router.delete(`/admin/lesson-comments/${commentId}`);
    }
};

const submitQuizAnswers = (quizId: number) => {
    router.post(
        `/admin/quizzes/${quizId}/submit`,
        { answers: userAnswers.value },
        {
            onSuccess: (page: any) => {
                if (page.props.quizResult) {
                    quizResult.value = page.props.quizResult;
                }
            },
        }
    );
};
</script>

<template>
    <AdminLayout>
        <div class="h-full overflow-y-auto bg-[#F3F5F7] text-slate-800 flex flex-col font-['Montserrat',sans-serif]">

            <!-- Top Learning Bar -->
            <header class="bg-white border-b border-slate-200/80 px-4 sm:px-6 py-3.5 sticky top-0 z-30 shadow-2xs">
                <div class="max-w-[1600px] mx-auto flex flex-col md:flex-row md:items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-[#0E84D8] to-[#58C8F4] flex items-center justify-center text-white shadow-sm shrink-0">
                            <i class="fa-solid fa-graduation-cap text-sm"></i>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h1 class="text-base sm:text-lg font-bold text-[#0E84D8] tracking-tight">Bright Smiles Academy</h1>
                                <span class="hidden sm:inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-[#0E84D8]/10 text-[#0E84D8]">
                                    Skills & Courses
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-500">Clinical onboarding, operational protocols & team skill development</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2.5 w-full md:w-auto">
                        <div class="relative flex-1 md:w-80">
                            <i class="fa-solid fa-magnifying-glass text-xs text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                            <input
                                v-model="searchQuery"
                                type="text"
                                placeholder="Search courses, chapters, lessons, quizzes..."
                                class="w-full pl-9 pr-8 py-2 rounded-full bg-[#F3F5F7] border border-slate-200 text-xs text-slate-800 placeholder-slate-400 focus:bg-white focus:border-[#0E84D8] focus:ring-2 focus:ring-[#0E84D8]/15 transition outline-none"
                            />
                            <button
                                v-if="searchQuery"
                                @click="searchQuery = ''"
                                type="button"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 text-xs cursor-pointer"
                                title="Clear search"
                            >
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>

                        <button
                            v-if="isAdminOrSuperAdmin"
                            @click="showCourseModal = true"
                            class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-[#0E84D8] hover:bg-[#1FA8F0] text-white text-xs font-semibold shadow-sm transition cursor-pointer whitespace-nowrap"
                        >
                            <i class="fa-solid fa-plus"></i>
                            <span>New Course</span>
                        </button>
                    </div>
                </div>
            </header>

            <!-- Main Scrollable Body Container -->
            <div class="max-w-[1600px] w-full mx-auto px-4 sm:px-6 py-5 space-y-6 flex-1">

                <!-- Course Library Section -->
                <section class="bg-white rounded-2xl border border-slate-200/90 p-4 sm:p-5 shadow-2xs space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-slate-100">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700 flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-[#0E84D8]"></span>
                                Course Library
                            </h2>
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-[#0E84D8]/10 text-[#0E84D8]">
                                {{ filteredCourses.length }} {{ filteredCourses.length === 1 ? 'Course' : 'Courses' }}
                            </span>

                            <div
                                v-if="normalizedQuery"
                                class="flex flex-wrap items-center gap-1.5 text-[11px] text-slate-600 bg-[#F3F5F7] px-2.5 py-0.5 rounded-full border border-slate-200/80"
                            >
                                <span>Matches:</span>
                                <strong class="text-[#0E84D8]">{{ filteredCourses.length }}</strong> courses,
                                <strong class="text-[#0E84D8]">{{ totalChapterMatches }}</strong> chapters,
                                <strong class="text-[#0E84D8]">{{ totalLessonMatches }}</strong> lessons
                            </div>
                        </div>

                        <div class="flex items-center gap-2 self-start sm:self-center">
                            <button
                                v-if="!normalizedQuery && filteredCourses.length > 4"
                                @click="showAllCourses = !showAllCourses"
                                type="button"
                                class="px-3 py-1.5 rounded-xl border border-slate-200 bg-[#F3F5F7] hover:bg-slate-200/70 text-[11px] font-semibold text-slate-700 transition cursor-pointer"
                            >
                                {{ showAllCourses ? 'Show Less' : `View All (${filteredCourses.length})` }}
                            </button>

                            <div class="inline-flex rounded-xl bg-[#F3F5F7] p-0.5 border border-slate-200/80">
                                <button
                                    @click="libraryView = 'grid'"
                                    type="button"
                                    :class="[
                                        'px-2.5 py-1 rounded-lg text-[11px] font-semibold flex items-center gap-1.5 transition cursor-pointer',
                                        libraryView === 'grid'
                                            ? 'bg-white text-[#0E84D8] shadow-2xs'
                                            : 'text-slate-500 hover:text-slate-800'
                                    ]"
                                >
                                    <i class="fa-solid fa-border-all text-[10px]"></i>
                                    <span>Cards</span>
                                </button>
                                <button
                                    @click="libraryView = 'compact'"
                                    type="button"
                                    :class="[
                                        'px-2.5 py-1 rounded-lg text-[11px] font-semibold flex items-center gap-1.5 transition cursor-pointer',
                                        libraryView === 'compact'
                                            ? 'bg-white text-[#0E84D8] shadow-2xs'
                                            : 'text-slate-500 hover:text-slate-800'
                                    ]"
                                >
                                    <i class="fa-solid fa-bars text-[10px]"></i>
                                    <span>List</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Grid View -->
                    <div
                        v-if="displayedCourses.length > 0 && libraryView === 'grid'"
                        class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4"
                    >
                        <div
                            v-for="course in displayedCourses"
                            :key="course.id"
                            @click="selectCourse(course)"
                            :class="[
                                'group rounded-2xl bg-white border transition-all duration-200 cursor-pointer overflow-hidden flex flex-col justify-between',
                                activeCourse?.id === course.id
                                    ? 'border-[#0E84D8] ring-2 ring-[#0E84D8]/20 shadow-md'
                                    : 'border-slate-200/90 hover:border-[#58C8F4] hover:shadow-sm'
                            ]"
                        >
                            <div>
                                <div class="h-24 relative overflow-hidden bg-gradient-to-r from-[#0E84D8] via-[#1FA8F0] to-[#58C8F4]">
                                    <img
                                        v-if="course.cover_image"
                                        :src="course.cover_image"
                                        :alt="course.title"
                                        class="w-full h-full object-cover opacity-90 group-hover:scale-105 transition-transform duration-300"
                                    />

                                    <div v-if="!course.cover_image" class="absolute inset-0 overflow-hidden pointer-events-none">
                                        <div class="absolute -right-6 -bottom-8 w-28 h-28 rounded-full border-[6px] border-white/25"></div>
                                        <div class="absolute -right-2 -bottom-4 w-20 h-20 rounded-full border-[4px] border-white/15"></div>
                                    </div>

                                    <div class="absolute top-2.5 left-3 flex items-center gap-1.5">
                                        <span
                                            :class="[
                                                'px-2.5 py-0.5 rounded-full text-[10px] font-bold tracking-wide uppercase shadow-2xs',
                                                activeCourse?.id === course.id
                                                    ? 'bg-white text-[#0E84D8]'
                                                    : 'bg-black/30 text-white backdrop-blur-xs'
                                            ]"
                                        >
                                            {{ activeCourse?.id === course.id ? 'Active Course' : 'Course' }}
                                        </span>
                                    </div>

                                    <button
                                        v-if="isAdminOrSuperAdmin"
                                        @click.stop="deleteCourse(course.id)"
                                        class="absolute top-2 right-2 w-7 h-7 rounded-full bg-black/30 hover:bg-red-600 text-white flex items-center justify-center text-[11px] backdrop-blur-xs transition opacity-0 group-hover:opacity-100 cursor-pointer"
                                        title="Delete Course"
                                    >
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </div>

                                <div class="p-4">
                                    <h3 class="font-bold text-sm text-slate-900 group-hover:text-[#0E84D8] transition line-clamp-1">
                                        {{ course.title }}
                                    </h3>
                                    <p class="text-xs text-slate-500 mt-1 line-clamp-2 leading-relaxed">
                                        {{ course.description || 'Structured training module for Bright Smiles team excellence.' }}
                                    </p>

                                    <div
                                        v-if="normalizedQuery && searchMatchesByCourseId[course.id]"
                                        class="mt-3 pt-2.5 border-t border-slate-100 space-y-1.5"
                                        @click.stop
                                    >
                                        <div
                                            v-for="ch in searchMatchesByCourseId[course.id].matchedChapters.slice(0, 2)"
                                            :key="'ch-' + ch.id"
                                            @click="selectCourse(course, ch.lessons?.[0]?.id)"
                                            class="text-[10px] px-2 py-1 rounded-lg bg-amber-50 text-amber-800 border border-amber-200/70 flex items-center justify-between hover:bg-amber-100 transition cursor-pointer"
                                        >
                                            <span class="truncate font-semibold">
                                                <i class="fa-solid fa-folder mr-1"></i>Chapter: {{ ch.title }}
                                            </span>
                                        </div>

                                        <div
                                            v-for="item in searchMatchesByCourseId[course.id].matchedLessons.slice(0, 3)"
                                            :key="'ls-' + item.lesson.id"
                                            @click="selectCourse(course, item.lesson.id)"
                                            class="text-[10px] px-2 py-1 rounded-lg bg-[#0E84D8]/8 text-[#0E84D8] border border-[#0E84D8]/20 flex items-center justify-between gap-1.5 hover:bg-[#0E84D8]/15 transition cursor-pointer"
                                        >
                                            <span class="truncate font-semibold">
                                                <i class="fa-solid fa-play-circle mr-1"></i>{{ item.lesson.title }}
                                            </span>
                                            <span class="text-[9px] uppercase font-bold shrink-0 opacity-80">{{ item.matchedOn }}</span>
                                        </div>

                                        <p
                                            v-if="searchMatchesByCourseId[course.id].matchedLessons.length > 3"
                                            @click="selectCourse(course, searchMatchesByCourseId[course.id].matchedLessons[0].lesson.id)"
                                            class="text-[10px] font-semibold text-[#0E84D8] hover:underline cursor-pointer"
                                        >
                                            +{{ searchMatchesByCourseId[course.id].matchedLessons.length - 3 }} more matching lessons
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div class="px-4 py-2.5 bg-[#F3F5F7]/70 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-500 font-medium">
                                <div class="flex items-center gap-3">
                                    <span><i class="fa-solid fa-folder-open text-[#0E84D8] mr-1"></i>{{ course.chapters?.length || 0 }} Chapters</span>
                                    <span><i class="fa-solid fa-circle-play text-[#1FA8F0] mr-1"></i>{{ getTotalLessonsCount(course) }} Lessons</span>
                                </div>
                                <span class="text-[11px] font-bold text-[#0E84D8] flex items-center gap-1">
                                    {{ activeCourse?.id === course.id ? 'Selected' : 'Open' }}
                                    <i class="fa-solid fa-arrow-right text-[10px]"></i>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Compact List View -->
                    <div
                        v-else-if="displayedCourses.length > 0 && libraryView === 'compact'"
                        class="divide-y divide-slate-100 border border-slate-200/80 rounded-xl overflow-hidden"
                    >
                        <div
                            v-for="course in displayedCourses"
                            :key="course.id"
                            @click="selectCourse(course)"
                            :class="[
                                'p-3.5 flex flex-col md:flex-row md:items-center justify-between gap-3 cursor-pointer transition',
                                activeCourse?.id === course.id
                                    ? 'bg-[#0E84D8]/6 border-l-4 border-l-[#0E84D8]'
                                    : 'bg-white hover:bg-[#F3F5F7]/70 border-l-4 border-l-transparent'
                            ]"
                        >
                            <div class="min-w-0 space-y-1">
                                <div class="flex items-center gap-2">
                                    <h3 class="text-xs sm:text-sm font-bold text-slate-900 truncate">{{ course.title }}</h3>
                                    <span
                                        v-if="activeCourse?.id === course.id"
                                        class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#0E84D8] text-white"
                                    >
                                        Active
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500 line-clamp-1">
                                    {{ course.description || 'Structured training module for Bright Smiles team excellence.' }}
                                </p>

                                <div
                                    v-if="normalizedQuery && searchMatchesByCourseId[course.id]"
                                    class="flex flex-wrap gap-1.5 pt-1"
                                    @click.stop
                                >
                                    <button
                                        v-for="item in searchMatchesByCourseId[course.id].matchedLessons.slice(0, 4)"
                                        :key="'c-ls-' + item.lesson.id"
                                        @click="selectCourse(course, item.lesson.id)"
                                        type="button"
                                        class="text-[10px] px-2 py-0.5 rounded-md bg-[#0E84D8]/10 text-[#0E84D8] font-semibold hover:bg-[#0E84D8]/20 transition cursor-pointer"
                                    >
                                        Lesson: {{ item.lesson.title }}
                                    </button>
                                </div>
                            </div>

                            <div class="flex items-center gap-4 shrink-0 text-[11px] text-slate-500 font-medium">
                                <span><i class="fa-solid fa-folder-open text-[#0E84D8] mr-1"></i>{{ course.chapters?.length || 0 }} Chapters</span>
                                <span><i class="fa-solid fa-circle-play text-[#1FA8F0] mr-1"></i>{{ getTotalLessonsCount(course) }} Lessons</span>
                                <button
                                    v-if="isAdminOrSuperAdmin"
                                    @click.stop="deleteCourse(course.id)"
                                    type="button"
                                    class="text-slate-400 hover:text-red-600 p-1 transition cursor-pointer"
                                    title="Delete Course"
                                >
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Empty Search State -->
                    <div v-else class="rounded-2xl border border-dashed border-[#58C8F4] bg-[#F3F5F7]/50 p-8 text-center space-y-2">
                        <i class="fa-solid fa-magnifying-glass text-2xl text-[#58C8F4]"></i>
                        <p class="text-xs font-semibold text-slate-700">
                            No courses, chapters, or lessons found matching "{{ searchQuery }}"
                        </p>
                        <button
                            @click="searchQuery = ''"
                            type="button"
                            class="px-3.5 py-1.5 rounded-full bg-white border border-slate-200 text-xs font-semibold text-[#0E84D8] hover:bg-[#0E84D8]/5 transition cursor-pointer"
                        >
                            Reset Search
                        </button>
                    </div>
                </section>

                <!-- Learning Theater Workspace -->
                <section v-if="activeCourse" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start pb-12">

                    <!-- LEFT COLUMN: Video/PDF Stage + Tabs -->
                    <div :class="[isSidebarOpen ? 'lg:col-span-8' : 'lg:col-span-12', 'space-y-5 transition-all duration-200']">

                        <!-- Active Course Header Strip -->
                        <div class="bg-white rounded-2xl border border-slate-200/90 p-4 sm:p-5 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-2 text-[11px] font-semibold text-[#0E84D8]">
                                    <span>{{ activeCourse.title }}</span>
                                    <span v-if="activeLesson" class="text-slate-300">/</span>
                                    <span v-if="activeLesson" class="text-slate-500">
                                        Lesson {{ activeLessonIndex + 1 }} of {{ allLessonsFlat.length }}
                                    </span>
                                </div>
                                <h2 class="text-lg sm:text-xl font-bold text-slate-900 mt-0.5">
                                    {{ activeLesson ? activeLesson.title : activeCourse.title }}
                                </h2>
                            </div>

                            <div class="flex items-center gap-2 self-start sm:self-center shrink-0">
                                <button
                                    v-if="prevLesson"
                                    @click="selectLesson(prevLesson)"
                                    class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-[#F3F5F7] text-slate-700 text-xs font-semibold transition flex items-center gap-1.5 cursor-pointer"
                                    title="Previous Lesson"
                                >
                                    <i class="fa-solid fa-chevron-left text-[10px]"></i>
                                    <span class="hidden sm:inline">Prev</span>
                                </button>
                                <button
                                    v-if="nextLesson"
                                    @click="selectLesson(nextLesson)"
                                    class="px-3 py-1.5 rounded-xl bg-[#0E84D8] hover:bg-[#1FA8F0] text-white text-xs font-semibold transition flex items-center gap-1.5 shadow-2xs cursor-pointer"
                                    title="Next Lesson"
                                >
                                    <span class="hidden sm:inline">Next</span>
                                    <i class="fa-solid fa-chevron-right text-[10px]"></i>
                                </button>
                                <button
                                    @click="isSidebarOpen = !isSidebarOpen"
                                    class="px-3 py-1.5 rounded-xl border border-slate-200 bg-[#F3F5F7] hover:bg-slate-200/70 text-slate-700 text-xs font-semibold transition flex items-center gap-1.5 cursor-pointer"
                                    :title="isSidebarOpen ? 'Hide Course Contents' : 'Show Course Contents'"
                                >
                                    <i class="fa-solid fa-list-ul text-[#0E84D8]"></i>
                                    <span class="hidden md:inline">{{ isSidebarOpen ? 'Hide Contents' : 'Contents' }}</span>
                                </button>
                            </div>
                        </div>

                        <!-- Widescreen Video / PDF Reader Stage -->
                        <div v-if="activeLesson" class="space-y-4">
                            <!-- Uploaded Video Player -->
                            <div
                                v-if="getLessonVideoSource(activeLesson)"
                                class="rounded-2xl overflow-hidden bg-slate-950 shadow-lg border border-slate-800 w-full"
                            >
                                <div class="aspect-video w-full bg-black">
                                    <video
                                        :key="getLessonVideoSource(activeLesson)"
                                        :src="getLessonVideoSource(activeLesson)"
                                        :type="activeLesson.video_mime_type || undefined"
                                        controls
                                        preload="metadata"
                                        controlsList="nodownload"
                                        class="w-full h-full object-contain"
                                    >
                                        Your browser does not support video playback for this file format.
                                    </video>
                                </div>
                                <div class="bg-slate-900 px-4 py-2.5 flex items-center justify-between text-[11px] text-slate-300 border-t border-slate-800">
                                    <span class="truncate font-medium">
                                        <i class="fa-solid fa-film text-[#58C8F4] mr-1.5"></i>
                                        {{ activeLesson.title }}
                                    </span>
                                    <span v-if="activeLesson.video_size" class="text-slate-400 shrink-0 ml-3">
                                        {{ formatFileSize(activeLesson.video_size) }}
                                    </span>
                                </div>
                            </div>

                            <!-- Legacy Embedded Video URL Fallback -->
                            <div
                                v-else-if="activeLesson.video_url"
                                class="rounded-2xl overflow-hidden bg-slate-950 shadow-lg border border-slate-800 aspect-video w-full"
                            >
                                <iframe
                                    :src="getLegacyEmbedUrl(activeLesson.video_url)"
                                    class="w-full h-full"
                                    frameborder="0"
                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                    allowfullscreen
                                ></iframe>
                            </div>

                            <!-- PDF Viewer -->
                            <div v-if="activeLesson.pdf_path" class="rounded-2xl overflow-hidden bg-white shadow-lg border border-slate-200">
                                <div class="bg-slate-900 px-4 py-3 flex items-center justify-between text-white text-xs">
                                    <div class="flex items-center gap-2">
                                        <i class="fa-solid fa-file-pdf text-red-400 text-sm"></i>
                                        <span class="font-semibold truncate">Reading Material: {{ activeLesson.title }}</span>
                                    </div>
                                    <a
                                        :href="`/storage/${activeLesson.pdf_path}`"
                                        target="_blank"
                                        class="px-3 py-1.5 rounded-xl bg-[#0E84D8] hover:bg-[#1FA8F0] text-white font-bold transition flex items-center gap-1.5 shadow-2xs"
                                    >
                                        <i class="fa-solid fa-download text-[10px]"></i>
                                        <span>Download PDF</span>
                                    </a>
                                </div>
                                <div class="h-[650px] w-full bg-slate-100">
                                    <iframe
                                        :src="`/storage/${activeLesson.pdf_path}#view=FitH`"
                                        class="w-full h-full border-0"
                                        type="application/pdf"
                                    >
                                        <div class="p-8 text-center space-y-3">
                                            <p class="text-xs text-slate-600">Your browser does not support embedded PDFs.</p>
                                            <a :href="`/storage/${activeLesson.pdf_path}`" target="_blank" class="text-[#0E84D8] font-bold underline text-xs">
                                                Click here to download and read the PDF.
                                            </a>
                                        </div>
                                    </iframe>
                                </div>
                            </div>

                            <!-- Reading-only placeholder -->
                            <div v-if="!hasLessonVideo(activeLesson) && !activeLesson.pdf_path" class="rounded-2xl overflow-hidden bg-gradient-to-br from-[#0E84D8]/95 to-[#1FA8F0]/90 text-white p-10 text-center shadow-lg aspect-video flex flex-col items-center justify-center">
                                <div class="w-14 h-14 rounded-2xl bg-white/15 backdrop-blur-xs flex items-center justify-center mb-3">
                                    <i class="fa-solid fa-book-open text-2xl"></i>
                                </div>
                                <h3 class="text-base font-bold">{{ activeLesson.title }}</h3>
                                <p class="text-xs text-white/85 mt-1 max-w-md">
                                    This is a reading & comprehension module. Review the lesson notes and complete any attached knowledge checks below.
                                </p>
                            </div>
                        </div>

                        <!-- Empty Course State -->
                        <div v-else class="bg-white rounded-2xl border border-slate-200 p-10 text-center space-y-2">
                            <div class="w-12 h-12 rounded-2xl bg-[#0E84D8]/10 text-[#0E84D8] flex items-center justify-center mx-auto">
                                <i class="fa-solid fa-layer-group text-lg"></i>
                            </div>
                            <h3 class="text-sm font-bold text-slate-800">No Lessons Added Yet</h3>
                            <p class="text-xs text-slate-500 max-w-md mx-auto">
                                Use the Course Contents panel on the right to create chapters and upload video lessons for this course.
                            </p>
                        </div>

                        <!-- Tabbed Content Section -->
                        <div v-if="activeLesson" class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden">
                            <div class="border-b border-slate-200 px-4 sm:px-6 flex items-center gap-6 overflow-x-auto">
                                <button
                                    @click="activeTab = 'overview'"
                                    :class="[
                                        'py-3.5 text-xs font-bold border-b-2 transition whitespace-nowrap flex items-center gap-2 cursor-pointer',
                                        activeTab === 'overview'
                                            ? 'border-[#0E84D8] text-[#0E84D8]'
                                            : 'border-transparent text-slate-500 hover:text-slate-800'
                                    ]"
                                >
                                    <i class="fa-solid fa-circle-info"></i>
                                    <span>Overview</span>
                                </button>

                                <button
                                    v-if="activeLesson.quiz"
                                    @click="activeTab = 'quiz'"
                                    :class="[
                                        'py-3.5 text-xs font-bold border-b-2 transition whitespace-nowrap flex items-center gap-2 cursor-pointer',
                                        activeTab === 'quiz'
                                            ? 'border-[#0E84D8] text-[#0E84D8]'
                                            : 'border-transparent text-slate-500 hover:text-slate-800'
                                    ]"
                                >
                                    <i class="fa-solid fa-clipboard-check"></i>
                                    <span>Knowledge Check</span>
                                    <span class="px-1.5 py-0.5 rounded-full text-[10px] bg-emerald-100 text-emerald-700 font-bold">Quiz</span>
                                </button>

                                <button
                                    @click="activeTab = 'discussion'"
                                    :class="[
                                        'py-3.5 text-xs font-bold border-b-2 transition whitespace-nowrap flex items-center gap-2 cursor-pointer',
                                        activeTab === 'discussion'
                                            ? 'border-[#0E84D8] text-[#0E84D8]'
                                            : 'border-transparent text-slate-500 hover:text-slate-800'
                                    ]"
                                >
                                    <i class="fa-solid fa-comments"></i>
                                    <span>Q&A & Discussion</span>
                                    <span class="px-1.5 py-0.5 rounded-full text-[10px] bg-[#F3F5F7] text-slate-600 font-bold">
                                        {{ activeLesson.comments?.length || 0 }}
                                    </span>
                                </button>
                            </div>

                            <!-- TAB 1: Overview -->
                            <div v-if="activeTab === 'overview'" class="p-5 sm:p-6 space-y-5">
                                <div>
                                    <h4 class="text-xs font-bold uppercase tracking-wider text-[#0E84D8] mb-2">About This Lesson</h4>
                                    <p v-if="activeLesson.description" class="text-xs sm:text-sm text-slate-700 whitespace-pre-line leading-relaxed">
                                        {{ activeLesson.description }}
                                    </p>
                                    <p v-else class="text-xs text-slate-400 italic">
                                        No written summary provided for this lesson.
                                    </p>
                                </div>

                                <div v-if="activeCourse.description" class="pt-4 border-t border-slate-100">
                                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-1.5">Course Description</h4>
                                    <p class="text-xs text-slate-600 leading-relaxed">{{ activeCourse.description }}</p>
                                </div>

                                <div
                                    v-if="activeLesson.quiz"
                                    class="p-4 rounded-xl bg-gradient-to-r from-[#0E84D8]/10 via-[#1FA8F0]/10 to-[#58C8F4]/10 border border-[#58C8F4]/40 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
                                >
                                    <div class="flex items-center gap-3">
                                        <div class="w-9 h-9 rounded-xl bg-[#0E84D8] text-white flex items-center justify-center shrink-0">
                                            <i class="fa-solid fa-award text-sm"></i>
                                        </div>
                                        <div>
                                            <p class="text-xs font-bold text-slate-900">{{ activeLesson.quiz.title }}</p>
                                            <p class="text-[11px] text-slate-600">Passing Score: {{ activeLesson.quiz.passing_score }}% • {{ activeLesson.quiz.questions.length }} Questions</p>
                                        </div>
                                    </div>
                                    <button
                                        @click="activeTab = 'quiz'"
                                        class="px-4 py-2 rounded-xl bg-[#0E84D8] hover:bg-[#1FA8F0] text-white text-xs font-bold transition shadow-2xs cursor-pointer self-start sm:self-center"
                                    >
                                        Start Quiz
                                    </button>
                                </div>
                            </div>

                            <!-- TAB 2: Knowledge Check / Quiz -->
                            <div v-if="activeTab === 'quiz' && activeLesson.quiz" class="p-5 sm:p-6 space-y-5">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-slate-100">
                                    <div>
                                        <h4 class="text-sm font-bold text-slate-900">{{ activeLesson.quiz.title }}</h4>
                                        <p class="text-xs text-slate-500">Select the best answer for each question below.</p>
                                    </div>
                                    <span class="px-3 py-1 rounded-full bg-[#0E84D8]/10 text-[#0E84D8] text-xs font-bold self-start">
                                        Passing Score: {{ activeLesson.quiz.passing_score }}%
                                    </span>
                                </div>

                                <div class="space-y-4">
                                    <div
                                        v-for="(q, qIndex) in activeLesson.quiz.questions"
                                        :key="q.id"
                                        class="p-4 rounded-xl bg-[#F3F5F7]/80 border border-slate-200/80 space-y-2.5"
                                    >
                                        <p class="text-xs font-bold text-slate-900">
                                            <span class="text-[#0E84D8] mr-1.5">{{ qIndex + 1 }}.</span>{{ q.question }}
                                        </p>
                                        <div class="space-y-1.5">
                                            <label
                                                v-for="(opt, idx) in q.options"
                                                :key="idx"
                                                :class="[
                                                    'flex items-center gap-3 p-2.5 rounded-xl border text-xs cursor-pointer transition',
                                                    userAnswers[q.id] === idx
                                                        ? 'bg-white border-[#0E84D8] text-[#0E84D8] font-semibold shadow-2xs'
                                                        : 'bg-white/70 border-slate-200/70 text-slate-700 hover:bg-white hover:border-[#58C8F4]'
                                                ]"
                                            >
                                                <input
                                                    type="radio"
                                                    :name="'q-' + q.id"
                                                    :value="idx"
                                                    v-model="userAnswers[q.id]"
                                                    class="text-[#0E84D8] focus:ring-[#0E84D8]"
                                                />
                                                <span>{{ opt }}</span>
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pt-2">
                                    <button
                                        @click="submitQuizAnswers(activeLesson.quiz!.id)"
                                        class="px-5 py-2.5 rounded-xl bg-[#0E84D8] hover:bg-[#1FA8F0] text-white text-xs font-bold shadow-sm transition cursor-pointer self-start"
                                    >
                                        Submit Answers
                                    </button>

                                    <div
                                        v-if="quizResult"
                                        :class="[
                                            'px-4 py-2.5 rounded-xl text-xs font-bold flex items-center gap-2',
                                            quizResult.passed
                                                ? 'bg-emerald-50 text-emerald-800 border border-emerald-200'
                                                : 'bg-red-50 text-red-800 border border-red-200'
                                        ]"
                                    >
                                        <i :class="quizResult.passed ? 'fa-solid fa-circle-check text-emerald-600' : 'fa-solid fa-circle-xmark text-red-600'"></i>
                                        <span>
                                            Score: {{ quizResult.score }}% — {{ quizResult.passed ? 'Passed! Great job.' : 'Not quite. Review the lesson and retry.' }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- TAB 3: Q&A & Discussion -->
                            <div v-if="activeTab === 'discussion'" class="p-5 sm:p-6 space-y-5">
                                <form @submit.prevent="postComment(activeLesson.id)" class="flex gap-2.5">
                                    <input
                                        v-model="commentForm.comment"
                                        placeholder="Ask a question or share a clinical tip with the team..."
                                        class="flex-1 rounded-xl border border-slate-200 bg-[#F3F5F7] px-4 py-2.5 text-xs text-slate-800 focus:bg-white focus:border-[#0E84D8] focus:ring-2 focus:ring-[#0E84D8]/15 outline-none transition"
                                        required
                                    />
                                    <button
                                        type="submit"
                                        class="px-5 py-2.5 rounded-xl bg-[#0E84D8] hover:bg-[#1FA8F0] text-white text-xs font-bold transition shadow-2xs shrink-0 cursor-pointer"
                                    >
                                        Post
                                    </button>
                                </form>

                                <div class="space-y-3 max-h-80 overflow-y-auto pr-1">
                                    <div
                                        v-for="c in activeLesson.comments"
                                        :key="c.id"
                                        class="p-3.5 rounded-xl bg-[#F3F5F7]/80 border border-slate-200/70 flex items-start justify-between gap-3"
                                    >
                                        <div class="flex items-start gap-3">
                                            <div class="w-7 h-7 rounded-full bg-[#0E84D8]/15 text-[#0E84D8] font-bold text-xs flex items-center justify-center shrink-0 mt-0.5">
                                                {{ (c.user?.name || 'U').charAt(0).toUpperCase() }}
                                            </div>
                                            <div>
                                                <div class="flex items-center gap-2">
                                                    <span class="text-xs font-bold text-slate-900">{{ c.user?.name || 'Team Member' }}</span>
                                                    <span class="text-[10px] text-slate-400">{{ new Date(c.created_at).toLocaleDateString() }}</span>
                                                </div>
                                                <p class="text-xs text-slate-700 mt-1 leading-relaxed">{{ c.comment }}</p>
                                            </div>
                                        </div>

                                        <button
                                            v-if="isAdminOrSuperAdmin || c.user_id === auth?.user?.id"
                                            @click="deleteComment(c.id)"
                                            class="text-slate-400 hover:text-red-600 text-xs p-1 transition cursor-pointer"
                                            title="Delete Comment"
                                        >
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </div>

                                    <div v-if="!activeLesson.comments || activeLesson.comments.length === 0" class="text-center py-6 text-xs text-slate-400">
                                        No questions or comments yet. Start the conversation above!
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- RIGHT COLUMN: Sticky Course Contents Sidebar -->
                    <aside v-if="isSidebarOpen" class="lg:col-span-4 bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden lg:sticky lg:top-20">
                        <div class="p-4 border-b border-slate-200 bg-gradient-to-r from-[#0E84D8] to-[#1FA8F0] text-white flex items-center justify-between">
                            <div>
                                <h3 class="text-xs font-bold uppercase tracking-wider">Course Contents</h3>
                                <p class="text-[11px] text-white/85 mt-0.5">
                                    {{ activeCourse.chapters?.length || 0 }} Chapters • {{ allLessonsFlat.length }} Lessons
                                </p>
                            </div>
                            <button
                                @click="isSidebarOpen = false"
                                class="w-7 h-7 rounded-lg bg-white/15 hover:bg-white/25 flex items-center justify-center text-xs transition lg:hidden cursor-pointer"
                            >
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>

                        <form
                            v-if="isAdminOrSuperAdmin"
                            @submit.prevent="addChapter(activeCourse.id)"
                            class="p-3 bg-[#F3F5F7] border-b border-slate-200 flex gap-2"
                        >
                            <input
                                v-model="chapterForm.title"
                                placeholder="New chapter title..."
                                class="flex-1 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-[#0E84D8] outline-none"
                                required
                            />
                            <button
                                type="submit"
                                class="px-3 py-1.5 rounded-xl bg-[#0E84D8] hover:bg-[#1FA8F0] text-white text-xs font-semibold transition shrink-0 cursor-pointer"
                            >
                                + Chapter
                            </button>
                        </form>

                        <div class="divide-y divide-slate-100 max-h-[calc(100vh-14rem)] overflow-y-auto">
                            <div v-for="(chapter, chIdx) in activeCourse.chapters" :key="chapter.id" class="bg-white">

                                <div
                                    @click="toggleChapterCollapse(chapter.id)"
                                    :class="[
                                        'px-4 py-3 cursor-pointer flex items-center justify-between gap-2 transition',
                                        isChapterSearchMatch(chapter.title)
                                            ? 'bg-amber-50/90 hover:bg-amber-100/80'
                                            : 'bg-[#F3F5F7]/70 hover:bg-[#F3F5F7]'
                                    ]"
                                >
                                    <template v-if="editingChapterId === chapter.id">
                                        <div @click.stop class="flex items-center gap-1.5 flex-1">
                                            <input
                                                v-model="chapterEditForm.title"
                                                class="flex-1 rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs focus:border-[#0E84D8] outline-none"
                                            />
                                            <button @click="updateChapter(chapter.id)" class="px-2.5 py-1 rounded-lg bg-[#0E84D8] text-white text-[11px] font-bold cursor-pointer">
                                                Save
                                            </button>
                                            <button @click="editingChapterId = null" class="px-2.5 py-1 text-slate-500 text-[11px] cursor-pointer">
                                                Cancel
                                            </button>
                                        </div>
                                    </template>
                                    <template v-else>
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <i
                                                :class="[
                                                    'fa-solid fa-chevron-down text-[10px] text-slate-400 transition-transform',
                                                    collapsedChapters[chapter.id] ? '-rotate-90' : ''
                                                ]"
                                            ></i>
                                            <div class="truncate">
                                                <div class="flex items-center gap-1.5">
                                                    <span class="text-[10px] font-bold uppercase tracking-wider text-[#0E84D8]">
                                                        Chapter {{ chIdx + 1 }}
                                                    </span>
                                                    <span
                                                        v-if="isChapterSearchMatch(chapter.title)"
                                                        class="px-1.5 py-0.2 rounded bg-amber-200/80 text-amber-900 text-[9px] font-bold"
                                                    >
                                                        Match
                                                    </span>
                                                </div>
                                                <h4 class="text-xs font-bold text-slate-800 truncate">{{ chapter.title }}</h4>
                                            </div>
                                        </div>

                                        <div v-if="isAdminOrSuperAdmin" @click.stop class="flex items-center gap-1 shrink-0">
                                            <button
                                                @click="openAddLesson(chapter.id)"
                                                class="w-6 h-6 rounded-lg hover:bg-[#0E84D8]/10 text-[#0E84D8] flex items-center justify-center text-[11px] transition cursor-pointer"
                                                title="Add Lesson to Chapter"
                                            >
                                                <i class="fa-solid fa-plus"></i>
                                            </button>
                                            <button
                                                @click="startEditChapter(chapter)"
                                                class="w-6 h-6 rounded-lg hover:bg-slate-200 text-slate-500 hover:text-[#0E84D8] flex items-center justify-center text-[10px] transition cursor-pointer"
                                                title="Edit Chapter"
                                            >
                                                <i class="fa-solid fa-pen"></i>
                                            </button>
                                            <button
                                                @click="deleteChapter(chapter.id)"
                                                class="w-6 h-6 rounded-lg hover:bg-red-50 text-slate-500 hover:text-red-600 flex items-center justify-center text-[10px] transition cursor-pointer"
                                                title="Delete Chapter"
                                            >
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </div>
                                    </template>
                                </div>

                                <div v-show="!collapsedChapters[chapter.id]" class="divide-y divide-slate-100">
                                    <!-- Add Lesson Form (Direct Video Upload) -->
                                    <form
                                        v-if="isAdminOrSuperAdmin && addingLessonToChapterId === chapter.id"
                                        @submit.prevent="addLesson(chapter.id)"
                                        class="p-3.5 bg-[#0E84D8]/5 border-b border-[#58C8F4]/30 space-y-2.5"
                                    >
                                        <p class="text-[11px] font-bold text-[#0E84D8]">Add Lesson to "{{ chapter.title }}"</p>
                                        <input
                                            v-model="lessonForm.title"
                                            placeholder="Lesson Title *"
                                            class="w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-[#0E84D8] outline-none"
                                            required
                                        />

                                        <div>
                                            <label class="block text-[10px] font-bold text-slate-600 mb-1">
                                                Upload Video File (Optional — MP4, MOV, MKV, WEBM, AVI, M4V, etc.)
                                            </label>
                                            <input
                                                type="file"
                                                :accept="ACCEPTED_VIDEO_EXTENSIONS"
                                                @change="(e) => handleLessonVideoChange(e, lessonForm)"
                                                class="w-full text-xs text-slate-500 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-[11px] file:font-bold file:bg-[#0E84D8]/10 file:text-[#0E84D8] hover:file:bg-[#0E84D8]/20 cursor-pointer"
                                            />
                                            <p v-if="lessonForm.video_file" class="text-[10px] text-slate-600 mt-1 truncate">
                                                Selected: <strong class="text-slate-800">{{ lessonForm.video_file.name }}</strong>
                                                ({{ formatFileSize(lessonForm.video_file.size) }})
                                            </p>
                                            <p v-if="lessonForm.errors.video_file" class="text-[10px] text-red-600 mt-1">
                                                {{ lessonForm.errors.video_file }}
                                            </p>
                                        </div>

                                        <div>
                                            <label class="block text-[10px] font-bold text-slate-600 mb-1">Upload PDF File (Optional)</label>
                                            <input
                                                type="file"
                                                accept="application/pdf"
                                                @change="(e) => handleLessonPdfChange(e, lessonForm)"
                                                class="w-full text-xs text-slate-500 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-[11px] file:font-bold file:bg-[#0E84D8]/10 file:text-[#0E84D8] hover:file:bg-[#0E84D8]/20 cursor-pointer"
                                            />
                                            <p v-if="lessonForm.errors.pdf_file" class="text-[10px] text-red-600 mt-1">
                                                {{ lessonForm.errors.pdf_file }}
                                            </p>
                                        </div>

                                        <textarea
                                            v-model="lessonForm.description"
                                            placeholder="Lesson notes / description..."
                                            rows="2"
                                            class="w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-[#0E84D8] outline-none"
                                        ></textarea>

                                        <div v-if="lessonForm.progress" class="space-y-1">
                                            <div class="flex justify-between text-[10px] font-semibold text-[#0E84D8]">
                                                <span>Uploading file...</span>
                                                <span>{{ lessonForm.progress.percentage }}%</span>
                                            </div>
                                            <div class="w-full h-1.5 bg-slate-200 rounded-full overflow-hidden">
                                                <div
                                                    class="h-full bg-[#0E84D8] transition-all duration-150"
                                                    :style="{ width: `${lessonForm.progress.percentage}%` }"
                                                ></div>
                                            </div>
                                        </div>

                                        <div class="flex justify-end gap-2">
                                            <button
                                                type="button"
                                                @click="addingLessonToChapterId = null"
                                                :disabled="lessonForm.processing"
                                                class="px-3 py-1 rounded-lg text-xs text-slate-500 hover:bg-slate-200/70 cursor-pointer disabled:opacity-50"
                                            >
                                                Cancel
                                            </button>
                                            <button
                                                type="submit"
                                                :disabled="lessonForm.processing"
                                                class="px-3 py-1 rounded-lg bg-[#0E84D8] hover:bg-[#1FA8F0] text-white text-xs font-bold cursor-pointer disabled:opacity-50"
                                            >
                                                {{ lessonForm.processing ? 'Uploading...' : 'Save Lesson' }}
                                            </button>
                                        </div>
                                    </form>

                                    <div
                                        v-for="lesson in chapter.lessons"
                                        :key="lesson.id"
                                        @click="selectLesson(lesson)"
                                        :class="[
                                            'px-4 py-3 flex items-center justify-between gap-2.5 cursor-pointer transition border-l-4 group',
                                            activeLesson?.id === lesson.id
                                                ? 'bg-[#0E84D8]/8 border-l-[#0E84D8]'
                                                : isLessonSearchMatch(lesson)
                                                    ? 'bg-amber-50/60 border-l-amber-400 hover:bg-amber-50'
                                                    : 'bg-white border-l-transparent hover:bg-[#F3F5F7]/80'
                                        ]"
                                    >
                                        <div class="flex items-center gap-3 min-w-0">
                                            <div
                                                :class="[
                                                    'w-6 h-6 rounded-full flex items-center justify-center text-[11px] shrink-0 transition',
                                                    activeLesson?.id === lesson.id
                                                        ? 'bg-[#0E84D8] text-white shadow-2xs'
                                                        : 'bg-slate-100 text-slate-400 group-hover:text-[#0E84D8]'
                                                ]"
                                            >
                                                <i :class="lesson.pdf_path ? 'fa-solid fa-file-pdf text-[10px] text-red-500' : (hasLessonVideo(lesson) ? 'fa-solid fa-play text-[9px] ml-0.5' : 'fa-solid fa-file-lines text-[10px]')"></i>
                                            </div>
                                            <div class="min-w-0">
                                                <p
                                                    :class="[
                                                        'text-xs truncate',
                                                        activeLesson?.id === lesson.id ? 'font-bold text-[#0E84D8]' : 'font-medium text-slate-700'
                                                    ]"
                                                >
                                                    {{ lesson.title }}
                                                </p>
                                                <div class="flex items-center gap-2 mt-0.5 flex-wrap">
                                                    <span class="text-[10px] text-slate-400">
                                                        {{ lesson.pdf_path ? 'PDF Reading' : (hasLessonVideo(lesson) ? 'Video Lesson' : 'Reading Module') }}
                                                    </span>
                                                    <span v-if="lesson.video_size" class="text-[9px] text-slate-400">
                                                        · {{ formatFileSize(lesson.video_size) }}
                                                    </span>
                                                    <span
                                                        v-if="lesson.quiz"
                                                        class="px-1.5 py-0.2 rounded bg-emerald-100 text-emerald-700 text-[9px] font-bold"
                                                    >
                                                        Quiz
                                                    </span>
                                                    <span
                                                        v-if="isLessonSearchMatch(lesson)"
                                                        class="px-1.5 py-0.2 rounded bg-amber-200/80 text-amber-900 text-[9px] font-bold"
                                                    >
                                                        Match
                                                    </span>
                                                </div>
                                            </div>
                                        </div>

                                        <div v-if="isAdminOrSuperAdmin" @click.stop class="flex items-center gap-1 opacity-0 group-hover:opacity-100 transition shrink-0">
                                            <button
                                                @click="openEditLesson(lesson, chapter.id)"
                                                class="w-6 h-6 rounded-lg hover:bg-slate-200 text-slate-500 hover:text-[#0E84D8] flex items-center justify-center text-[10px] cursor-pointer"
                                                title="Edit Lesson"
                                            >
                                                <i class="fa-solid fa-pen"></i>
                                            </button>
                                            <button
                                                @click="deleteLesson(lesson.id)"
                                                class="w-6 h-6 rounded-lg hover:bg-red-50 text-slate-500 hover:text-red-600 flex items-center justify-center text-[10px] cursor-pointer"
                                                title="Delete Lesson"
                                            >
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </div>
                                    </div>

                                    <div v-if="!chapter.lessons || chapter.lessons.length === 0" class="px-4 py-3 text-[11px] text-slate-400 italic">
                                        No lessons in this chapter yet.
                                    </div>
                                </div>
                            </div>

                            <div v-if="!activeCourse.chapters || activeCourse.chapters.length === 0" class="p-6 text-center text-xs text-slate-400">
                                No chapters created for this course yet.
                            </div>
                        </div>
                    </aside>

                </section>
            </div>
        </div>

        <!-- Add Course Modal -->
        <div v-if="showCourseModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4 font-['Montserrat',sans-serif]">
            <div class="w-full max-w-md bg-white rounded-2xl p-6 shadow-2xl space-y-4 border border-slate-200">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-base font-bold text-[#0E84D8]">Create New Course</h3>
                    <button @click="showCourseModal = false" class="text-slate-400 hover:text-slate-600 text-sm cursor-pointer">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
                <form @submit.prevent="submitCourse" class="space-y-3.5">
                    <div>
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Course Title *</label>
                        <input
                            v-model="courseForm.title"
                            placeholder="e.g., Orthodontic Front Desk Excellence"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-xs focus:border-[#0E84D8] focus:ring-2 focus:ring-[#0E84D8]/15 outline-none"
                            required
                        />
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Cover Image URL (Optional)</label>
                        <input
                            v-model="courseForm.cover_image"
                            placeholder="https://..."
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-xs focus:border-[#0E84D8] focus:ring-2 focus:ring-[#0E84D8]/15 outline-none"
                        />
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Description</label>
                        <textarea
                            v-model="courseForm.description"
                            placeholder="Brief summary of skills covered in this course..."
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-xs focus:border-[#0E84D8] focus:ring-2 focus:ring-[#0E84D8]/15 outline-none"
                            rows="3"
                        ></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button
                            @click="showCourseModal = false"
                            type="button"
                            class="rounded-xl px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 transition cursor-pointer"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            class="rounded-xl bg-[#0E84D8] px-5 py-2 text-xs font-bold text-white hover:bg-[#1FA8F0] transition shadow-sm cursor-pointer"
                        >
                            Create Course
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Edit Lesson Modal -->
        <div v-if="showEditLessonModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4 font-['Montserrat',sans-serif]">
            <div class="w-full max-w-lg bg-white rounded-2xl p-6 shadow-2xl space-y-4 border border-slate-200">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-base font-bold text-[#0E84D8]">Edit Lesson</h3>
                    <button @click="showEditLessonModal = false" class="text-slate-400 hover:text-slate-600 text-sm cursor-pointer">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
                <form @submit.prevent="updateLesson" class="space-y-3.5">
                    <div>
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Lesson Title *</label>
                        <input
                            v-model="lessonEditForm.title"
                            placeholder="Lesson Title"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-xs focus:border-[#0E84D8] focus:ring-2 focus:ring-[#0E84D8]/15 outline-none"
                            required
                        />
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">
                            Replace Video File (MP4, MOV, MKV, WEBM, AVI, M4V, etc.)
                        </label>
                        <input
                            type="file"
                            :accept="ACCEPTED_VIDEO_EXTENSIONS"
                            @change="(e) => handleLessonVideoChange(e, lessonEditForm)"
                            class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-[#0E84D8]/10 file:text-[#0E84D8] hover:file:bg-[#0E84D8]/20 cursor-pointer"
                        />
                        <p v-if="lessonEditForm.video_file" class="text-[10px] text-slate-600 mt-1">
                            New file: <strong>{{ lessonEditForm.video_file.name }}</strong> ({{ formatFileSize(lessonEditForm.video_file.size) }})
                        </p>
                        <div v-else-if="activeLesson?.video_path" class="flex items-center justify-between mt-1.5 text-[10px] text-slate-500">
                            <span>
                                Current video uploaded
                                <span v-if="activeLesson.video_size">({{ formatFileSize(activeLesson.video_size) }})</span>
                            </span>
                            <label class="inline-flex items-center gap-1 text-red-600 font-semibold cursor-pointer">
                                <input type="checkbox" v-model="lessonEditForm.remove_video" class="rounded text-red-600" />
                                <span>Remove video</span>
                            </label>
                        </div>
                        <p v-if="lessonEditForm.errors.video_file" class="text-[10px] text-red-600 mt-1">
                            {{ lessonEditForm.errors.video_file }}
                        </p>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Upload PDF Document (Optional)</label>
                        <input
                            type="file"
                            accept="application/pdf"
                            @change="(e) => handleLessonPdfChange(e, lessonEditForm)"
                            class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-[#0E84D8]/10 file:text-[#0E84D8] hover:file:bg-[#0E84D8]/20 cursor-pointer"
                        />
                        <p v-if="activeLesson?.pdf_path" class="text-[10px] text-slate-400 mt-1">
                            Current PDF: <a :href="`/storage/${activeLesson.pdf_path}`" target="_blank" class="text-[#0E84D8] underline font-semibold">View existing PDF</a>
                        </p>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Lesson Description</label>
                        <textarea
                            v-model="lessonEditForm.description"
                            placeholder="Lesson notes and instructions..."
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-xs focus:border-[#0E84D8] focus:ring-2 focus:ring-[#0E84D8]/15 outline-none"
                            rows="4"
                        ></textarea>
                    </div>

                    <div v-if="lessonEditForm.progress" class="space-y-1">
                        <div class="flex justify-between text-[10px] font-semibold text-[#0E84D8]">
                            <span>Uploading changes...</span>
                            <span>{{ lessonEditForm.progress.percentage }}%</span>
                        </div>
                        <div class="w-full h-1.5 bg-slate-200 rounded-full overflow-hidden">
                            <div
                                class="h-full bg-[#0E84D8] transition-all duration-150"
                                :style="{ width: `${lessonEditForm.progress.percentage}%` }"
                            ></div>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button
                            @click="showEditLessonModal = false"
                            type="button"
                            :disabled="lessonEditForm.processing"
                            class="rounded-xl px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 transition cursor-pointer disabled:opacity-50"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="lessonEditForm.processing"
                            class="rounded-xl bg-[#0E84D8] px-5 py-2 text-xs font-bold text-white hover:bg-[#1FA8F0] transition shadow-sm cursor-pointer disabled:opacity-50"
                        >
                            {{ lessonEditForm.processing ? 'Saving...' : 'Save Changes' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AdminLayout>
</template>