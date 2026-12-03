<div class="relative" wire:poll.15s>
    <button
        type="button"
        wire:click="toggle"
        data-testid="btn-notification-bell"
        class="relative p-2 rounded-xl text-slate-500 hover:text-slate-700 hover:bg-slate-100 transition cursor-pointer"
        aria-label="Notifikasi"
    >
        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
        </svg>
        @if ($unreadCount > 0)
            <span data-testid="notif-unread-badge" class="absolute -top-0.5 -right-0.5 min-w-5 h-5 px-1 rounded-full bg-red-500 text-white text-[10px] font-bold flex items-center justify-center">
                {{ $unreadCount > 99 ? '99+' : $unreadCount }}
            </span>
        @endif
    </button>

    @if ($open)
        <div class="absolute right-0 mt-2 w-84 bg-white rounded-2xl shadow-xl border border-slate-100 overflow-hidden z-40" data-testid="notif-dropdown">
            <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between gap-2">
                <div>
                    <p class="text-xs font-bold text-slate-800">Pusat Notifikasi</p>
                    <p class="text-[11px] text-slate-500">{{ $unreadCount }} belum dibaca</p>
                </div>
                @if ($unreadCount > 0)
                    <button type="button" wire:click="markAllAsRead" data-testid="btn-mark-all-read"
                            class="text-[11px] font-semibold text-[#1976D2] hover:text-[#0D47A1] cursor-pointer">
                        Tandai semua dibaca
                    </button>
                @endif
            </div>
            <div class="max-h-80 overflow-y-auto divide-y divide-slate-100">
                @forelse ($notifications as $notif)
                    <div class="px-4 py-3 text-xs {{ is_null($notif->read_at) ? 'bg-blue-50/60' : 'bg-white' }}">
                        <div class="flex items-start justify-between gap-2">
                            <p class="font-bold text-slate-800">{{ $notif->data['title'] ?? 'Pemberitahuan Sistem' }}</p>
                            @if (is_null($notif->read_at))
                                <button type="button" wire:click="markAsRead('{{ $notif->id }}')" class="text-[10px] text-[#1976D2] font-semibold shrink-0 cursor-pointer">
                                    Dibaca
                                </button>
                            @endif
                        </div>
                        <p class="text-slate-600 mt-0.5 leading-relaxed">{{ $notif->data['message'] ?? '' }}</p>
                        <div class="flex items-center justify-between mt-1.5">
                            <span class="text-[10px] text-slate-400">{{ $notif->created_at->diffForHumans() }}</span>
                            @if (! empty($notif->data['url']))
                                <a href="{{ $notif->data['url'] }}" wire:click="markAsRead('{{ $notif->id }}')" class="text-[11px] font-semibold text-[#1976D2] hover:underline">
                                    Lihat &rarr;
                                </a>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="px-4 py-8 text-center text-xs text-slate-400">
                        Belum ada notifikasi.
                    </div>
                @endforelse
            </div>
        </div>
    @endif
</div>
