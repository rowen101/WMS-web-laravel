<script setup>
import { computed, nextTick, onMounted, ref, watch } from "vue";
import axios from "axios";
import BaseIcon from "@/Components/BaseIcon.vue";
import { router } from "@inertiajs/vue3";

const props = defineProps({
    enabled: { type: Boolean, default: true },
});

const open = ref(false);
const isModal = ref(false);
const showMenu = ref(false);
const loading = ref(false);
const sessionId = ref(null);
const messages = ref([]);
const input = ref("");
const inputEl = ref(null);
const listEl = ref(null);
const requestAbortController = ref(null);
const stoppedByUser = ref(false);

const canSend = computed(() => props.enabled && !loading.value && input.value.trim().length > 0);
const canStop = computed(() => props.enabled && loading.value);
const typingKey = "__typing__";

const parseTimestamp = (value) => {
    if (!value) return null;
    if (value instanceof Date) return Number.isNaN(value.getTime()) ? null : value;

    const raw = String(value);
    const isoLike = raw.includes("T") ? raw : raw.replace(" ", "T");
    const dt = new Date(isoLike);
    if (!Number.isNaN(dt.getTime())) return dt;

    const fallback = new Date(raw);
    return Number.isNaN(fallback.getTime()) ? null : fallback;
};

const getMessageTimestamp = (m) => {
    return parseTimestamp(m?.created_at ?? m?.createdAt ?? m?.timestamp ?? null);
};

const formatTime = (value) => {
    const dt = parseTimestamp(value);
    if (!dt) return "";
    const text = new Intl.DateTimeFormat("en-US", { hour: "numeric", minute: "2-digit" }).format(dt);
    return text.replace(/\u00a0/g, " ").replace(/\u202f/g, " ").toLowerCase();
};

const pad2 = (n) => String(n).padStart(2, "0");
const getDateKey = (dt) => {
    if (!dt) return "";
    return `${dt.getFullYear()}-${pad2(dt.getMonth() + 1)}-${pad2(dt.getDate())}`;
};

const formatDateLabel = (dateKey) => {
    if (!dateKey) return "";
    const [y, m, d] = String(dateKey).split("-").map((x) => Number(x));
    const dt = new Date(y, (m || 1) - 1, d || 1);
    if (Number.isNaN(dt.getTime())) return "";
    return new Intl.DateTimeFormat("en-US", { month: "long", day: "numeric", year: "numeric" }).format(dt);
};

const chatItems = computed(() => {
    const items = [];
    let lastDateKey = "";
    const list = Array.isArray(messages.value) ? messages.value : [];

    for (let i = 0; i < list.length; i++) {
        const m = list[i];
        const dt = getMessageTimestamp(m);
        const dateKey = getDateKey(dt);
        if (dateKey && dateKey !== lastDateKey) {
            items.push({
                type: "date",
                key: `date-${dateKey}`,
                dateKey,
                label: formatDateLabel(dateKey),
            });
            lastDateKey = dateKey;
        }

        items.push({
            type: "message",
            key: m?.id ?? `msg-${i}`,
            message: m,
            time: formatTime(dt),
        });
    }

    return items;
});

const extractChartLink = (content) => {
    const raw = String(content ?? "");
    const match = raw.match(/Open chart:\s*(https?:\/\/\S+)/i);
    if (!match) return null;

    const url = match[1];
    const cleaned = raw
        .replace(match[0], "")
        .replace(/\n{3,}/g, "\n\n")
        .trim();

    return { url, text: cleaned };
};

const openChart = (url) => {
    if (!url) return;
    router.visit(url, { preserveScroll: true });
};

const panelClass = computed(() => {
    if (isModal.value) {
        return "ai-chat-panel relative w-[920px] max-w-[94vw] h-[78vh] border shadow-2xl rounded-xl overflow-hidden flex flex-col";
    }
    return "ai-chat-panel fixed bottom-20 right-5 w-[360px] max-w-[92vw] h-[520px] max-h-[75vh] border shadow-2xl rounded-xl overflow-hidden flex flex-col";
});

const scrollToBottom = async () => {
    await nextTick();
    const el = listEl.value;
    if (!el) return;
    el.scrollTop = el.scrollHeight;
};

const focusInput = async () => {
    await nextTick();
    inputEl.value?.focus?.();
};

