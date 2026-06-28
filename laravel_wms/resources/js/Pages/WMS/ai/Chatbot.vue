<script setup>
import WmsLayout from "@/Layouts/WmsLayout.vue";
import axios from "axios";
import BaseIcon from "@/Components/BaseIcon.vue";
import { Chart, registerables } from "chart.js";
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from "vue";

Chart.register(...registerables);

const props = defineProps({
    artifact_id: { type: [String, Number], default: null },
});

const sessionId = ref(null);
const messages = ref([]);
const input = ref("");
const loading = ref(false);
const inputEl = ref(null);
const listEl = ref(null);

const artifactId = ref(props.artifact_id);
const artifact = ref(null);
const chartCanvasEl = ref(null);
let chartInstance = null;

const showChart = computed(() => Boolean(artifactId.value));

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

const setUrl = (artifact) => {
    const base = route("wms.ai.chat.chatbot");
    const next = artifact ? `${base}?artifact_id=${encodeURIComponent(String(artifact))}` : base;
    window.history.pushState({}, "", next);
};

const showChartFromUrl = async (url) => {
    if (!url) return;
    try {
        const parsed = new URL(url, window.location.origin);
        const nextId = parsed.searchParams.get("artifact_id");
        if (!nextId) return;
        artifactId.value = nextId;
        setUrl(nextId);
        await loadArtifact();
    } catch {
        return;
    }
};

const backToChat = async () => {
    artifactId.value = null;
    artifact.value = null;
    setUrl(null);
};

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

const loadLatest = async () => {
    loading.value = true;
    try {
        const res = await axios.get(route("wms.ai.chat.latest"));
        const session = res.data?.session;
        if (session) {
            sessionId.value = session.id;
            messages.value = Array.isArray(session.messages) ? session.messages : [];
        }
        await scrollToBottom();
    } finally {
        loading.value = false;
    }
};

const loadArtifact = async () => {
    if (!artifactId.value) {
        artifact.value = null;
        return;
    }

    const res = await axios.get(
        route("wms.ai.chat.artifacts.show", { artifact: artifactId.value }),
    );
    artifact.value = res.data?.artifact ?? null;
};

const send = async () => {
    const text = input.value.trim();
    if (!text || loading.value) return;
    input.value = "";

    loading.value = true;
    try {
        const res = await axios.post(route("wms.ai.chat.message"), {
            session_id: sessionId.value,
            message: text,
        });

        if (res.data?.session_id) sessionId.value = res.data.session_id;
        const newMessages = Array.isArray(res.data?.messages) ? res.data.messages : [];
        messages.value = [...messages.value, ...newMessages];
        await scrollToBottom();
        await focusInput();
    } finally {
        loading.value = false;
    }
};

const renderChart = async () => {
    await nextTick();

    if (chartInstance) {
        chartInstance.destroy();
        chartInstance = null;
    }

    const el = chartCanvasEl.value;
    const cfg = artifact.value?.payload;
    if (!el || !cfg?.type) return;

    chartInstance = new Chart(el, cfg);
};

watch(artifact, async () => {
    await renderChart();
});

onMounted(async () => {
    if (!artifactId.value) {
        const qs = new URLSearchParams(window.location.search);
        const q = qs.get("artifact_id");
        if (q) artifactId.value = q;
    }

    if (artifactId.value) {
        await loadArtifact();
    }

    await loadLatest();
    await focusInput();

    window.addEventListener("popstate", async () => {
        const qs = new URLSearchParams(window.location.search);
        const q = qs.get("artifact_id");
        artifactId.value = q || null;
        if (artifactId.value) {
            await loadArtifact();
        } else {
            artifact.value = null;
        }
    });
});

onBeforeUnmount(() => {
    if (chartInstance) {
        chartInstance.destroy();
        chartInstance = null;
    }
});
</script>

