<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import AppLayout from '@/Layouts/AppLayout.vue';
import Avatar from '@/Components/Avatar.vue';
import Icon from '@/Components/Icon.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { useEcho } from '@/lib/echo';
import { ago, bytes, date, time } from '@/lib/format';

const props = defineProps({ threads: Array, activeId: Number, messages: Array, hasMore: Boolean });

const page = usePage();
const me = page.props.auth.user;
const list = ref([...props.messages]);
const threads = ref(props.threads.map((t) => ({ ...t })));
const more = ref(props.hasMore);
const body = ref('');
const file = ref(null);
const sending = ref(false);
const error = ref('');
const search = ref('');
const scroller = ref(null);
const fileInput = ref(null);
const live = ref(false);

const active = computed(() => threads.value.find((t) => t.id === props.activeId));
const filtered = computed(() => threads.value.filter((t) => t.patient.name.toLowerCase().includes(search.value.toLowerCase())));

const scrollDown = (smooth = false) => nextTick(() => scroller.value?.scrollTo({ top: scroller.value.scrollHeight, behavior: smooth ? 'smooth' : 'auto' }));

watch(() => props.messages, (m) => { list.value = [...m]; more.value = props.hasMore; scrollDown(); });
watch(() => props.threads, (t) => (threads.value = t.map((x) => ({ ...x }))));

/* Group messages by day for separators */
const grouped = computed(() => {
    const out = [];
    let last = null;
    for (const m of list.value) {
        const d = m.created_at.slice(0, 10);
        if (d !== last) { out.push({ sep: true, d, key: 'sep' + d }); last = d; }
        out.push({ ...m, key: m.id });
    }
    return out;
});

async function send() {
    if ((!body.value.trim() && !file.value) || sending.value) return;
    sending.value = true;
    error.value = '';
    const fd = new FormData();
    if (body.value.trim()) fd.append('body', body.value.trim());
    if (file.value) fd.append('attachment', file.value);
    try {
        const { data } = await axios.post(route('chat.store', props.activeId), fd, { headers: { 'X-Socket-ID': echo?.socketId() ?? '' } });
        list.value.push(data.data);
        bumpThread(props.activeId, data.data, true);
        body.value = '';
        file.value = null;
        scrollDown(true);
    } catch (e) {
        error.value = e.response?.data?.message ?? 'Message could not be sent.';
    } finally {
        sending.value = false;
    }
}

async function loadOlder() {
    if (!list.value.length) return;
    const h = scroller.value.scrollHeight;
    const { data } = await axios.get(route('chat.history', props.activeId), { params: { before: list.value[0].id } });
    list.value = [...data.data, ...list.value];
    more.value = data.has_more;
    nextTick(() => (scroller.value.scrollTop = scroller.value.scrollHeight - h));
}

function bumpThread(id, msg, mine) {
    const t = threads.value.find((x) => x.id === id);
    if (!t) return;
    t.last = { body: msg.body ?? '📎 ' + msg.attachment?.name, mine, created_at: msg.created_at };
    threads.value = [t, ...threads.value.filter((x) => x.id !== id)];
}

const onKey = (e) => { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); send(); } };
const pick = (e) => { file.value = e.target.files[0] ?? null; e.target.value = ''; };