const ensureTyping = () => {
    const hasTyping = messages.value.some((m) => m?.id === typingKey);
    if (hasTyping) return;
    messages.value = [
        ...messages.value,
        { id: typingKey, role: "assistant", content: "", typing: true },
    ];
};

const removeTyping = () => {
    messages.value = messages.value.filter((m) => m?.id !== typingKey);
};

const loadLatest = async () => {
    if (!props.enabled) return;
    loading.value = true;
    try {
        const res = await axios.get(route("wms.ai.chat.latest"));
        const session = res.data?.session;
        if (session) {
            sessionId.value = session.id;
            messages.value = Array.isArray(session.messages) ? session.messages : [];
        } else {
            sessionId.value = null;
            messages.value = [];
        }
        await scrollToBottom();
    } finally {
        loading.value = false;
    }
};

const resetHistory = async () => {
    if (!props.enabled) return;
    loading.value = true;
    try {
        await axios.post(route("wms.ai.chat.reset"));
        sessionId.value = null;
        messages.value = [];
        showMenu.value = false;
        await focusInput();
    } finally {
        loading.value = false;
    }
};

const send = async () => {
    if (!canSend.value) return;
    const text = input.value.trim();
    input.value = "";

    const tempUserId = `__u_${Date.now()}__`;
    messages.value = [
        ...messages.value,
        { id: tempUserId, role: "user", content: text, created_at: new Date().toISOString() },
    ];
    ensureTyping();
    await scrollToBottom();

    loading.value = true;
    try {
        stoppedByUser.value = false;
        requestAbortController.value = new AbortController();

        const res = await axios.post(
            route("wms.ai.chat.message"),
            {
                session_id: sessionId.value,
                message: text,
            },
            { signal: requestAbortController.value.signal }
        );

        if (res.data?.session_id) sessionId.value = res.data.session_id;
        const newMessages = Array.isArray(res.data?.messages) ? res.data.messages : [];
        removeTyping();
        if (newMessages.length > 0) {
            const serverUser = newMessages[0];
            const serverAssistant = newMessages[1];
            messages.value = messages.value.map((m) => (m?.id === tempUserId ? serverUser : m));
            if (serverAssistant) messages.value = [...messages.value, serverAssistant];
        }
        await scrollToBottom();
        await focusInput();
    } catch (e) {
        const code = e?.code || e?.name;
        if (code === "ERR_CANCELED" || code === "CanceledError") {
            removeTyping();
            messages.value = [
                ...messages.value,
                {
                    id: `__a_${Date.now()}__`,
                    role: "assistant",
                    content: stoppedByUser.value ? "Stopped." : "Canceled.",
                },
            ];
            await scrollToBottom();
            await focusInput();
            return;
        }

        const serverMessage =
            e?.response?.data?.text ||
            e?.response?.data?.message ||
            e?.response?.data?.error ||
            e?.message;
        const safeMessage =
            typeof serverMessage === "string" && serverMessage.trim().length > 0 && serverMessage.trim().length <= 220
                ? serverMessage.trim()
                : "Sorry, I couldn't process that request.";

        removeTyping();
        messages.value = [
            ...messages.value,
            {
                id: `__a_${Date.now()}__`,
                role: "assistant",
                content: safeMessage,
            },
        ];
        await scrollToBottom();
        await focusInput();
    } finally {
        requestAbortController.value = null;
        removeTyping();
        loading.value = false;
    }
};

const stop = async () => {
    if (!canStop.value) return;
    stoppedByUser.value = true;
    requestAbortController.value?.abort?.();
    requestAbortController.value = null;
    removeTyping();
    loading.value = false;
    await focusInput();
};

watch(open, async (val) => {
    if (val) {
        if (messages.value.length === 0) await loadLatest();
        await focusInput();
    } else {
        showMenu.value = false;
        isModal.value = false;
    }
});

watch(isModal, async (val) => {
    if (!open.value) return;
    await nextTick();
    await scrollToBottom();
    await focusInput();
});

onMounted(() => {
    if (!props.enabled) return;
});
</script>