<template>
    <WmsLayout>
        <div class="max-w-5xl mx-auto">
            <div
                v-if="showChart"
                class="ai-chart-panel mb-4 border shadow rounded-xl overflow-hidden"
            >
                <div class="ai-chat-header px-4 py-3 border-b flex items-center justify-between">
                    <div class="flex items-center gap-2 font-semibold">
                        <BaseIcon path="mdiChartBar" w="w-5" h="h-5" :size="18" />
                        <span>{{ artifact?.title || "AI Chart" }}</span>
                    </div>
                    <button
                        type="button"
                        class="ai-link-btn inline-flex items-center gap-2 rounded-lg px-3 py-2 text-sm"
                        @click="backToChat"
                    >
                        <BaseIcon path="mdiArrowLeft" w="w-4" h="h-4" :size="16" />
                        Back to chat
                    </button>
                </div>
                <div class="p-4">
                    <div v-if="artifact" class="w-full h-[360px]">
                        <canvas ref="chartCanvasEl"></canvas>
                    </div>
                    <div v-else class="ai-muted-text text-sm">
                        Loading chart...
                    </div>
                </div>
            </div>

            <div
                v-else
                class="ai-chat-panel w-full h-[78vh] border shadow rounded-xl overflow-hidden flex flex-col"
            >
                <div class="ai-chat-header px-4 py-3 border-b flex items-center justify-between">
                    <div class="flex items-center gap-2 font-semibold">
                        <BaseIcon path="mdiRobot" w="w-5" h="h-5" :size="18" />
                        <span>AI Chat</span>
                    </div>
                    <div class="ai-muted-text text-sm">
                        Try: inventory summary, putaway summary, help
                    </div>
                </div>

                <div class="ai-chat-body relative flex-1 overflow-hidden">
                    <div ref="listEl" class="chat-scrollbar h-full overflow-auto p-4 space-y-4">
                        <div v-if="messages.length === 0" class="ai-muted-text text-sm">
                            No messages yet.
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
                                    <template v-if="item.message.role !== 'user' && extractChartLink(item.message.content)">
                                        <div class="whitespace-pre-wrap break-words">
                                            {{ extractChartLink(item.message.content).text }}
                                        </div>
                                        <button
                                            type="button"
                                            class="ai-link-btn mt-3 inline-flex items-center gap-2 rounded-lg px-3 py-2 text-sm"
                                            @click="showChartFromUrl(extractChartLink(item.message.content).url)"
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
                </div>

                <div class="ai-chat-input p-3 border-t flex gap-3 items-center">
                    <input
                        ref="inputEl"
                        v-model="input"
                        type="text"
                        class="ai-text-input flex-1 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                        placeholder="Write your message..."
                        @keydown.enter.prevent="send"
                    />
                    <button
                        type="button"
                        class="ai-send-btn w-12 h-12 rounded-full flex items-center justify-center disabled:opacity-60"
                        :disabled="loading || input.trim().length === 0"
                        @click="send"
                    >
                        <BaseIcon path="mdiSend" w="w-5" h="h-5" :size="18" />
                    </button>
                </div>
            </div>
        </div>
    </WmsLayout>
</template>

<style scoped>
.ai-chat-panel,
.ai-chart-panel {
    background-color: var(--wms-bg-secondary);
    border-color: var(--wms-border-color);
    color: var(--wms-text-primary);
    box-shadow: var(--wms-shadow-lg);
}

.ai-chat-header {
    background-color: var(--wms-bg-secondary);
    border-color: var(--wms-divider);
    color: var(--wms-text-primary);
}

.ai-chat-body {
    position: relative;
    z-index: 0;
}

.ai-chat-input {
    background-color: var(--wms-bg-secondary);
    border-color: var(--wms-divider);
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
    border: 1px solid var(--wms-border-color);
    color: var(--wms-text-primary);
    border-radius: 999px;
}

.ai-text-input::placeholder {
    color: var(--wms-text-secondary);
}

.ai-send-btn {
    background-color: var(--wms-accent-primary);
    color: #fff;
}

.ai-send-btn:hover {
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

.chat-scrollbar::-webkit-scrollbar {
    width: 12px;
    height: 12px;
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
</style>
