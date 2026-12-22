<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;

class RoleController
{
    public function assign(Request $request, User $user)
    {
        $request->validate([
            'role_id' => ['required', 'integer', 'exists:roles,id'],
        ]);

        $role = Role::findOrFail($request->role_id);

        if ($user->is($request->user()) && $user->isAdmin() && strtolower($role->name) === 'admin') {
            return back()->with('status-error', 'Anda tidak dapat melepas role admin milik Anda sendiri.');
        }

        $result = $user->roles()->toggle([$role->id]);
        $attached = count($result['attached']) > 0;

        ActivityLogger::log(
            'admin.role_' . ($attached ? 'assigned' : 'removed'),
            ($attached ? 'Memberikan role ' : 'Melepas role ') . $role->name . ' ' . ($attached ? 'kepada ' : 'dari ') . $user->name . '.',
            [
                'category' => 'admin',
                'subject' => $user,
                'meta' => ['role' => $role->name, 'target' => $user->email],
            ]
        );

        session()->flash(
            'status',
            count($result['attached'])
                ? 'Role ' . $role->name . ' diberikan kepada ' . $user->name . '.'
                : 'Role ' . $role->name . ' dilepas dari ' . $user->name . '.'
        );

        return back();
    }
}
