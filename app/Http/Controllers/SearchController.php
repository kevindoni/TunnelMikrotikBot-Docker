<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __invoke(Request $request)
    {
        $term = $request->string('q')->trim()->toString();
        $user = auth()->user();

        $tunnels = null;
        $invoices = null;
        $users = null;

        if ($term !== '') {
            $tunnels = $user->tunnels()
                ->search($term)
                ->orderBy('username')
                ->limit(20)
                ->get();

            $invoices = $user->invoices()
                ->search($term)
                ->latest()
                ->limit(20)
                ->get();

            if ($user->isAdmin()) {
                $users = User::query()
                    ->where(function ($query) use ($term) {
                        $query->where('name', 'like', '%' . $term . '%')
                            ->orWhere('email', 'like', '%' . $term . '%')
                            ->orWhere('username', 'like', '%' . $term . '%')
                            ->orWhere('phone', 'like', '%' . $term . '%');
                    })
                    ->with('roles')
                    ->limit(20)
                    ->get();
            }
        }

        return view('search.index', [
            'term' => $term,
            'tunnels' => $tunnels,
            'invoices' => $invoices,
            'users' => $users,
        ]);
    }
}
