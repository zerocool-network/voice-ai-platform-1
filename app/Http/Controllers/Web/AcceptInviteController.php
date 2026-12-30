<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Infrastructure\Persistence\Eloquent\Team\TenantInvitationModel;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AcceptInviteController extends Controller
{
    public function __invoke(Request $request, string $token): RedirectResponse
    {
        $invitation = TenantInvitationModel::where('token', $token)
            ->whereNull('accepted_at')
            ->firstOrFail();

        if ($request->user()) {
            $user = $request->user();
            $user->update([
                'tenant_id' => $invitation->tenant_id,
                'role' => $invitation->role,
            ]);
            $invitation->update(['accepted_at' => now()]);

            activity('team')
                ->event('invite_accepted')
                ->causedBy($user)
                ->withProperties(['email' => $user->email])
                ->log("{$user->email} aceptó la invitación");

            return redirect()->route('dashboard')
                ->with('success', __('ui.flash_joined_team'));
        }

        $existing = User::where('email', $invitation->email)->first();

        if ($existing) {
            $existing->update([
                'tenant_id' => $invitation->tenant_id,
                'role' => $invitation->role,
            ]);
            $invitation->update(['accepted_at' => now()]);

            activity('team')
                ->event('invite_accepted')
                ->causedBy($existing)
                ->withProperties(['email' => $existing->email])
                ->log("{$existing->email} aceptó la invitación");

            return redirect()->route('dashboard')
                ->with('success', __('ui.flash_joined_team'));
        }

        return redirect()->route('register', ['email' => $invitation->email, 'token' => $token]);
    }
}