/* Real-time */
const echo = useEcho(page.props.reverb);
let channels = [];
onMounted(() => {
    scrollDown();
    if (!echo) return;
    live.value = echo.connector?.pusher?.connection?.state === 'connected';
    echo.connector?.pusher?.connection?.bind('state_change', (s) => (live.value = s.current === 'connected'));

    if (props.activeId) {
        const ch = echo.private(`conversation.${props.activeId}`)
            .listen('.message.sent', (e) => {
                if (list.value.some((m) => m.id === e.message.id)) return;
                list.value.push(e.message);
                bumpThread(props.activeId, e.message, false);
                scrollDown(true);
                axios.post(route('chat.read', props.activeId));
            })
            .listen('.messages.read', (e) => {
                if (e.reader_id === me.id) return;
                list.value = list.value.map((m) => (e.message_ids.includes(m.id) ? { ...m, read_at: e.read_at } : m));
            });
        channels.push(`conversation.${props.activeId}`);
    }
    echo.private(`App.Models.User.${me.id}`).listen('.message.sent', (e) => {
        if (e.message.conversation_id === props.activeId) return;
        const t = threads.value.find((x) => x.id === e.message.conversation_id);
        if (t) { t.unread++; bumpThread(t.id, e.message, false); }
    });
    channels.push(`App.Models.User.${me.id}`);
});
onBeforeUnmount(() => channels.forEach((c) => echo?.leave(c)));
</script>

