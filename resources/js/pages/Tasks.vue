
<script setup lang="ts">
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import {
    ListTodo,
    Plus,
    CalendarDays,
    X,
    Pencil,
    Trash2,
    CheckCircle2,
} from '@lucide/vue';

type Task = {
    id: number;
    title: string;
    description: string | null;
    status: string;
    priority: string;
    due_date: string | null;
    created_at: string;
};

const props = defineProps<{
    tasks: Task[];
}>();

// Notifikasi dari Laravel
const page = usePage();

watch(
    () => (page.props as any).flash?.success,
    (message) => {
        if (message) {
            toast.success(message);
        }
    },
    { immediate: true }
);

// Pencarian dan filter
const searchQuery = ref('');
const statusFilter = ref('all');
const priorityFilter = ref('all');

const filteredTasks = computed(() => {
    const keyword = searchQuery.value.toLowerCase().trim();

    return props.tasks
        .filter((task) => {
            const matchesSearch = task.title.toLowerCase().includes(keyword);

            const matchesStatus =
                statusFilter.value === 'all' ||
                task.status === statusFilter.value;

            const matchesPriority =
                priorityFilter.value === 'all' ||
                task.priority === priorityFilter.value;

            return matchesSearch && matchesStatus && matchesPriority;
        })
        .sort((a, b) => {
            // Tugas selesai selalu diletakkan paling bawah
            if (a.status === 'completed' && b.status !== 'completed') return 1;
            if (a.status !== 'completed' && b.status === 'completed') return -1;

            // Tugas dengan deadline didahulukan daripada tanpa deadline
            if (!a.due_date && b.due_date) return 1;
            if (a.due_date && !b.due_date) return -1;

            // Urutkan deadline terdekat terlebih dahulu
            if (a.due_date && b.due_date) {
                const dateCompare = a.due_date.localeCompare(b.due_date);
                if (dateCompare !== 0) return dateCompare;
            }

            // Jika deadline sama, prioritas tinggi didahulukan
            const priorityOrder: Record<string, number> = {
                high: 1,
                medium: 2,
                low: 3,
            };

            return (priorityOrder[a.priority] ?? 99) -
                (priorityOrder[b.priority] ?? 99);
        });
});

// Reset pencarian dan semua filter
const resetFilters = () => {
    searchQuery.value = '';
    statusFilter.value = 'all';
    priorityFilter.value = 'all';
};

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Tasks',
                href: '/tasks',
            },
        ],
    },
});

const showForm = ref(false);
const editingTaskId = ref<number | null>(null);

const form = useForm({
    title: '',
    description: '',
    status: 'pending',
    priority: 'medium',
    due_date: '',
});

const openCreateForm = () => {
    editingTaskId.value = null;
    form.reset();
    form.clearErrors();
    showForm.value = true;
};

const openEditForm = (task: Task) => {
    editingTaskId.value = task.id;
    form.title = task.title;
    form.description = task.description ?? '';
    form.status = task.status;
    form.priority = task.priority;
    form.due_date = task.due_date ?? '';
    form.clearErrors();
    showForm.value = true;
};

const closeForm = () => {
    showForm.value = false;
    editingTaskId.value = null;
    form.reset();
    form.clearErrors();
};

const submit = () => {
    if (editingTaskId.value !== null) {
        form.put(`/tasks/${editingTaskId.value}`, {
            onSuccess: closeForm,
        });
        return;
    }

    form.post('/tasks', {
        onSuccess: closeForm,
    });
};
const quickComplete = (task: Task) => {
    if (task.status === 'completed') return;

    form.title = task.title;
    form.description = task.description ?? '';
    form.status = 'completed';
    form.priority = task.priority;
    form.due_date = task.due_date ?? '';

    form.put(`/tasks/${task.id}`, {
        onSuccess: () => {
            toast.success('Tugas berhasil diselesaikan!');
        },
    });
};
const deleteTask = (task: Task) => {
    const confirmed = window.confirm(
        `Yakin ingin menghapus tugas "${task.title}"?`
    );

    if (!confirmed) return;

    form.delete(`/tasks/${task.id}`);
};