<template>
    <div v-if="enabled" class="fixed bottom-5 right-5 z-[9999]">
        <button
            type="button"
            class="ai-fab w-12 h-12 rounded-full shadow-lg flex items-center justify-center border focus:outline-none"
            @click="open = !open"
        >
            <span class="flex items-center gap-2 text-xl font-semibold">
                <BaseIcon path="mdiRobot" w="w-5" h="h-5" :size="20" />
                <span class="sr-only">Chat</span>
            </span>
        </button>

        <div v-show="open">
            <div v-if="isModal" class="fixed inset-0 z-[10000]">
                <div class="absolute inset-0 bg-black/50" @click="isModal = false"></div>
                <div class="absolute inset-0 flex items-center justify-center p-4">
                    <div :class="panelClass">
                        <div class="ai-chat-header px-4 py-3 border-b flex items-center justify-between">
                            <div class="flex items-center gap-2 font-semibold">
                                <BaseIcon path="mdiRobot" w="w-5" h="h-5" :size="18" />
                                <span>Chatbot</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <div class="relative">
                                    <button
                                        type="button"
                                        class="ai-icon-btn w-9 h-9 rounded-lg flex items-center justify-center"
                                        @click="showMenu = !showMenu"
                                    >
                                        <BaseIcon path="mdiCogOutline" w="w-5" h="h-5" :size="18" />
                                    </button>
                                     <div
                                        v-show="showMenu"
                                        class="ai-chat-menu absolute right-0 mt-2 w-52 z-[60] rounded-lg border shadow-xl overflow-hidden"
                                    >
                                        <ul class="py-1">
                                            <li>
                                                <button
                                                    type="button"
                                                    class="ai-menu-item w-full text-left px-3 py-2 text-sm"
                                                    @click="resetHistory"
                                                >
                                                    Reset chat history
                                                </button>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                                <button
                                    type="button"
                                    class="ai-icon-btn w-9 h-9 rounded-lg flex items-center justify-center"
                                    @click="isModal = false"
                                >
                                    <BaseIcon path="mdiFullscreenExit" w="w-5" h="h-5" :size="18" />
                                </button>
                                <button
                                    type="button"
                                    class="ai-icon-btn w-9 h-9 rounded-lg flex items-center justify-center"
                                    @click="open = false"
                                >
                                    <BaseIcon path="mdiClose" w="w-5" h="h-5" :size="18" />
                                </button>
                            </div>
                        </div>

                        <div class="relative flex-1 overflow-hidden">
                            <div ref="listEl" class="chat-scrollbar h-full overflow-auto p-4 space-y-4">
                                <div v-if="messages.length === 0" class="ai-muted-text text-sm">
                                Ask: inventory summary, putaway summary, help
                                </div>

                                <div
                                    v-for="item in chatItems"
                                    :key="item.key"
                                >
                                    <div v-if="item.type === 'date'" class="w-full flex justify-center">
                                        <div class="ai-date-divider px-4 py-1 rounded-full text-xs">
                                            {{ item.label }}
                                        </div>
                                    </div>

                                    <div
                                        v-else
                                        class="flex items-end gap-3"
                                        :class="item.message.role === 'user' ? 'justify-end' : 'justify-start'"
                                    >
                                        <div
                                            v-if="item.message.role !== 'user'"
                                            class="ai-avatar ai-avatar-sticky w-8 h-8 rounded-full border flex items-center justify-center shrink-0"
                                        >
                                            <BaseIcon path="mdiRobot" w="w-4" h="h-4" :size="16" />
                                        </div>

                                        <div
                                            class="ai-bubble max-w-[78%] px-4 py-3 rounded-2xl text-sm whitespace-pre-wrap break-words border flex flex-col"
                                            :class="item.message.role === 'user' ? 'ai-bubble-user' : 'ai-bubble-assistant'"
                                        >
                                            <div v-if="item.message.typing" class="typing-dots">
                                                <span></span><span></span><span></span>
                                            </div>
                                            <template v-else>
                                                <template v-if="item.message.role !== 'user' && extractChartLink(item.message.content)">
                                                    <div class="whitespace-pre-wrap break-words">
                                                        {{ extractChartLink(item.message.content).text }}
                                                    </div>
                                                    <button
                                                        type="button"
                                                        class="ai-link-btn mt-3 inline-flex items-center gap-2 rounded-lg px-3 py-2 text-sm"
                                                        @click="openChart(extractChartLink(item.message.content).url)"
                                                    >
                                                        <BaseIcon path="mdiChartBar" w="w-4" h="h-4" :size="16" />
                                                        View chart
                                                    </button>
                                                </template>
                                                <template v-else>
                                                    <div class="whitespace-pre-wrap break-words">
                                                        {{ item.message.content }}
                                                    </div>
                                                </template>

                                                <div
                                                    v-if="item.time"
                                                    class="ai-msg-meta mt-2 flex justify-end text-[11px]"
                                                    :class="item.message.role === 'user' ? 'ai-meta-user' : 'ai-meta-assistant'"
                                                >
                                                    {{ item.time }}
                                                </div>
                                            </template>
                                        </div>

                                        <div
                                            v-if="item.message.role === 'user'"
                                            class="ai-avatar ai-avatar-sticky w-8 h-8 rounded-full border flex items-center justify-center shrink-0"
                                        >
                                            <BaseIcon path="mdiAccount" w="w-4" h="h-4" :size="16" />
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div v-show="loading" class="ai-loading-bar" aria-hidden="true"></div>
                        </div>

                        <div class="ai-chat-input p-3 border-t flex gap-3 items-center">
                            <input
                                ref="inputEl"
                                v-model="input"
                                type="text"
                                class="ai-text-input flex-1 rounded-full border px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                                placeholder="Write your message..."
                                @keydown.enter.prevent="send"
                            />
                            <button
                                v-if="loading"
                                type="button"
                                class="ai-stop-btn w-12 h-12 rounded-full flex items-center justify-center"
                                @click="stop"
                            >
                                <BaseIcon path="mdiStop" w="w-5" h="h-5" :size="18" />
                            </button>
                            <button
                                v-else
                                type="button"
                                class="ai-send-btn w-12 h-12 rounded-full flex items-center justify-center disabled:opacity-60"
                                :disabled="!canSend"
                                @click="send"
                            >
                                <BaseIcon path="mdiSend" w="w-5" h="h-5" :size="18" />
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div v-else :class="panelClass">
                <div class="ai-chat-header px-4 py-3 border-b flex items-center justify-between">
                    <div class="flex items-center gap-2 font-semibold">
                        <BaseIcon path="mdiRobot" w="w-5" h="h-5" :size="18" />
                        <span>Chatbot</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <div class="relative">
                            <button
                                type="button"
                                class="ai-icon-btn w-9 h-9 rounded-lg flex items-center justify-center"
                                @click="showMenu = !showMenu"
                            >
                                <BaseIcon path="mdiCogOutline" w="w-5" h="h-5" :size="18" />
                            </button>
                            <div
                                v-show="showMenu"
                                class="ai-chat-menu absolute right-0 mt-2 w-52 z-[60] rounded-lg border shadow-xl overflow-hidden"
                            >
                                <ul class="py-1">
                                    <li>
                                        <button
                                            type="button"
                                            class="ai-menu-item w-full text-left px-3 py-2 text-sm"
                                            @click="resetHistory"
                                        >
                                            Reset chat history
                                        </button>
                                    </li>
                                </ul>
                            </div>
                        </div>
                        <button
                            type="button"
                            class="ai-icon-btn w-9 h-9 rounded-lg flex items-center justify-center"
                            @click="isModal = true"
                        >
                            <BaseIcon path="mdiFullscreen" w="w-5" h="h-5" :size="18" />
                        </button>
                        <button
                            type="button"
                            class="ai-icon-btn w-9 h-9 rounded-lg flex items-center justify-center"
                            @click="open = false"
                        >
                            <BaseIcon path="mdiClose" w="w-5" h="h-5" :size="18" />
                        </button>
                    </div>
                </div>

                <div class="ai-chat-body relative flex-1 overflow-hidden">
                    <div ref="listEl" class="chat-scrollbar h-full overflow-auto p-4 space-y-4">
                        <div v-if="messages.length === 0" class="ai-muted-text text-sm">
                            Ask: inventory summary, putaway summary, help
                        </div>

                        <div
                            v-for="item in chatItems"
                            :key="item.key"
                        >
                            <div v-if="item.type === 'date'" class="w-full flex justify-center">
                                <div class="ai-date-divider px-4 py-1 rounded-full text-xs">
                                    {{ item.label }}
                                </div>
                            </div>

                            <div
                                v-else
                                class="flex items-end gap-3"
                                :class="item.message.role === 'user' ? 'justify-end' : 'justify-start'"
                            >
                                <div
                                    v-if="item.message.role !== 'user'"
                                class="ai-avatar ai-avatar-sticky w-8 h-8 rounded-full border flex items-center justify-center shrink-0"
                                >
                                    <BaseIcon path="mdiRobot" w="w-4" h="h-4" :size="16" />
                                </div>

                                <div
                                    class="ai-bubble max-w-[78%] px-4 py-3 rounded-2xl text-sm whitespace-pre-wrap break-words border flex flex-col"
                                    :class="item.message.role === 'user' ? 'ai-bubble-user' : 'ai-bubble-assistant'"
                                >
                                    <div v-if="item.message.typing" class="typing-dots">
                                        <span></span><span></span><span></span>
                                    </div>
                                    <template v-else>
                                        <template v-if="item.message.role !== 'user' && extractChartLink(item.message.content)">
                                            <div class="whitespace-pre-wrap break-words">
                                                {{ extractChartLink(item.message.content).text }}
                                            </div>
                                            <button
                                                type="button"
                                                class="ai-link-btn mt-3 inline-flex items-center gap-2 rounded-lg px-3 py-2 text-sm"
                                                @click="openChart(extractChartLink(item.message.content).url)"
                                            >
                                                <BaseIcon path="mdiChartBar" w="w-4" h="h-4" :size="16" />
                                                View chart
                                            </button>
                                        </template>
                                        <template v-else>
                                            <div class="whitespace-pre-wrap break-words">
                                                {{ item.message.content }}
                                            </div>
                                        </template>

                                        <div
                                            v-if="item.time"
                                            class="ai-msg-meta mt-2 flex justify-end text-[11px]"
                                            :class="item.message.role === 'user' ? 'ai-meta-user' : 'ai-meta-assistant'"
                                        >
                                            {{ item.time }}
                                        </div>
                                    </template>
                                </div>

                                <div
                                    v-if="item.message.role === 'user'"
                                class="ai-avatar ai-avatar-sticky w-8 h-8 rounded-full border flex items-center justify-center shrink-0"
                                >
                                    <BaseIcon path="mdiAccount" w="w-4" h="h-4" :size="16" />
                                </div>
                            </div>
                        </div>
                    </div>

                    <div v-show="loading" class="ai-loading-bar" aria-hidden="true"></div>
                </div>

                <div class="ai-chat-input p-3 border-t flex gap-3 items-center">
                    <input
                        ref="inputEl"
                        v-model="input"
                        type="text"
                        class="ai-text-input flex-1  px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                        placeholder="Write your message..."
                        @keydown.enter.prevent="send"
                    />
                    <button
                        v-if="loading"
                        type="button"
                        class="ai-stop-btn w-12 h-12 rounded-full flex items-center justify-center"
                        @click="stop"
                    >
                        <BaseIcon path="mdiStop" w="w-5" h="h-5" :size="18" />
                    </button>
                    <button
                        v-else
                        type="button"
                        class="ai-send-btn w-12 h-12 rounded-full flex items-center justify-center disabled:opacity-60"
                        :disabled="!canSend"
                        @click="send"
                    >
                        <BaseIcon path="mdiSend" w="w-5" h="h-5" :size="18" />
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.ai-chat-panel {
    background-color: var(--wms-bg-secondary);
    border-color: var(--wms-border-color);
    color: var(--wms-text-primary);
    box-shadow: var(--wms-shadow-lg);
}

