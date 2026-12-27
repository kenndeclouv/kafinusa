<?php

namespace App\Livewire;

use App\Models\User;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

class AccountSwitcher extends Component
{
    public bool $showAddForm = false;
    public string $email = '';
    public string $password = '';

    /**
     * Format session('multi_accounts'):
     * [user_id => password_hash_fingerprint]
     * Every entry was genuinely authenticated via email + password in this session.
     */
    private function getVault(): array
    {
        $vault = session('multi_accounts', []);
        if (!is_array($vault)) {
            $vault = [];
        }

        // Pastikan akun yang sedang login selalu tercatat
        $current = Auth::user();
        if ($current) {
            $fingerprint = $this->fingerprint($current);
            if (($vault[$current->id] ?? null) !== $fingerprint) {
                $vault[$current->id] = $fingerprint;
                session(['multi_accounts' => $vault]);
            }
        }

        return $vault;
    }

    private function fingerprint(User $user): string
    {
        return hash('sha256', (string) $user->password);
    }

    #[On('open-account-switcher')]
    public function open(): void
    {
        $this->showAddForm = false;
        $this->email = '';
        $this->password = '';
        $this->resetValidation();
        $this->getVault();
        unset($this->savedAccounts);
        $this->modal('account-switcher-modal')->show();
    }

    #[Computed]
    public function savedAccounts()
    {
        $vault = $this->getVault();
        if (empty($vault)) {
            return collect();
        }

        $users = User::with('roles:id,name')
            ->whereIn('id', array_keys($vault))
            ->get()
            ->filter(fn (User $u) => hash_equals((string) ($vault[$u->id] ?? ''), $this->fingerprint($u)));

        // Bersihkan akun yang password-nya sudah berubah atau sudah dihapus
        $validVault = [];
        foreach ($users as $u) {
            $validVault[$u->id] = $this->fingerprint($u);
        }
        if (count($validVault) !== count($vault)) {
            session(['multi_accounts' => $validVault]);
        }

        $currentId = Auth::id();

        return $users->sortByDesc(fn (User $u) => $u->id === $currentId ? 1 : 0)->values();
    }

    public function switchAccount(int $userId)
    {
        if ($userId === (int) Auth::id()) {
            $this->modal('account-switcher-modal')->close();
            return null;
        }

        $vault = $this->getVault();
        if (!array_key_exists($userId, $vault)) {
            Flux::toast(heading: 'Akun Tidak Ditemukan', text: 'Silakan login ulang untuk menambahkan akun ini.', variant: 'danger');
            return null;
        }

        $target = User::find($userId);
        if (!$target || !hash_equals((string) $vault[$userId], $this->fingerprint($target))) {
            unset($vault[$userId]);
            session(['multi_accounts' => $vault]);
            unset($this->savedAccounts);
            Flux::toast(heading: 'Sesi Berakhir', text: 'Password akun ini telah berubah. Silakan login ulang.', variant: 'danger');
            return null;
        }

        Auth::login($target, true);
        session()->regenerate();
        session(['multi_accounts' => $vault]);

        return $this->redirect(route('dashboard'), navigate: false);
    }

    public function removeAccount(int $userId): void
    {
        if ($userId === (int) Auth::id()) {
            return;
        }

        $vault = $this->getVault();
        unset($vault[$userId]);
        session(['multi_accounts' => $vault]);
        unset($this->savedAccounts);

        Flux::toast(heading: 'Akun Dihapus', text: 'Akun dilepas dari daftar ganti cepat.', variant: 'success');
    }

    public function toggleAddForm(): void
    {
        $this->showAddForm = !$this->showAddForm;
        $this->email = '';
        $this->password = '';
        $this->resetValidation();
    }

    public function addAccount()
    {
        $this->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $target = User::where('email', trim($this->email))->first();
        if (!$target || !Hash::check($this->password, $target->password)) {
            $this->addError('password', 'Email atau password salah.');
            return null;
        }

        $vault = $this->getVault();
        $vault[$target->id] = $this->fingerprint($target);

        Auth::login($target, true);
        session()->regenerate();
        session(['multi_accounts' => $vault]);

        return $this->redirect(route('dashboard'), navigate: false);
    }

    public function render()
    {
        return view('livewire.account-switcher');
    }
}
