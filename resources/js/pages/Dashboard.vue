
<script setup lang="ts">
import { computed } from 'vue';
import { Head } from '@inertiajs/vue3';
import {
    LayoutGrid,
    Clock3,
    CircleCheck,
    ListTodo,
    ArrowUpRight,
    CalendarDays,
    CheckCircle2,
    Activity,
} from '@lucide/vue';
import { dashboard } from '@/routes';

type Task = {
    id: number;
    title: string;
    description: string | null;
    status: string;
    priority: string;
    due_date: string | null;
    created_at: string;
};

type Stats = {
    total: number;
    pending: number;
    in_progress: number;
    completed: number;
    overdue: number;
    due_soon: number;
};

const props = defineProps<{
    stats: Stats; tasks: Task[]; priorityStats?: { high:number; medium:number; low:number }; subtaskStats?: { total:number; completed:number }; subtaskTasks?: any[]; weeklyActivity?: {label:string;date:string;count:number}[]; recentActivities?: any[]; projectOverview?: any[]; upcomingTasks?: Task[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
        ],
    },
});

const completionRate = computed(() => {
    if (!props.stats.total) return 0;
    return Math.round((props.stats.completed / props.stats.total) * 100);
});

const statCards = computed(() => [
    {
        label: 'Total Tugas',
        value: props.stats.total,
        icon: ListTodo,
        color: 'text-blue-600',
        background: 'bg-blue-500/10',
    },
    {
        label: 'Belum Dikerjakan',
        value: props.stats.pending,
        icon: Clock3,
        color: 'text-amber-600',
        background: 'bg-amber-500/10',
    },
    {
        label: 'Sedang Dikerjakan',
        value: props.stats.in_progress,
        icon: LayoutGrid,
        color: 'text-violet-600',
        background: 'bg-violet-500/10',
    },
    {
        label: 'Selesai',
        value: props.stats.completed,
        icon: CircleCheck,
        color: 'text-emerald-600',
        background: 'bg-emerald-500/10',
    },
    {
        label: 'Terlambat',
        value: props.stats.overdue,
        icon: CalendarDays,
        color: 'text-red-600',
        background: 'bg-red-500/10',
    },
    {
        label: 'Segera Jatuh Tempo',
        value: props.stats.due_soon,
        icon: CalendarDays,
        color: 'text-orange-600',
        background: 'bg-orange-500/10',
    },
]);

const statusLabel = (status: string) => {
    const labels: Record<string, string> = {
        pending: 'Belum dikerjakan',
        in_progress: 'Dikerjakan',
        completed: 'Selesai',
    };

    return labels[status] ?? status;
};

const priorityLabel = (priority: string) => {
    const labels: Record<string, string> = {
        low: 'Rendah',
        medium: 'Sedang',
        high: 'Tinggi',
    };

    return labels[priority] ?? priority;
};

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

    if (label === 'Terlambat') return 'bg-red-500/10 text-red-600 dark:text-red-400';
    if (label === 'Deadline hari ini') return 'bg-orange-500/10 text-orange-600 dark:text-orange-400';
    if (label === 'Segera') return 'bg-amber-500/10 text-amber-600 dark:text-amber-400';

    return '';
};
const upcoming = computed(() => props.upcomingTasks ?? props.tasks.filter(t => t.status !== 'completed' && t.due_date).sort((a,b) => (a.due_date||'').localeCompare(b.due_date||'')).slice(0,5));
const maxWeekly = computed(() => Math.max(1, ...(props.weeklyActivity ?? []).map(x => x.count)));
const subtaskPercent = computed(() => props.subtaskStats?.total ? Math.round(props.subtaskStats.completed * 100 / props.subtaskStats.total) : 0);
const activityLabel = (type:string) => ({task_created:'Tugas dibuat',task_completed:'Tugas diselesaikan',task_deleted:'Tugas dihapus',task_updated:'Tugas diperbarui',subtask_created:'Subtask ditambahkan',subtask_completed:'Subtask selesai',subtask_deleted:'Subtask dihapus',subtask_reopened:'Subtask dibuka kembali',subtask_updated:'Subtask diperbarui',project_created:'Proyek dibuat',project_updated:'Proyek diperbarui',project_deleted:'Proyek dihapus'} as Record<string,string>)[type] ?? type;
const upcomingCountdown = (date:string|null) => { if(!date)return 'Tanpa deadline'; const due=new Date(date+'T00:00:00');const today=new Date();today.setHours(0,0,0,0);const days=Math.ceil((due.getTime()-today.getTime())/86400000);return days<0?`Terlambat ${Math.abs(days)} hari`:days===0?'Deadline hari ini':days===1?'Besok':`${days} hari lagi`};
const upcomingPriorityClass = (priority:string) => priority==='high'?'text-red-600':priority==='medium'?'text-amber-600':'text-muted-foreground';
</script>

