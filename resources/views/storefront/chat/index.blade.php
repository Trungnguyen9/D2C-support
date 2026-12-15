<x-layouts.storefront :tenant="$tenant" title="Support Chat">
    <div class="grid grid-cols-1 md:grid-cols-4 gap-5 h-[72vh]">
        <div class="bg-white border border-zinc-200 rounded-lg flex flex-col overflow-hidden">
            <div class="p-3 border-b border-zinc-200 flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Conversations</span>
                <form method="POST" action="{{ route('storefront.chat.store', $tenant) }}">
                    @csrf
                    <button type="submit" class="text-xs font-medium text-[#0F4C5C] hover:underline">+ New Chat</button>
                </form>
            </div>
            <div class="flex-1 overflow-y-auto divide-y divide-zinc-100">
                @forelse ($conversations as $conv)
                    <a href="{{ route('storefront.chat.index', ['tenant' => $tenant, 'conversation' => $conv->id]) }}"
                        class="block p-3 hover:bg-zinc-50 {{ $activeConversation?->id === $conv->id ? 'bg-[#E6F0F2]' : '' }}">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-medium truncate">{{ $conv->subject ?? 'Support #' . $conv->id }}</span>
                            <x-ui.badge :status="$conv->status" />
                        </div>
                        <p class="mt-1 text-[11px] text-zinc-500">{{ $conv->last_message_at?->diffForHumans() ?? 'Just now' }}</p>
                    </a>
                @empty
                    <p class="p-4 text-xs text-zinc-500">Click "+ New Chat" to start talking with our AI assistant.</p>
                @endforelse
            </div>
        </div>

        <div class="md:col-span-3 bg-white border border-zinc-200 rounded-lg flex flex-col overflow-hidden"
            @if ($activeConversation)
            x-data="{
                messages: {{ Js::from($messages->map(fn ($m) => ['id' => $m->id, 'sender_type' => $m->sender_type, 'body' => $m->body, 'created_at' => $m->created_at?->format('H:i')])) }},
                status: '{{ $activeConversation->status }}',
                draft: '',
                sending: false,
                errorMessage: '',
                async poll() {
                    try {
                        const lastId = this.messages.length ? this.messages[this.messages.length - 1].id : 0;
                        const res = await fetch('{{ route('storefront.chat.messages', [$tenant, $activeConversation]) }}?after_id=' + lastId, { headers: { 'Accept': 'application/json' } });
                        if (!res.ok) {
                            this.errorMessage = 'Unable to refresh this conversation. Please reload the page and try again.';
                            return;
                        }
                        const data = await res.json();
                        this.errorMessage = '';
                        this.status = data.status;
                        if (data.messages.length) {
                            this.messages.push(...data.messages);
                            this.$nextTick(() => { this.$refs.scrollBox.scrollTop = this.$refs.scrollBox.scrollHeight; });
                        }
                    } catch {
                        this.errorMessage = 'Connection lost. Your conversation will retry shortly.';
                    }
                },
                async send() {
                    if (!this.draft.trim() || this.sending) return;
                    this.sending = true;
                    const body = this.draft;
                    this.draft = '';
                    try {
                        const response = await fetch('{{ route('storefront.chat.send', [$tenant, $activeConversation]) }}', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json' },
                            body: JSON.stringify({ body })
                        });
                        if (!response.ok) throw new Error('Message request failed');
                        this.errorMessage = '';
                        await this.poll();
                    } catch {
                        this.draft = this.draft || body;
                        this.errorMessage = 'Your message could not be sent. Please try again.';
                    } finally {
                        this.sending = false;
                    }
                },
                init() {
                    this.$nextTick(() => { this.$refs.scrollBox.scrollTop = this.$refs.scrollBox.scrollHeight; });
                    setInterval(() => this.poll(), 2500);
                }
            }"
            @endif>
            @if ($activeConversation)
                <div class="px-5 py-3 border-b border-zinc-200 flex items-center justify-between bg-[#F8F7F4]">
                    <div class="flex items-center gap-3">
                        <span class="text-sm font-semibold">{{ $activeConversation->subject }}</span>
                        <span class="text-xs px-2 py-0.5 rounded bg-white border border-zinc-200" x-text="status.replace('_', ' ')"></span>
                    </div>
                    @if ($activeConversation->status === 'ai_active')
                        <form method="POST" action="{{ route('storefront.chat.handoff', [$tenant, $activeConversation]) }}">
                            @csrf
                            <button type="submit" class="text-xs font-medium text-amber-800 border border-amber-200 bg-amber-50 px-2.5 py-1 rounded-md hover:bg-amber-100">Request Human Staff</button>
                        </form>
                    @endif
                </div>

                <p x-cloak x-show="errorMessage" role="alert" class="border-b border-amber-200 bg-amber-50 px-5 py-2 text-sm text-amber-900" x-text="errorMessage"></p>

                <div x-ref="scrollBox" class="flex-1 p-5 overflow-y-auto space-y-3 bg-[#F8F7F4]">
                    <template x-for="msg in messages" :key="msg.id">
                        <div :class="{
                            'flex justify-end': msg.sender_type === 'customer',
                            'flex justify-start': msg.sender_type === 'ai' || msg.sender_type === 'staff',
                            'flex justify-center': msg.sender_type === 'system'
                        }">
                            <template x-if="msg.sender_type === 'system'">
                                <span class="text-[11px] text-zinc-500 bg-zinc-200/70 px-3 py-1 rounded-full" x-text="msg.body"></span>
                            </template>
                            <template x-if="msg.sender_type !== 'system'">
                                <div :class="msg.sender_type === 'customer' ? 'bg-[#0F4C5C] text-white' : (msg.sender_type === 'ai' ? 'bg-[#F1EFEA] text-zinc-900 border border-zinc-200' : 'bg-white text-zinc-900 border border-sky-200')"
                                    class="max-w-[75%] rounded-lg px-4 py-2.5 text-sm">
                                    <p class="text-[10px] uppercase tracking-wider opacity-70 mb-1" x-text="msg.sender_type === 'customer' ? 'You' : (msg.sender_type === 'ai' ? 'AI Assistant' : 'Support Staff')"></p>
                                    <p class="whitespace-pre-line" x-text="msg.body"></p>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>

                <form @submit.prevent="send" class="p-3 border-t border-zinc-200 bg-white flex gap-2">
                    <input type="text" x-model="draft" placeholder="Type your message..." :disabled="status === 'closed'" class="flex-1 rounded-md border border-zinc-300 px-3 py-2 text-sm focus:border-[#0F4C5C] focus:outline-none">
                    <button type="submit" :disabled="sending || status === 'closed'" class="rounded-md bg-[#0F4C5C] px-4 py-2 text-sm font-medium text-white hover:bg-[#0B3B47] disabled:opacity-50">
                        <span x-show="!sending">Send</span>
                        <span x-show="sending">Sending...</span>
                    </button>
                </form>
            @else
                <div class="flex-1 flex items-center justify-center text-sm text-zinc-500">
                    Select or start a conversation to begin.
                </div>
            @endif
        </div>
    </div>
</x-layouts.storefront>