const statusLabel = (status: string) => ({
    pending: 'Belum dikerjakan',
    in_progress: 'Sedang dikerjakan',
    completed: 'Selesai',
}[status] ?? status);

const priorityLabel = (priority: string) => ({
    low: 'Rendah',
    medium: 'Sedang',
    high: 'Tinggi',
}[priority] ?? priority);

const formatDate = (date: string | null) => {
    if (!date) return 'Tanpa tenggat';

    return new Intl.DateTimeFormat('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    }).format(new Date(date));
};
const deadlineLabel = (task: Task) => {
    if (task.status === 'completed' || !task.due_date) return null;

    const today = new Date();
    const todayString = [
        today.getFullYear(),
        String(today.getMonth() + 1).padStart(2, '0'),
        String(today.getDate()).padStart(2, '0'),
    ].join('-');

    const dueDate = task.due_date.slice(0, 10);

    if (dueDate < todayString) return 'Terlambat';
    if (dueDate === todayString) return 'Deadline hari ini';

    const nextWeek = new Date(today);
    nextWeek.setDate(nextWeek.getDate() + 7);

    const nextWeekString = [
        nextWeek.getFullYear(),
        String(nextWeek.getMonth() + 1).padStart(2, '0'),
        String(nextWeek.getDate()).padStart(2, '0'),
    ].join('-');

    if (dueDate <= nextWeekString) return 'Segera';

    return null;
};

const deadlineClass = (task: Task) => {
    const label = deadlineLabel(task);

    if (label === 'Terlambat') {
        return 'bg-red-500/10 text-red-600 dark:text-red-400';
    }

    if (label === 'Deadline hari ini') {
        return 'bg-orange-500/10 text-orange-600 dark:text-orange-400';
    }

    if (label === 'Segera') {
        return 'bg-amber-500/10 text-amber-600 dark:text-amber-400';
    }

    return '';
};
</script>

<template>
    <Head title="Tasks - TaskFlow" />

    <div class="flex flex-1 flex-col gap-7 p-4 md:p-7">
        <!-- Header -->
        <section class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <p class="text-sm font-medium text-primary">TASK MANAGEMENT</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight md:text-3xl">
                    Semua Tugas
                </h1>
                <p class="mt-2 text-sm text-muted-foreground">
                    Kelola dan pantau seluruh pekerjaanmu.
                </p>
            </div>

            <button
                type="button"
                @click="openCreateForm"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-primary px-4 py-2.5 text-sm font-semibold text-primary-foreground transition hover:opacity-90"
            >
                <Plus class="size-4" />
                Tambah Tugas
            </button>
        </section>

        <!-- Modal Tambah dan Edit Tugas -->
        <div
            v-if="showForm"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-sm"
            @click.self="closeForm"
        >
            <div class="w-full max-w-lg rounded-2xl border border-border bg-card p-6 shadow-xl">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-lg font-bold">
                            {{ editingTaskId ? 'Edit Tugas' : 'Tambah Tugas Baru' }}
                        </h2>
                        <p class="mt-1 text-sm text-muted-foreground">
                            Lengkapi informasi tugas di bawah ini.
                        </p>
                    </div>

                    <button
                        type="button"
                        @click="closeForm"
                        class="rounded-lg p-2 text-muted-foreground transition hover:bg-muted"
                    >
                        <X class="size-5" />
                    </button>
                </div>

                <form @submit.prevent="submit" class="mt-6 space-y-4">
                    <div>
                        <label class="mb-2 block text-sm font-medium">
                            Judul Tugas *
                        </label>
                        <input
                            v-model="form.title"
                            type="text"
                            placeholder="Contoh: Menyelesaikan laporan"
                            class="w-full rounded-xl border border-input bg-background px-4 py-3 text-sm outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/20"
                        />
                        <p v-if="form.errors.title" class="mt-1 text-xs text-red-500">
                            {{ form.errors.title }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium">
                            Deskripsi
                        </label>
                        <textarea
                            v-model="form.description"
                            rows="3"
                            placeholder="Tuliskan detail tugas..."
                            class="w-full resize-none rounded-xl border border-input bg-background px-4 py-3 text-sm outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/20"
                        ></textarea>
                        <p v-if="form.errors.description" class="mt-1 text-xs text-red-500">
                            {{ form.errors.description }}
                        </p>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-2 block text-sm font-medium">
                                Status
                            </label>
                            <select
                                v-model="form.status"
                                class="w-full rounded-xl border border-input bg-background px-3 py-3 text-sm outline-none focus:border-primary"
                            >
                                <option value="pending">Belum dikerjakan</option>
                                <option value="in_progress">Sedang dikerjakan</option>
                                <option value="completed">Selesai</option>
                            </select>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium">
                                Prioritas
                            </label>
                            <select
                                v-model="form.priority"
                                class="w-full rounded-xl border border-input bg-background px-3 py-3 text-sm outline-none focus:border-primary"
                            >
                                <option value="low">Rendah</option>
                                <option value="medium">Sedang</option>
                                <option value="high">Tinggi</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium">
                            Tenggat Waktu
                        </label>
                        <input
                            v-model="form.due_date"
                            type="date"
                            class="w-full rounded-xl border border-input bg-background px-4 py-3 text-sm outline-none focus:border-primary"
                        />
                        <p v-if="form.errors.due_date" class="mt-1 text-xs text-red-500">
                            {{ form.errors.due_date }}
                        </p>
                    </div>

                    <div class="flex justify-end gap-3 border-t border-border pt-4">
                        <button
                            type="button"
                            @click="closeForm"
                            class="rounded-xl border border-border px-4 py-2.5 text-sm font-medium transition hover:bg-muted"
                        >
                            Batal
                        </button>

                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="rounded-xl bg-primary px-5 py-2.5 text-sm font-semibold text-primary-foreground transition hover:opacity-90 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            {{ form.processing ? 'Menyimpan...' : editingTaskId ? 'Simpan Perubahan' : 'Simpan Tugas' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Pencarian dan Filter -->
        <div class="flex flex-col gap-3 sm:flex-row">
            <div class="relative flex-1">
                <input
                    v-model="searchQuery"
                    type="text"
                    placeholder="Cari tugas berdasarkan judul..."
                    class="w-full rounded-xl border border-border bg-background px-4 py-3 text-sm outline-none transition placeholder:text-muted-foreground focus:border-primary focus:ring-2 focus:ring-primary/20"
                />
            </div>

            <select
                v-model="statusFilter"
                class="rounded-xl border border-border bg-background px-4 py-3 text-sm outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/20 sm:w-56"
            >
                <option value="all">Semua Status</option>
                <option value="pending">Belum Dikerjakan</option>
                <option value="in_progress">Sedang Dikerjakan</option>
                <option value="completed">Selesai</option>
            </select>

            <select
                v-model="priorityFilter"
                class="rounded-xl border border-border bg-background px-4 py-3 text-sm outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/20 sm:w-48"
            >
                <option value="all">Semua Prioritas</option>
                <option value="low">Rendah</option>
                <option value="medium">Sedang</option>
                <option value="high">Tinggi</option>
            </select>

            <button
                type="button"
                @click="resetFilters"
                class="rounded-xl border border-border px-4 py-3 text-sm font-medium transition hover:bg-muted"
            >
                Reset Filter
            </button>
        </div>

        <!-- Daftar Tugas -->
        <section class="rounded-2xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border">
            <div>
                <h2 class="font-semibold">Daftar Tugas</h2>
                <p class="mt-1 text-sm text-muted-foreground">
                    Menampilkan {{ filteredTasks.length }} dari {{ tasks.length }} tugas
                </p>
            </div>

            <div v-if="filteredTasks.length" class="mt-5 divide-y divide-border">
                <article
                    v-for="task in filteredTasks"
                    :key="task.id"
                    class="flex flex-col gap-3 py-4 first:pt-0 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div class="flex min-w-0 items-start gap-3">
                        <div class="mt-0.5 flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
                            <ListTodo class="size-5" />
                        </div>

                        <div class="mt-2 flex flex-wrap items-center gap-2">
                            <p class="flex items-center gap-1 text-xs text-muted-foreground">
                                <CalendarDays class="size-3.5" />
                                {{ formatDate(task.due_date) }}
                            </p>

                            <span
                                v-if="deadlineLabel(task)"
                                class="rounded-full px-2 py-0.5 text-[11px] font-semibold"
                                :class="deadlineClass(task)"
                            >
                                {{ deadlineLabel(task) }}
                            </span>
                        </div>
                    </div>

                    <div class="flex shrink-0 flex-wrap items-center gap-2 pl-[52px] sm:pl-0">
                        <span
                            class="rounded-full px-2.5 py-1 text-xs font-medium"
                            :class="{
                                'bg-amber-500/10 text-amber-700 dark:text-amber-400': task.status === 'pending',
                                'bg-violet-500/10 text-violet-700 dark:text-violet-400': task.status === 'in_progress',
                                'bg-emerald-500/10 text-emerald-700 dark:text-emerald-400': task.status === 'completed',
                            }"
                        >
                            {{ statusLabel(task.status) }}
                        </span>

                        <button
                            v-if="task.status !== 'completed'"
                            type="button"
                            @click="quickComplete(task)"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 px-3 py-1.5 text-xs font-medium text-emerald-600 transition hover:bg-emerald-50 dark:border-emerald-900 dark:hover:bg-emerald-950"
                        >
                            <CheckCircle2 class="size-3.5" />
                            Selesaikan
                        </button>

                        <span class="rounded-full bg-muted px-2.5 py-1 text-xs text-muted-foreground">
                            Prioritas {{ priorityLabel(task.priority) }}
                        </span>

                        <button
                            type="button"
                            @click="openEditForm(task)"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-border px-3 py-1.5 text-xs font-medium transition hover:bg-muted"
                        >
                            <Pencil class="size-3.5" />
                            Edit
                        </button>

                        <button
                            type="button"
                            @click="deleteTask(task)"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-red-200 px-3 py-1.5 text-xs font-medium text-red-600 transition hover:bg-red-50 dark:border-red-900 dark:hover:bg-red-950"
                        >
                            <Trash2 class="size-3.5" />
                            Hapus
                        </button>
                    </div>
                </article>
            </div>

            <div v-else class="flex flex-col items-center py-14 text-center">
                <div class="flex size-14 items-center justify-center rounded-2xl bg-muted">
                    <ListTodo class="size-7 text-muted-foreground" />
                </div>

                <h3 class="mt-4 font-semibold">
                    {{ tasks.length === 0 ? 'Belum ada tugas' : 'Tugas tidak ditemukan' }}
                </h3>

                <p class="mt-1 text-sm text-muted-foreground">
                    {{
                        tasks.length === 0
                            ? 'Tugas yang ditambahkan akan muncul di sini.'
                            : 'Coba ubah kata kunci pencarian atau filter yang digunakan.'
                    }}
                </p>

                <button
                    v-if="tasks.length > 0"
                    type="button"
                    @click="resetFilters"
                    class="mt-4 rounded-xl border border-border px-4 py-2 text-sm font-medium transition hover:bg-muted"
                >
                    Reset Pencarian dan Filter
                </button>
            </div>
        </section>
    </div>
</template>
