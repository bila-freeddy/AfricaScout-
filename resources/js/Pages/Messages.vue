<script setup>
import { useI18n } from '@/i18n'
const { locale, t } = useI18n()
import LocaleSwitcher from '@/Components/LocaleSwitcher.vue'
import { ref, computed, onMounted, onBeforeUnmount, nextTick } from 'vue';
import axios from 'axios';

const conversations = ref([]);
const activeConversationId = ref(null);
const messages = ref([]);
const draft = ref('');

const loadingConversations = ref(false);
const loadingMessages = ref(false);
const sending = ref(false);
const errorMessage = ref('');
const currentUserId = ref(null);

const messagesContainer = ref(null);
let pollTimer = null;

function buildAuthHeaders() {
  const token =
    localStorage.getItem('auth_token') ||
    localStorage.getItem('token') ||
    '';

  return token
    ? { Authorization: `Bearer ${token}`, Accept: 'application/json' }
    : { Accept: 'application/json' };
}

const api = axios.create({
  baseURL: '/web',
  withCredentials: true,
});

const activeConversation = computed(() =>
  conversations.value.find((c) => c.id === activeConversationId.value) || null
);

function conversationTitle(conv) {
  if (!conv) return t('messages.conversation_fallback');
  if (conv.title) return conv.title;

  const other =
    conv.other_user ||
    conv.participant ||
    (Array.isArray(conv.participants)
      ? conv.participants.find((u) => u.id !== currentUserId.value)
      : null);

  return other?.name || conv.player?.full_name || `Conversation #${conv.id}`;
}

function messageBody(msg) {
  return msg.body ?? msg.content ?? msg.message ?? '';
}

function isMine(msg) {
  const senderId = msg.sender_id ?? msg.user_id ?? msg.sender?.id;
  return currentUserId.value !== null && senderId === currentUserId.value;
}

function formatTime(dateStr) {
  if (!dateStr) return '';
  const d = new Date(dateStr);
  if (Number.isNaN(d.getTime())) return '';
  return d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
}

async function scrollToBottom() {
  await nextTick();
  if (messagesContainer.value) {
    messagesContainer.value.scrollTop = messagesContainer.value.scrollHeight;
  }
}

async function fetchMe() {
  try {
    const { data } = await api.get('/auth/me', { headers: buildAuthHeaders() });
    currentUserId.value = data?.user?.id ?? data?.data?.id ?? data?.id ?? null;
  } catch {
    // Fallback silencieux si l'auth passe uniquement par cookie de session
  }
}

async function fetchConversations(selectFirstIfEmpty = false) {
  loadingConversations.value = true;
  errorMessage.value = '';
  try {
    const { data } = await api.get('/conversations', { headers: buildAuthHeaders() });
    const list = Array.isArray(data) ? data : (data.data ?? []);
    conversations.value = list;

    if (selectFirstIfEmpty && !activeConversationId.value && list.length > 0) {
      await selectConversation(list[0].id);
    }
  } catch (err) {
    errorMessage.value =
      err.response?.data?.message || 'Impossible de charger les conversations.';
  } finally {
    loadingConversations.value = false;
  }
}

async function fetchMessages(conversationId, silent = false) {
  if (!conversationId) return;
  if (!silent) loadingMessages.value = true;

  try {
    const { data } = await api.get(`/conversations/${conversationId}/messages`, {
      headers: buildAuthHeaders(),
    });
    messages.value = Array.isArray(data) ? data : (data.data ?? []);
    await scrollToBottom();
  } catch (err) {
    if (!silent) {
      errorMessage.value =
        err.response?.data?.message || 'Impossible de charger les messages.';
    }
  } finally {
    if (!silent) loadingMessages.value = false;
  }
}

async function selectConversation(conversationId) {
  activeConversationId.value = conversationId;
  errorMessage.value = '';
  await fetchMessages(conversationId);
}

async function sendMessage() {
  const body = draft.value.trim();
  if (!body || !activeConversationId.value || sending.value) return;

  sending.value = true;
  errorMessage.value = '';

  try {
    const { data } = await api.post(
      `/conversations/${activeConversationId.value}/messages`,
      { body },
      { headers: buildAuthHeaders() }
    );
    const created = data?.data ?? data;
    if (created && created.id) {
      messages.value.push(created);
    } else {
      await fetchMessages(activeConversationId.value, true);
    }
    draft.value = '';
    await scrollToBottom();
    await fetchConversations(false);
  } catch (err) {
    errorMessage.value =
      err.response?.data?.message || "Échec de l'envoi du message.";
  } finally {
    sending.value = false;
  }
}

function onKeydown(e) {
  if (e.key === 'Enter' && !e.shiftKey) {
    e.preventDefault();
    sendMessage();
  }
}

onMounted(async () => {
  await fetchMe();
  await fetchConversations(true);

  pollTimer = setInterval(() => {
    if (activeConversationId.value) {
      fetchMessages(activeConversationId.value, true);
    }
  }, 6000);
});

onBeforeUnmount(() => {
  if (pollTimer) clearInterval(pollTimer);
});
</script>