<template>
    <AppLayout title="Messages" :crumbs="[{ label: 'Clinic', href: route('dashboard') }, { label: 'Messages' }]">
        <div class="card grid h-[calc(100vh-8.5rem)] min-h-[520px] overflow-hidden lg:grid-cols-[320px_1fr]">
            <!-- Threads -->
            <aside class="flex min-h-0 flex-col border-r border-line">
                <div class="border-b border-line p-3">
                    <div class="relative"><Icon name="search" :size="18" class="absolute left-4 top-1/2 -translate-y-1/2 text-faint" /><input v-model="search" class="input h-11 pl-11" placeholder="Search patients" /></div>
                </div>
                <ul class="flex-1 overflow-y-auto p-2 scrollbar-thin">
                    <li v-for="t in filtered" :key="t.id">
                        <Link :href="route('chat.index', t.id)" preserve-scroll :class="['flex items-center gap-3 rounded-[10px] px-2.5 py-2.5', t.id === activeId ? 'bg-canvas-2' : 'hover:bg-canvas']">
                            <Avatar :name="t.patient.name" :src="t.patient.avatar_url" :size="36" />
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-2">
                                    <p :class="['truncate text-[16px]', t.unread ? 'font-bold' : 'font-semibold']">{{ t.patient.name }}</p>
                                    <span class="shrink-0 text-[14.5px] text-faint">{{ t.last ? ago(t.last.created_at).replace(' ago', '') : '' }}</span>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <p :class="['truncate text-[15.5px]', t.unread ? 'text-ink' : 'text-muted']">{{ t.last ? (t.last.mine ? 'You: ' : '') + t.last.body : 'No messages yet' }}</p>
                                    <span v-if="t.unread" class="num grid h-[18px] min-w-[18px] place-items-center rounded-full bg-brand px-1 text-[14px] font-semibold text-white">{{ t.unread }}</span>
                                </div>
                            </div>
                        </Link>
                    </li>
                </ul>
            </aside>

            <!-- Conversation -->
            <section v-if="active" class="flex min-h-0 flex-col">
                <header class="flex items-center justify-between gap-3 border-b border-line px-5 py-3">
                    <Link :href="route('patients.show', active.patient.id)" class="flex items-center gap-3">
                        <Avatar :name="active.patient.name" :src="active.patient.avatar_url" :size="36" />
                        <div>
                            <p class="text-[17px] font-semibold hover:underline">{{ active.patient.name }}</p>
                            <p class="flex items-center gap-1.5 text-[15px] text-muted"><span :class="['dot', live ? 'bg-zg' : 'bg-faint']" />{{ live ? 'Live' : 'Refresh the page to see new replies' }}</p>
                        </div>
                    </Link>
                    <Link :href="route('patients.show', active.patient.id)" class="btn-ghost btn-sm">Open profile <Icon name="arrow-right" :size="17" /></Link>
                </header>

                <div ref="scroller" class="flex-1 overflow-y-auto bg-[linear-gradient(#FCFBF8,#FAF9F6)] px-5 py-4 scrollbar-thin">
                    <div v-if="more" class="mb-4 text-center"><button class="btn-secondary btn-sm" @click="loadOlder">Load earlier messages</button></div>
                    <EmptyState v-if="!list.length" icon="chat" title="Start the Conversation" text="Messages reach the patient's phone as a push notification." />
                    <template v-for="m in grouped" :key="m.key">
                        <div v-if="m.sep" class="my-4 flex items-center gap-3 text-[14.5px] font-semibold text-faint"><span class="h-px flex-1 bg-line" />{{ date(m.d, { weekday: 'short', day: 'numeric', month: 'short' }) }}<span class="h-px flex-1 bg-line" /></div>
                        <div v-else :class="['mb-1.5 flex', m.sender_id === me.id ? 'justify-end' : 'justify-start']">
                            <div :class="['max-w-[72%] rounded-[16px] px-3.5 py-2 text-[16.5px] leading-relaxed', m.sender_id === me.id ? 'rounded-br-[6px] bg-[image:var(--gradient-brand)] text-white shadow-[0_4px_12px_-6px_rgb(20_83_45/0.5)]' : 'rounded-bl-[6px] border border-line bg-surface']">
                                <a v-if="m.attachment" :href="m.attachment.url" target="_blank" rel="noopener" :class="['mb-1 flex items-center gap-2.5 rounded-[10px] px-2.5 py-2', m.sender_id === me.id ? 'bg-white/10' : 'bg-canvas']">
                                    <Icon :name="m.attachment.mime?.startsWith('image/') ? 'image' : 'file'" :size="21" />
                                    <span class="min-w-0"><span class="block truncate text-[16px] font-semibold">{{ m.attachment.name }}</span><span class="num block text-[14.5px] opacity-60">{{ bytes(m.attachment.size) }}</span></span>
                                </a>
                                <p v-if="m.body" class="whitespace-pre-wrap break-words">{{ m.body }}</p>
                                <p :class="['mt-0.5 flex items-center justify-end gap-1 text-[14px]', m.sender_id === me.id ? 'text-white/50' : 'text-faint']">
                                    <span class="num">{{ time(m.created_at) }}</span>
                                    <Icon v-if="m.sender_id === me.id" :name="m.read_at ? 'check-check' : 'check'" :size="15" :class="m.read_at ? 'text-[#7FD7A1]' : ''" :title="m.read_at ? 'Read' : 'Delivered'" />
                                </p>
                            </div>
                        </div>
                    </template>
                </div>

                <footer class="border-t border-line p-3">
                    <div v-if="file" class="mb-2 flex items-center justify-between gap-3 rounded-[10px] border border-line bg-canvas px-3 py-2 text-[16px]">
                        <span class="flex min-w-0 items-center gap-2"><Icon name="paperclip" :size="17" /><span class="truncate font-medium">{{ file.name }}</span><span class="num text-muted">{{ bytes(file.size) }}</span></span>
                        <button class="text-muted hover:text-ink" @click="file = null"><Icon name="x" :size="17" /></button>
                    </div>
                    <p v-if="error" class="error mb-2">{{ error }}</p>
                    <div class="flex items-end gap-2">
                        <input ref="fileInput" type="file" class="hidden" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx,.txt" @change="pick" />
                        <button class="btn-icon btn-ghost" title="Attach a diet plan or document" @click="fileInput.click()"><Icon name="paperclip" /></button>
                        <textarea v-model="body" rows="1" class="input max-h-40 min-h-12 flex-1 resize-none py-2.5" placeholder="Write a message… (Enter to send, Shift+Enter for a new line)" @keydown="onKey" />
                        <button class="btn-primary h-10" :disabled="sending || (!body.trim() && !file)" @click="send"><Icon name="send" :size="18" />Send</button>
                    </div>
                </footer>
            </section>
            <EmptyState v-else icon="chat" title="No Conversations Yet" text="Register a patient to start messaging." class="self-center" />
        </div>
    </AppLayout>
</template>
