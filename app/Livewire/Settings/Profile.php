<?php

namespace App\Livewire\Settings;

use App\Concerns\ProfileValidationRules;
use App\Concerns\PasswordValidationRules;
use App\Livewire\Actions\Logout;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Profile settings')]
class Profile extends Component
{
    use ProfileValidationRules;
    use PasswordValidationRules;
    use \Livewire\WithFileUploads;

    // Profile Information
    public string $name = '';
    public string $email = '';
    public $photo;

    // Update Password
    public string $current_password = '';
    public string $password = '';
    public string $password_confirmation = '';

    // Delete User
    public string $delete_password = '';

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->email = Auth::user()->email;
    }

    /**
     * Update the profile information for the currently authenticated user.
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();

        $validated = $this->validate($this->profileRules($user->id));

        if ($this->photo) {
            $this->validate([
                'photo' => 'image|max:10240',
            ]);
            
            if ($user->profile_photo_path) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($user->profile_photo_path);
            }
            
            $user->profile_photo_path = $this->storeOptimizedAvatar($this->photo);
        }

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        Flux::toast(heading: 'Success', variant: 'success', text: __('Profile updated.'));
    }

    /**
     * Center-crop, resize to 256x256, and encode as WebP using PHP GD.
     */
    private function storeOptimizedAvatar($uploadedFile): string
    {
        if (function_exists('imagecreatefromstring') && function_exists('imagewebp')) {
            $raw = @file_get_contents($uploadedFile->getRealPath());
            $src = $raw !== false ? @imagecreatefromstring($raw) : false;

            if ($src !== false) {
                $srcW = imagesx($src);
                $srcH = imagesy($src);
                $side = min($srcW, $srcH);
                $srcX = (int) floor(($srcW - $side) / 2);
                $srcY = (int) floor(($srcH - $side) / 2);

                $dst = imagecreatetruecolor(256, 256);
                imagealphablending($dst, false);
                imagesavealpha($dst, true);
                imagecopyresampled($dst, $src, 0, 0, $srcX, $srcY, 256, 256, $side, $side);

                ob_start();
                imagewebp($dst, null, 82);
                $webpData = ob_get_clean();

                imagedestroy($src);
                imagedestroy($dst);

                if ($webpData !== false && $webpData !== '') {
                    $path = 'profile-photos/' . uniqid('avatar_', true) . '.webp';
                    \Illuminate\Support\Facades\Storage::disk('public')->put($path, $webpData);
                    return $path;
                }
            }
        }

        // Fallback jika GD/WebP tidak tersedia
        return $uploadedFile->store('profile-photos', 'public');
    }

    /**
     * Update the password for the currently authenticated user.
     */
    public function updatePassword(): void
    {
        try {
            $validated = $this->validate([
                'current_password' => $this->currentPasswordRules(),
                'password' => $this->passwordRules(),
            ]);
        } catch (ValidationException $e) {
            $this->reset('current_password', 'password', 'password_confirmation');
            throw $e;
        }

        Auth::user()->update([
            'password' => $validated['password'],
        ]);

        $this->reset('current_password', 'password', 'password_confirmation');

        Flux::toast(heading: 'Success', variant: 'success', text: __('Password updated.'));
    }

    /**
     * Delete the currently authenticated user.
     */
    public function deleteUser(Logout $logout): void
    {
        $this->validate([
            'delete_password' => $this->currentPasswordRules(),
        ]);

        tap(Auth::user(), $logout(...))->delete();

        $this->redirect('/', navigate: true);
    }
}