<template>
    <Head title="Dashboard - TaskFlow" />

    <div class="flex flex-1 flex-col gap-7 p-4 md:p-7">
        <section class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <p class="text-sm font-medium text-primary">WORKSPACE OVERVIEW</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight md:text-3xl">
                    Dashboard
                </h1>
                <p class="mt-2 text-sm text-muted-foreground">
                    Pantau dan kelola semua pekerjaanmu dalam satu tempat.
                </p>
            </div>

            <div class="flex items-center gap-2 text-sm text-muted-foreground">
                <CalendarDays class="size-4" />
                {{ new Intl.DateTimeFormat('id-ID', {
                    weekday: 'long',
                    day: 'numeric',
                    month: 'long',
                    year: 'numeric',
                }).format(new Date()) }}
            </div>
        </section>

	<section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <article
                v-for="(item, index) in statCards"
                :key="item.label"
                class="rounded-2xl border border-sidebar-border/70 bg-card p-5 transition-all duration-200 hover:-translate-y-1 hover:shadow-md dark:border-sidebar-border"
            >
                <div class="flex items-center justify-between">
                    <div
                        class="flex size-11 items-center justify-center rounded-xl"
                        :class="item.background"
                    >
                        <component :is="item.icon" class="size-5" :class="item.color" />
                    </div>
                    <span class="text-xs font-medium text-muted-foreground">
                        {{ String(index + 1).padStart(2, '0') }}
                    </span>
                </div>

                <p class="mt-5 text-sm text-muted-foreground">{{ item.label }}</p>
                <p class="mt-1 text-3xl font-bold tracking-tight tabular-nums">
                    {{ item.value }}
                </p>
            </article>
        </section>

        <section class="grid gap-5 xl:grid-cols-[1.5fr_1fr]">
            <article class="rounded-2xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="font-semibold">Tugas Terbaru</h2>
                        <p class="mt-1 text-sm text-muted-foreground">
                            Daftar pekerjaan yang terakhir ditambahkan.
                        </p>
                    </div>
                    <span class="rounded-full bg-primary/10 px-3 py-1 text-xs font-semibold text-primary">
                        {{ tasks.length }} tugas
                    </span>
                </div>

                <div v-if="tasks.length" class="mt-5 divide-y divide-border">
                    <div
                        v-for="task in tasks.slice(0, 6)"
                        :key="task.id"
                        class="flex flex-col gap-3 py-4 first:pt-0 sm:flex-row sm:items-center sm:justify-between"
                    >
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

                        <div class="flex shrink-0 flex-wrap items-center gap-2">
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

                            <span class="text-xs text-muted-foreground">
                                {{ priorityLabel(task.priority) }}
                            </span>
                        </div>
                    </div>
                </div>

                <div v-else class="flex flex-col items-center py-12 text-center">
                    <div class="flex size-14 items-center justify-center rounded-2xl bg-muted">
                        <ListTodo class="size-7 text-muted-foreground" />
                    </div>
                    <h3 class="mt-4 font-semibold">Belum ada tugas</h3>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Tugas yang kamu tambahkan akan muncul di sini.
                    </p>
                </div>
            </article>

            <article class="rounded-2xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border">
                <h2 class="font-semibold">Progres Pekerjaan</h2>
                <p class="mt-1 text-sm text-muted-foreground">
                    Ringkasan penyelesaian seluruh tugas.
                </p>

                <div class="mt-8 flex flex-col items-center">
                    <div class="relative flex size-44 items-center justify-center">
                        <svg viewBox="0 0 160 160" class="size-full -rotate-90">
                            <circle
                                cx="80"
                                cy="80"
                                r="66"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="13"
                                class="text-muted"
                            />
                            <circle
                                cx="80"
                                cy="80"
                                r="66"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="13"
                                stroke-linecap="round"
                                class="text-primary transition-all duration-700"
                                :stroke-dasharray="414.69"
                                :stroke-dashoffset="414.69 - (414.69 * completionRate / 100)"
                            />
                        </svg>

                        <div class="absolute text-center">
                            <p class="text-4xl font-bold tabular-nums">
                                {{ completionRate }}%
                            </p>
                            <p class="mt-1 text-xs text-muted-foreground">
                                Terselesaikan
                            </p>
                        </div>
                    </div>
                </div>

                <div class="mt-8 space-y-4">
                    <div class="flex items-center justify-between text-sm">
                        <div class="flex items-center gap-2">
                            <span class="size-2.5 rounded-full bg-emerald-500"></span>
                            <span class="text-muted-foreground">Selesai</span>
                        </div>
                        <span class="font-semibold tabular-nums">
                            {{ stats.completed }}
                        </span>
                    </div>

                    <div class="flex items-center justify-between text-sm">
                        <div class="flex items-center gap-2">
                            <span class="size-2.5 rounded-full bg-violet-500"></span>
                            <span class="text-muted-foreground">Sedang dikerjakan</span>
                        </div>
                        <span class="font-semibold tabular-nums">
                            {{ stats.in_progress }}
                        </span>
                    </div>

                    <div class="flex items-center justify-between text-sm">
                        <div class="flex items-center gap-2">
                            <span class="size-2.5 rounded-full bg-amber-500"></span>
                            <span class="text-muted-foreground">Belum dikerjakan</span>
                        </div>
                        <span class="font-semibold tabular-nums">
                            {{ stats.pending }}
                        </span>
                    </div>
                </div>

                <div class="mt-7 rounded-xl bg-primary/5 p-4">
                    <div class="flex items-center gap-2 text-sm font-medium">
                        <CheckCircle2 class="size-4 text-primary" />
                        Progres keseluruhan
                    </div>
                    <p class="mt-1 text-xs leading-relaxed text-muted-foreground">
                        {{ stats.completed }} dari {{ stats.total }} tugas telah diselesaikan.
                    </p>
                </div>
            </article>
        </section>

        <section class="grid gap-5 xl:grid-cols-2">
            <article class="rounded-2xl border border-sidebar-border/70 bg-card p-5">
                <div class="flex items-center justify-between"><div><h2 class="font-semibold">Aktivitas Mingguan</h2><p class="mt-1 text-sm text-muted-foreground">Jumlah tugas diselesaikan selama 7 hari terakhir.</p></div><Activity class="size-4 text-primary"/></div>
                <div class="mt-5 flex h-36 items-end gap-2"> <div v-for="day in weeklyActivity||[]" :key="day.date" class="flex flex-1 flex-col items-center gap-2"><span class="text-xs text-muted-foreground">{{day.count}}</span><div class="w-full max-w-8 rounded-t-md bg-primary/70" :style="{height:Math.max(6,day.count/maxWeekly*90)+'px'}"/><span class="text-[10px] text-muted-foreground">{{day.label}}</span></div></div>
            </article>
            <article class="rounded-2xl border border-sidebar-border/70 bg-card p-5"><h2 class="font-semibold">Prioritas Tugas</h2><p class="mt-1 text-sm text-muted-foreground">Tugas aktif berdasarkan tingkat prioritas.</p><div class="mt-5 space-y-3"><div v-for="p in [{label:'Tinggi',value:priorityStats?.high||0,color:'bg-red-500'},{label:'Sedang',value:priorityStats?.medium||0,color:'bg-amber-500'},{label:'Rendah',value:priorityStats?.low||0,color:'bg-blue-500'}]" :key="p.label"><div class="flex justify-between text-sm"><span>{{p.label}}</span><b>{{p.value}}</b></div><div class="mt-1 h-2 rounded-full bg-muted"><div class="h-full rounded-full" :class="p.color" :style="{width:(stats.total?100*p.value/stats.total:0)+'%'}"/></div></div><div class="mt-4"><div class="flex justify-between text-sm"><span>Progres Subtask</span><b>{{subtaskStats?.completed||0}} / {{subtaskStats?.total||0}}</b></div><div class="mt-1 h-2 rounded-full bg-muted"><div class="h-full rounded-full bg-emerald-500" :style="{width:subtaskPercent+'%'}"/></div></div></div></article>
        </section>
        <section class="grid gap-5 xl:grid-cols-2"><article class="rounded-2xl border border-sidebar-border/70 bg-card p-5"><h2 class="font-semibold">Upcoming Tasks</h2><p class="mt-1 text-sm text-muted-foreground">Deadline terdekat yang belum selesai.</p><div v-if="upcoming.length" class="mt-4 divide-y"><div v-for="task in upcoming" :key="task.id" class="flex flex-wrap items-center justify-between gap-3 py-3"><div><p class="font-medium">{{task.title}}</p><p class="mt-1 text-xs text-muted-foreground">{{formatDate(task.due_date)}}</p></div><span class="text-xs font-semibold" :class="upcomingPriorityClass(task.priority)">{{upcomingCountdown(task.due_date)}}</span></div></div><p v-else class="py-8 text-center text-sm text-muted-foreground">Tidak ada deadline mendatang.</p></article><article class="rounded-2xl border border-sidebar-border/70 bg-card p-5"><h2 class="font-semibold">Aktivitas Terbaru</h2><div v-if="recentActivities?.length" class="mt-4 space-y-3"><div v-for="activity in recentActivities" :key="activity.id" class="flex gap-3"><span class="mt-1 size-2 shrink-0 rounded-full bg-primary"/><div><p class="text-sm">{{activity.description}}</p><p class="mt-1 text-xs text-muted-foreground">{{new Date(activity.created_at).toLocaleString('id-ID',{dateStyle:'medium',timeStyle:'short'})}}</p></div></div></div><p v-else class="py-8 text-center text-sm text-muted-foreground">Aktivitas akan muncul saat kamu mulai bekerja.</p></article></section>
        <section v-if="projectOverview?.length" class="rounded-2xl border border-sidebar-border/70 bg-card p-5"><div class="flex items-center justify-between"><h2 class="font-semibold">Project Overview</h2><a href="/projects" class="text-sm text-primary">Lihat semua</a></div><div class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-3"><div v-for="project in projectOverview" :key="project.id" class="rounded-xl border p-4"><div class="flex items-center gap-2"><span class="size-2.5 rounded-full" :style="{background:project.color}"/><span class="font-medium">{{project.name}}</span></div><p class="mt-2 text-xs text-muted-foreground">{{project.completed_tasks_count||0}} / {{project.tasks_count||0}} tugas selesai</p></div></div></section>
    </div>
</template>
