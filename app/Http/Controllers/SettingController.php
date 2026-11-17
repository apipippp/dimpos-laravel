<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateSettingsRequest;
use App\Http\Requests\UpdateUserPasswordRequest;
use App\Models\User;
use App\Services\SettingService;
use App\Services\ShippingCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(SettingService $settings, ShippingCalculator $shipping): View
    {
        $users = User::query()
            ->orderBy('role')
            ->orderBy('username')
            ->get();

        $qrisPath = $settings->get('qris_image');
        $qrisUrl = $qrisPath !== '' ? Storage::disk('public')->url($qrisPath) : null;

        return view('settings.index', [
            'users' => $users,
            'qrisUrl' => $qrisUrl,
            'sampleOngkir' => $shipping->calculate(4.3),
        ]);
    }

    public function update(UpdateSettingsRequest $request, SettingService $settings): RedirectResponse
    {
        $data = $request->validated();

        foreach ([
            'store_name',
            'store_tagline',
            'store_address',
            'store_phone',
            'store_instagram',
            'receipt_width',
            'receipt_footer',
            'printer_driver',
            'printer_target',
            'bank_info',
        ] as $key) {
            $settings->set($key, trim((string) ($data[$key] ?? '')));
        }

        $settings->set('ongkir_free_km', (string) max(0, (float) $data['ongkir_free_km']));
        $settings->set('ongkir_rate', (string) max(0, (int) $data['ongkir_rate']));

        $oldQris = $settings->get('qris_image');
        if ($request->hasFile('qris_image')) {
            if ($oldQris !== '') {
                Storage::disk('public')->delete($oldQris);
            }
            $newPath = $request->file('qris_image')->store('qris', 'public');
            $settings->set('qris_image', $newPath);
        } elseif ($request->boolean('remove_qris') && $oldQris !== '') {
            Storage::disk('public')->delete($oldQris);
            $settings->set('qris_image', '');
        }

        return redirect()
            ->route('settings.index')
            ->with('success', 'Pengaturan toko, ongkir, pembayaran, dan printer disimpan.');
    }

    public function storeUser(StoreUserRequest $request): RedirectResponse
    {
        $data = $request->validated();

        User::create([
            'name' => trim($data['name']),
            'username' => strtolower(trim($data['username'])),
            'role' => $data['role'],
            'password' => Hash::make($data['password']),
        ]);

        return redirect()
            ->route('settings.index')
            ->with('success', 'Pengguna baru berhasil ditambahkan.');
    }

    public function updateUserPassword(UpdateUserPasswordRequest $request, User $user): RedirectResponse
    {
        $user->update([
            'password' => Hash::make($request->validated('password')),
        ]);

        return redirect()
            ->route('settings.index')
            ->with('success', "Password akun @{$user->username} diperbarui.");
    }

    public function destroyUser(User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return redirect()
                ->route('settings.index')
                ->with('error', 'Tidak bisa menghapus akun yang sedang dipakai.');
        }

        $username = $user->username;
        $user->delete();

        return redirect()
            ->route('settings.index')
            ->with('success', "Pengguna @{$username} dihapus.");
    }
}