.ai-chat-header {
    position: relative;
    z-index: 20;
    background-color: var(--wms-bg-secondary);
    border-color: var(--wms-divider);
    color: var(--wms-text-primary);
}

.ai-chat-input {
    background-color: var(--wms-bg-secondary);
    border-color: var(--wms-divider);
}

.ai-chat-menu {
    background-color: var(--wms-bg-secondary);
    border-color: var(--wms-border-color);
}

.ai-chat-body {
    position: relative;
    z-index: 0;
}

.ai-fab {
    background-color: var(--wms-accent-primary);
    border-color: rgba(0, 0, 0, 0);
    color: #fff;
}

.ai-fab:hover {
    filter: brightness(0.95);
}

.ai-icon-btn {
    color: var(--wms-text-secondary);
}

.ai-icon-btn:hover {
    background-color: var(--wms-bg-hover);
    color: var(--wms-text-primary);
}

.ai-menu-item {
    color: var(--wms-text-primary);
}

.ai-menu-item:hover {
    background-color: var(--wms-bg-hover);
}

.ai-muted-text {
    color: var(--wms-text-secondary);
}

.ai-date-divider {
    background-color: var(--wms-bg-hover);
    border: 1px solid var(--wms-divider);
    color: var(--wms-text-secondary);
    backdrop-filter: blur(6px);
}

