<x-layouts.workspace title="Support Inbox">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 h-[80vh]">
        {{-- Left Pane: Conversation List --}}
        <div class="lg:col-span-3 bg-white border border-zinc-200 rounded-lg flex flex-col overflow-hidden">
            <div class="p-3 border-b border-zinc-200 flex flex-wrap gap-1 text-[11px]">
                @foreach (['' => 'All', 'waiting_human' => 'Waiting', 'human_active' => 'Active', 'ai_active' => 'AI', 'closed' => 'Closed'] as $st => $lbl)
                    <a href="{{ route('workspace.inbox.index', $st ? ['status' => $st] : []) }}" class="px-2 py-1 rounded {{ ($statusFilter ?? '') === $st ? 'bg-[#0F4C5C] text-white' : 'bg-zinc-100 text-zinc-700' }}">{{ $lbl }}</a>
                @endforeach
            </div>
            <div class="flex-1 overflow-y-auto divide-y divide-zinc-100">
                @forelse ($conversations as $conv)
                    <a href="{{ route('workspace.inbox.index', array_filter(['status' => $statusFilter, 'conversation' => $conv->id])) }}"
                        class="block p-3 hover:bg-zinc-50 {{ $activeConversation?->id === $conv->id ? 'bg-[#E6F0F2]' : '' }}">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-semibold truncate">{{ $conv->customerProfile?->full_name ?? 'Customer' }}</span>
                            <x-ui.badge :status="$conv->status" />
                        </div>
                        <p class="mt-1 text-xs text-zinc-500 truncate">{{ $conv->subject ?? 'Conversation #' . $conv->id }}</p>
                    </a>
                @empty
                    <p class="p-4 text-xs text-zinc-500">No conversations found.</p>
                @endforelse
            </div>
        </div>

        {{-- Center Pane: Message Thread --}}
        <div class="lg:col-span-6 bg-white border border-zinc-200 rounded-lg flex flex-col overflow-hidden"
            @if ($activeConversation)
            x-data="{
                messages: {{ Js::from($messages->map(fn ($m) => ['id' => $m->id, 'sender_type' => $m->sender_type, 'body' => $m->body])) }},
                draft: '',
                async poll() {
                    const lastId = this.messages.length ? this.messages[this.messages.length - 1].id : 0;
                    const res = await fetch('{{ route('workspace.inbox.messages', $activeConversation) }}?after_id=' + lastId);
                    if (res.ok) {
                        const data = await res.json();
                        if (data.messages.length) {
                            this.messages.push(...data.messages);
                            this.$nextTick(() => { this.$refs.box.scrollTop = this.$refs.box.scrollHeight; });
                        }
                    }
                },
                async send() {
                    if (!this.draft.trim()) return;
                    const body = this.draft;
                    this.draft = '';
                    await fetch('{{ route('workspace.inbox.send', $activeConversation) }}', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json' },
                        body: JSON.stringify({ body })
                    });
                    await this.poll();
                },
                init() {
                    this.$nextTick(() => { this.$refs.box.scrollTop = this.$refs.box.scrollHeight; });
                    setInterval(() => this.poll(), 2500);
                }
            }"
            @endif>
            @if ($activeConversation)
                <div class="px-4 py-3 border-b border-zinc-200 flex items-center justify-between bg-[#F8F7F4]">
                    <div>
                        <p class="text-sm font-semibold">{{ $activeConversation->customerProfile?->full_name }}</p>
                        @if ($activeConversation->handoff_reason)
                            <p class="text-[11px] text-amber-800">Handoff: {{ $activeConversation->handoff_reason }}</p>
                        @endif
                    </div>
                    <div class="flex items-center gap-2">
                        @if (in_array($activeConversation->status, ['ai_active', 'waiting_human'], true))
                            <form method="POST" action="{{ route('workspace.inbox.takeover', $activeConversation) }}">
                                @csrf
                                <button type="submit" class="rounded-md bg-[#0F4C5C] px-3 py-1.5 text-xs font-medium text-white">Take Over</button>
                            </form>
                        @endif
                        @if ($activeConversation->status !== 'closed')
                            <form method="POST" action="{{ route('workspace.inbox.close', $activeConversation) }}">
                                @csrf
                                <button type="submit" class="rounded-md border border-zinc-300 bg-white px-3 py-1.5 text-xs text-zinc-700">Close</button>
                            </form>
                        @endif
                    </div>
                </div>
                <div x-ref="box" class="flex-1 p-4 overflow-y-auto space-y-3 bg-[#F8F7F4]">
                    <template x-for="msg in messages" :key="msg.id">
                        <div :class="msg.sender_type === 'staff' ? 'flex justify-end' : (msg.sender_type === 'system' ? 'flex justify-center' : 'flex justify-start')">
                            <template x-if="msg.sender_type === 'system'">
                                <span class="text-[11px] text-zinc-500 bg-zinc-200/70 px-3 py-1 rounded-full" x-text="msg.body"></span>
                            </template>
                            <template x-if="msg.sender_type !== 'system'">
                                <div :class="msg.sender_type === 'staff' ? 'bg-[#0F4C5C] text-white' : (msg.sender_type === 'ai' ? 'bg-[#F1EFEA] border border-zinc-200' : 'bg-white border border-zinc-200')"
                                    class="max-w-[78%] rounded-lg px-3.5 py-2 text-sm">
                                    <p class="text-[10px] uppercase tracking-wider opacity-70 mb-0.5" x-text="msg.sender_type"></p>
                                    <p class="whitespace-pre-line" x-text="msg.body"></p>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>
                <form @submit.prevent="send" class="p-3 border-t border-zinc-200 flex gap-2">
                    <input type="text" x-model="draft" placeholder="Reply as support staff..." class="flex-1 rounded-md border border-zinc-300 px-3 py-2 text-sm">
                    <button type="submit" class="rounded-md bg-[#0F4C5C] px-4 py-2 text-sm font-medium text-white">Send</button>
                </form>
            @else
                <div class="flex-1 flex items-center justify-center text-sm text-zinc-500">Select a conversation.</div>
            @endif
        </div>

        {{-- Right Pane: Customer Context --}}
        <div class="lg:col-span-3 bg-white border border-zinc-200 rounded-lg p-4 overflow-y-auto space-y-5">
            @if ($activeConversation)
                <div>
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Customer</h2>
                    <p class="mt-2 text-sm font-medium">{{ $activeConversation->customerProfile?->full_name }}</p>
                    <p class="text-xs text-zinc-500">{{ $activeConversation->customerProfile?->phone ?? 'No phone' }}</p>
                </div>
                <div>
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Recent Orders</h2>
                    <div class="mt-2 space-y-2 text-xs">
                        @forelse ($customerOrders as $order)
                            <div class="p-2 rounded border border-zinc-200 flex justify-between items-center">
                                <a href="{{ route('workspace.orders.show', $order) }}" class="font-mono text-[#0F4C5C] hover:underline">{{ $order->order_number }}</a>
                                <x-ui.badge :status="$order->status" />
                            </div>
                        @empty
                            <p class="text-zinc-400">No orders.</p>
                        @endforelse
                    </div>
                </div>
                <div>
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Create Ticket</h2>
                    <form method="POST" action="{{ route('workspace.tickets.store') }}" class="mt-2 space-y-2">
                        @csrf
                        <input type="hidden" name="customer_profile_id" value="{{ $activeConversation->customer_profile_id }}">
                        <input type="hidden" name="conversation_id" value="{{ $activeConversation->id }}">
                        <input type="text" name="subject" placeholder="Ticket subject" required class="w-full rounded border border-zinc-300 px-2 py-1.5 text-xs">
                        <select name="priority" class="w-full rounded border border-zinc-300 px-2 py-1.5 text-xs">
                            <option value="medium">Medium</option>
                            <option value="high">High</option>
                            <option value="urgent">Urgent</option>
                            <option value="low">Low</option>
                        </select>
                        <textarea name="description" rows="2" placeholder="Issue details..." required class="w-full rounded border border-zinc-300 px-2 py-1.5 text-xs"></textarea>
                        <button type="submit" class="w-full rounded bg-zinc-900 px-3 py-1.5 text-xs font-medium text-white">Create Ticket</button>
                    </form>
                </div>
            @endif
        </div>
    </div>
</x-layouts.workspace>

