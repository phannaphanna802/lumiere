<div x-data="supportChat('{{ route('support.chat') }}')" class="fixed bottom-5 right-5 z-[70] font-sans">
    <section x-cloak x-show="open" x-transition.origin.bottom.right
        class="mb-3 flex h-[min(34rem,calc(100dvh-7rem))] w-[min(23rem,calc(100vw-2.5rem))] flex-col overflow-hidden rounded-2xl border border-line bg-white shadow-[0_20px_70px_-20px_rgb(11_19_32_/_0.45)]"
        role="dialog" aria-label="Customer support chat">
        <header class="flex items-center justify-between bg-espresso px-4 py-3 text-ivory">
            <div>
                <p class="font-medium">Customer care</p>
                <p class="text-xs text-ivory/70">Ask us about products, delivery, or returns</p>
            </div>
            <button type="button" @click="open = false" class="grid size-9 place-items-center rounded-full hover:bg-white/10" aria-label="Close chat">
                <x-icon name="x" :size="18" />
            </button>
        </header>
        <div x-ref="messages" class="flex-1 space-y-3 overflow-y-auto bg-ivory/60 p-4" aria-live="polite">
            <template x-for="(item, index) in messages" :key="index">
                <div class="flex" :class="item.role === 'user' ? 'justify-end' : 'justify-start'">
                    <p class="max-w-[88%] whitespace-pre-wrap rounded-2xl px-3.5 py-2.5 text-sm leading-relaxed"
                       :class="item.role === 'user' ? 'rounded-br-md bg-espresso text-ivory' : 'rounded-bl-md border border-line bg-white text-espresso' "
                       x-text="item.text"></p>
                </div>
            </template>
            <p x-show="busy" class="text-xs text-ink-soft" role="status">Finding an answer…</p>
        </div>
        <form @submit.prevent="send" class="border-t border-line bg-white p-3">
            <label for="support-chat-message" class="sr-only">Your message</label>
            <div class="flex items-end gap-2">
                <textarea id="support-chat-message" x-model="draft" @keydown.enter="if (!$event.shiftKey) { $event.preventDefault(); send(); }"
                    maxlength="1000" rows="1" placeholder="Write your question…" :disabled="busy"
                    class="min-h-11 max-h-28 min-w-0 flex-1 resize-y rounded-xl border border-line bg-white px-3 py-2.5 text-sm text-espresso outline-none focus:border-champagne-deep disabled:opacity-60"></textarea>
                <button type="submit" :disabled="busy || !draft.trim()" class="grid size-11 shrink-0 place-items-center rounded-xl bg-espresso text-ivory transition hover:bg-champagne-deep disabled:opacity-50" aria-label="Send message">
                    <x-icon name="arrow-up-right" :size="18" />
                </button>
            </div>
            <p class="mt-2 text-[0.65rem] text-ink-faint">AI answers may be imperfect. For important details, contact our team.</p>
        </form>
    </section>
    <button type="button" @click="open = !open" :aria-expanded="open.toString()" aria-label="Chat with customer care"
        class="ml-auto flex h-14 items-center gap-2 rounded-full bg-espresso px-5 text-sm font-medium text-ivory shadow-soft transition hover:-translate-y-0.5 hover:bg-champagne-deep">
        <x-icon name="message" :size="19" />
        <span x-text="open ? 'Close chat' : 'Chat with us'"></span>
    </button>
</div>