.ai-msg-meta {
    line-height: 1;
}

.ai-meta-user {
    color: rgba(255, 255, 255, 0.75);
}

.ai-meta-assistant {
    color: var(--wms-text-secondary);
}

.ai-avatar {
    background-color: var(--wms-bg-card);
    border-color: var(--wms-border-color);
    color: var(--wms-text-secondary);
}

.ai-avatar-sticky {
    position: sticky;
    bottom: 0;
    align-self: flex-end;
    z-index: 1;
}

.ai-bubble-assistant {
    background-color: var(--wms-bg-card);
    border-color: var(--wms-border-color);
    color: var(--wms-text-primary);
}

.ai-bubble-user {
    background-color: var(--wms-accent-primary);
    border-color: rgba(0, 0, 0, 0);
    color: #fff;
}

.ai-text-input {
    background-color: var(--wms-bg-surface);
    border-color: var(--wms-border-color);
    color: var(--wms-text-primary);
    border-radius: 999px !important;
}

.ai-text-input::placeholder {
    color: var(--wms-text-secondary);
}

.ai-send-btn {
    background-color: var(--wms-accent-primary);
    color: #fff;
    border-radius: 999px !important;
}

.ai-send-btn:hover {
    filter: brightness(0.95);
}

.ai-stop-btn {
    background-color: var(--wms-accent-danger);
    color: #fff;
    border-radius: 999px !important;
}

