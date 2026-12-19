<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Exploitation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserManagementController extends Controller
{
    public function tenantIndex(Request $request)
    {
        abort_unless(in_array($request->user()->role, ['admin', 'responsable'], true), 403);
        $exploitation = $request->user()->exploitation;
        $items = User::where('exploitation_id', $exploitation->id)->orderBy('first_name')->orderBy('name')->paginate(15);
        $platform = false;
        return view('platform.users', compact('items', 'exploitation', 'platform'));
    }

    public function platformIndex(Exploitation $exploitation)
    {
        $items = User::where('exploitation_id', $exploitation->id)->orderBy('first_name')->orderBy('name')->paginate(15);
        $platform = true;
        return view('platform.users', compact('items', 'exploitation', 'platform'));
    }

    public function storeTenant(Request $request)
    {
        abort_unless(in_array($request->user()->role, ['admin', 'responsable'], true), 403);
        return $this->createUser($request, $request->user()->exploitation, ['technicien'], 'operations.users');
    }

    public function storePlatform(Request $request, Exploitation $exploitation)
    {
        return $this->createUser($request, $exploitation, ['responsable', 'technicien'], 'platform.exploitation.users', ['exploitation' => $exploitation]);
    }

    private function createUser(Request $request, Exploitation $exploitation, array $roles, $route, array $parameters = [])
    {
        $data = $request->validate([
            'first_name' => ['nullable', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in($roles)],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);
        $data['exploitation_id'] = $exploitation->id;
        $data['status'] = 'active';
        $data['password'] = Hash::make($data['password']);
        User::create($data);
        return redirect()->route($route, $parameters)->with('status', 'Compte utilisateur créé et activé.');
    }

    public function updateTenantStatus(Request $request, User $managedUser)
    {
        abort_unless(in_array($request->user()->role, ['admin', 'responsable'], true), 403);
        abort_unless((int) $managedUser->exploitation_id === (int) $request->user()->exploitation_id, 404);
        abort_if($managedUser->id === $request->user()->id || $managedUser->role !== 'technicien', 403);
        return $this->changeStatus($request, $managedUser, 'operations.users');
    }

    public function updatePlatformStatus(Request $request, Exploitation $exploitation, User $managedUser)
    {
        abort_unless((int) $managedUser->exploitation_id === (int) $exploitation->id, 404);
        return $this->changeStatus($request, $managedUser, 'platform.exploitation.users', ['exploitation' => $exploitation]);
    }

    private function changeStatus(Request $request, User $managedUser, $route, array $parameters = [])
    {
        $data = $request->validate(['status' => ['required', 'in:active,inactive']]);
        if ($managedUser->role === 'responsable' && $managedUser->status === 'active' && $data['status'] === 'inactive') {
            $remaining = User::where('exploitation_id', $managedUser->exploitation_id)
                ->where('role', 'responsable')->where('status', 'active')->where('id', '<>', $managedUser->id)->count();
            if ($remaining === 0) {
                return back()->withErrors(['status' => 'Impossible de désactiver le dernier responsable actif de l’exploitation.']);
            }
        }
        $managedUser->status = $data['status'];
        $managedUser->save();
        return redirect()->route($route, $parameters)->with('status', $data['status'] === 'active' ? 'Compte réactivé.' : 'Compte désactivé.');
    }
}
