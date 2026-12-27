<div>
    <flux:modal :closable="false" scroll="body" name="account-switcher-modal" class="md:w-96 !rounded-3xl">
        <div class="space-y-4">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <flux:heading size="lg">Ganti Akun</flux:heading>
                    <flux:description>
                        Berpindah antar akun yang sudah login tanpa keluar-masuk.
                    </flux:description>
                </div>
                <flux:modal.close>
                    <flux:button variant="ghost" size="sm" icon="x-mark" class="shrink-0" />
                </flux:modal.close>
            </div>

            <!-- Daftar Akun Tersimpan -->
            <div class="bg-white dark:bg-white/5 rounded-3xl border border-zinc-200 dark:border-white/10 shadow-xs overflow-hidden divide-y divide-zinc-200/70 dark:divide-white/10">
                @foreach ($this->savedAccounts as $acc)
                    @php
                        $isCurrent = $acc->id === auth()->id();
                        $roleLabel = $acc->roles->pluck('name')->map(fn ($r) => \Illuminate\Support\Str::headline($r))->implode(', ');
                    @endphp
                    <div wire:key="switch-acc-{{ $acc->id }}"
                        class="flex items-center gap-3 px-4 py-3 transition-colors {{ $isCurrent ? 'bg-emerald-500/[0.06]' : 'hover:bg-zinc-50 dark:hover:bg-white/[0.04]' }}">
                        <button type="button" wire:click="switchAccount({{ $acc->id }})"
                            class="flex-1 min-w-0 flex items-center gap-3 text-left cursor-pointer">
                            <flux:avatar size="sm" :src="$acc->avatarUrl()" :name="$acc->name" :initials="$acc->initials()" class="shrink-0" />
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-1.5">
                                    <span class="text-[14px] font-semibold text-zinc-900 dark:text-white truncate">{{ $acc->name }}</span>
                                    @if ($isCurrent)
                                        <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0" title="Akun Aktif"></span>
                                    @endif
                                </div>
                                <div class="text-xs text-zinc-500 dark:text-zinc-400 truncate">{{ $acc->email }}</div>
                                @if ($roleLabel)
                                    <div class="text-[10px] font-medium text-emerald-600 dark:text-emerald-400 mt-0.5 truncate">{{ $roleLabel }}</div>
                                @endif
                            </div>
                        </button>

                        @if ($isCurrent)
                            <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 shrink-0">
                                Aktif
                            </span>
                        @else
                            <button type="button" wire:click="removeAccount({{ $acc->id }})"
                                title="Hapus dari daftar"
                                class="w-7 h-7 rounded-full flex items-center justify-center text-zinc-400 hover:text-rose-500 hover:bg-rose-500/10 transition-colors shrink-0 cursor-pointer">
                                <flux:icon.x-mark class="w-4 h-4" />
                            </button>
                        @endif
                    </div>
                @endforeach
            </div>

            <!-- Form Tambah Akun -->
            @if ($showAddForm)
                <form wire:submit="addAccount" class="space-y-3">
                    <div class="bg-white dark:bg-white/5 rounded-3xl border border-zinc-200 dark:border-white/10 shadow-xs overflow-hidden">
                        <label class="flex items-center px-4 py-1.5 relative cursor-text">
                            <span class="text-[14px] font-medium text-zinc-900 dark:text-white w-1/3 shrink-0 py-2">Email</span>
                            <input type="email" wire:model="email" placeholder="nama@email.com" autocomplete="username"
                                class="w-full bg-transparent border-none outline-none focus:ring-0 text-[14px] text-zinc-900 dark:text-white placeholder-zinc-400 px-0 py-2 text-right" />
                            <div class="absolute bottom-0 right-4 left-4 h-px bg-zinc-200 dark:bg-white/10"></div>
                        </label>
                        <x-error-ios name="email" />

                        <label class="flex items-center px-4 py-1.5 cursor-text" x-data="{ showPw: false }">
                            <span class="text-[14px] font-medium text-zinc-900 dark:text-white w-1/3 shrink-0 py-2">Password</span>
                            <div class="flex-1 flex items-center gap-1.5">
                                <input :type="showPw ? 'text' : 'password'" wire:model="password" placeholder="Masukkan password" autocomplete="current-password"
                                    class="w-full bg-transparent border-none outline-none focus:ring-0 text-[14px] text-zinc-900 dark:text-white placeholder-zinc-400 px-0 py-2 text-right" />
                                <button type="button" @click.prevent="showPw = !showPw" tabindex="-1"
                                    class="text-zinc-400 hover:text-zinc-600 dark:hover:text-zinc-200 p-1 shrink-0 cursor-pointer">
                                    <flux:icon.eye x-show="!showPw" class="w-4 h-4" />
                                    <flux:icon.eye-slash x-show="showPw" x-cloak class="w-4 h-4" />
                                </button>
                            </div>
                        </label>
                        <x-error-ios name="password" />
                    </div>

                    <div class="flex flex-col gap-2">
                        <flux:button type="submit" variant="primary" icon="user-plus" class="!rounded-full w-full">
                            Masuk &amp; Tambahkan Akun
                        </flux:button>
                        <flux:button type="button" wire:click="toggleAddForm" variant="outline" class="!rounded-full w-full">
                            Batal
                        </flux:button>
                    </div>
                </form>
            @else
                <flux:button type="button" wire:click="toggleAddForm" variant="outline" icon="user-plus" class="!rounded-full w-full">
                    Tambah Akun Lain
                </flux:button>
            @endif
        </div>
    </flux:modal>
</div>