.ai-stop-btn:hover {
    filter: brightness(0.95);
}

.ai-link-btn {
    background-color: var(--wms-bg-hover);
    border: 1px solid var(--wms-border-color);
    color: var(--wms-text-primary);
}

.ai-link-btn:hover {
    filter: brightness(0.98);
}

.chat-scrollbar::-webkit-scrollbar {
    width: 12px;
    height: 12px;
}

.chat-scrollbar {
    --scrollbar-track: #e2e8f0;
    --scrollbar-thumb: #94a3b8;
    --scrollbar-thumb-hover: #64748b;
    scrollbar-width: thin;
    scrollbar-color: var(--scrollbar-thumb) var(--scrollbar-track);
}

:global(.dark) .chat-scrollbar,
:global([data-theme="dark"]) .chat-scrollbar {
    --scrollbar-track: #1f2937;
    --scrollbar-thumb: #475569;
    --scrollbar-thumb-hover: #64748b;
}

.chat-scrollbar::-webkit-scrollbar-track {
    background: var(--scrollbar-track);
    border-radius: 999px;
}

.chat-scrollbar::-webkit-scrollbar-thumb {
    background: var(--scrollbar-thumb);
    border-radius: 999px;
    border: 3px solid transparent;
    background-clip: padding-box;
}

.chat-scrollbar::-webkit-scrollbar-thumb:hover {
    background: var(--scrollbar-thumb-hover);
    background-clip: padding-box;
}

.chat-scrollbar::-webkit-scrollbar-corner {
    background: var(--scrollbar-track);
}

.ai-loading-bar {
    position: absolute;
    top: 0;
    right: 0;
    width: 5px;
    height: 100%;
    background: var(--wms-bg-primary);
    overflow: hidden;
}

.ai-loading-bar::after {
    content: "";
    position: absolute;
    right: 1px;
    width: 3px;
    height: 35%;
    top: -40%;
    border-radius: 999px;
    background: linear-gradient(180deg, rgba(0, 0, 0, 0), var(--wms-accent-primary), rgba(0, 0, 0, 0));
    animation: ai-loading 1.1s ease-in-out infinite;
}

@keyframes ai-loading {
    0% {
        transform: translateY(0);
    }
    100% {
        transform: translateY(420%);
    }
}

.typing-dots {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    height: 18px;
}

.typing-dots span {
    width: 6px;
    height: 6px;
    border-radius: 999px;
    background: var(--wms-text-muted);
    animation: typing 1.05s infinite ease-in-out;
}

.typing-dots span:nth-child(2) {
    animation-delay: 0.15s;
}

.typing-dots span:nth-child(3) {
    animation-delay: 0.3s;
}

@keyframes typing {
    0%,
    80%,
    100% {
        transform: translateY(0);
        opacity: 0.6;
    }
    40% {
        transform: translateY(-4px);
        opacity: 1;
    }
}
</style>