<template>
  <div class="min-h-screen bg-slate-50 text-slate-900">
    <div class="mx-auto max-w-6xl px-4 py-6">
      <div class="mb-4 flex items-center justify-between">
        <div>
          <h1 class="text-2xl font-bold tracking-tight">{{ t('messages.title') }}</h1>
          <p class="text-sm text-slate-500">
            Échanges liés à vos demandes de contact AfricaScout
          </p>
        </div>
        <button
          type="button"
          class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium hover:bg-slate-100"
          @click="fetchConversations(false)"
        >
          {{ t('messages.refresh') }}
        </button>
        <LocaleSwitcher />
      </div>

      <div
        v-if="errorMessage"
        class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-2.5 text-sm text-red-700"
      >
        {{ errorMessage }}
      </div>

      <div class="grid h-[72vh] grid-cols-1 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm md:grid-cols-3">
        <aside class="flex flex-col border-b border-slate-200 md:border-b-0 md:border-r">
          <div class="border-b border-slate-100 px-4 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500">
            {{ t('messages.conversations') }} ({{ conversations.length }})
          </div>

          <div v-if="loadingConversations" class="p-4 text-sm text-slate-500">
            Chargement...
          </div>

          <div v-else-if="conversations.length === 0" class="p-6 text-sm text-slate-500">
            {{ t('messages.empty_conversations') }}
          </div>

          <ul v-else class="flex-1 divide-y divide-slate-100 overflow-y-auto">
            <li v-for="conv in conversations" :key="conv.id">
              <button
                type="button"
                class="w-full px-4 py-3 text-left transition hover:bg-slate-50"
                :class="conv.id === activeConversationId ? 'bg-emerald-50/80' : ''"
                @click="selectConversation(conv.id)"
              >
                <div class="flex items-center justify-between gap-2">
                  <span class="truncate font-medium text-slate-900">
                    {{ conversationTitle(conv) }}
                  </span>
                  <span class="shrink-0 text-xs text-slate-400">
                    {{ formatTime(conv.last_message_at || conv.updated_at) }}
                  </span>
                </div>
                <p class="mt-1 truncate text-xs text-slate-500">
                  {{ conv.last_message?.body || conv.last_message_preview || 'Ouvrir la discussion' }}
                </p>
              </button>
            </li>
          </ul>
        </aside>

        <section class="flex flex-col md:col-span-2">
          <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3.5">
            <div class="font-semibold text-slate-900">
              {{ activeConversation ? conversationTitle(activeConversation) : t('messages.select_conversation') }}
            </div>
            <span
              v-if="activeConversation?.original_language || activeConversation?.locale"
              class="rounded bg-slate-100 px-2 py-0.5 text-xs uppercase text-slate-600"
            >
              {{ activeConversation.original_language || activeConversation.locale }}
            </span>
          </div>

          <div
            ref="messagesContainer"
            class="flex-1 space-y-3 overflow-y-auto bg-slate-50/60 p-5"
          >
            <div v-if="!activeConversationId" class="flex h-full items-center justify-center text-sm text-slate-400">
              Choisissez une conversation à gauche pour voir les messages.
            </div>

            <div v-else-if="loadingMessages" class="text-sm text-slate-500">
              Chargement des messages...
            </div>

            <div v-else-if="messages.length === 0" class="text-sm text-slate-400">
              {{ t('messages.empty_messages') }}
            </div>

            <template v-else>
              <div
                v-for="msg in messages"
                :key="msg.id"
                class="flex"
                :class="isMine(msg) ? 'justify-end' : 'justify-start'"
              >
                <div
                  class="max-w-[75%] rounded-2xl px-4 py-2.5 text-sm shadow-xs"
                  :class="
                    isMine(msg)
                      ? 'bg-emerald-600 text-white'
                      : 'border border-slate-200 bg-white text-slate-800'
                  "
                >
                  <p class="whitespace-pre-wrap break-words">{{ messageBody(msg) }}</p>
                  <div
                    class="mt-1 flex items-center justify-end gap-2 text-[11px]"
                    :class="isMine(msg) ? 'text-emerald-100' : 'text-slate-400'"
                  >
                    <span v-if="msg.original_language">{{ msg.original_language.toUpperCase() }}</span>
                    <span>{{ formatTime(msg.created_at) }}</span>
                  </div>
                </div>
              </div>
            </template>
          </div>

          <form
            class="flex items-end gap-2 border-t border-slate-200 bg-white p-3.5"
            @submit.prevent="sendMessage"
          >
            <textarea
              v-model="draft"
              rows="2"
              :disabled="!activeConversationId || sending"
              :placeholder="t('messages.placeholder')"
              class="flex-1 resize-none rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-emerald-600 focus:outline-none disabled:bg-slate-100"
              @keydown="onKeydown"
            />
            <button
              type="submit"
              :disabled="!activeConversationId || sending || !draft.trim()"
              class="rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50"
            >
              {{ sending ? t('messages.sending') : t('messages.send') }}
            </button>
          </form>
        </section>
      </div>
    </div>
  </div>
</template>
