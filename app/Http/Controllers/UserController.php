<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Exception;

class UserController extends Controller
{
    /**
     * Display a listing of users.
     */
    public function index()
    {
        $users = User::latest()->paginate(10);

        return view('user.index', [
            'users' => $users
        ]);
    }

    /**
     * Show the form for creating a new user.
     */
    public function create()
    {
        return view('user.create');
    }

    /**
     * Store a newly created user in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
            'role'     => 'required|string|in:admin,kasir,waiters,kitchen',
        ]);

        try {
            DB::beginTransaction();

            User::create([
                'name'     => $validated['name'],
                'email'    => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role'     => $validated['role'],
            ]);

            DB::commit();

            return redirect()
                ->route('userindex')
                ->with('success', 'User berhasil disimpan.');
        } catch (Exception $e) {
            DB::rollBack();

            return redirect()
                ->back()
                ->with('error', 'Terjadi kesalahan saat menyimpan user: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Display the specified user.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing a user.
     */
    public function edit(string $id)
    {
        $user = User::findOrFail($id);

        return view('user.edit', [
            'user' => $user
        ]);
    }

    /**
     * Update the specified user in storage.
     */
    public function update(Request $request, string $id)
    {
        $user = User::findOrFail($id);

        // Validation 
        if ($request->filled('password')) {
            $validated = $request->validate([
                'name'     => 'required|string|max:255',
                'email'    => 'required|string|email|max:255|unique:users,email,' . $user->id,
                'password' => 'required|string|min:8',
                'role'     => 'required|string',
            ]);
        } else {
            $validated = $request->validate([
                'name'  => 'required|string|max:255',
                'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
                'role'  => 'required|string',
            ]);
        }

        try {
            DB::beginTransaction();

            $userData = [
                'name'  => $validated['name'],
                'email' => $validated['email'],
                'role'  => $validated['role'],
            ];

            if ($request->filled('password')) {
                $userData['password'] = Hash::make($validated['password']);
            }

            $user->update($userData);

            DB::commit();

            return redirect()
                ->route('userindex')
                ->with('success', 'Data user berhasil diupdate.');
        } catch (Exception $e) {
            DB::rollBack();

            return redirect()
                ->back()
                ->with('error', 'Data user gagal diupdate: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Remove a user from storage.
     */
    public function destroy(string $id)
    {
        try {
            DB::beginTransaction();

            $user = User::findOrFail($id);

            // Prevent self-delete
            if (Auth::id() === $user->id) {
                return redirect()
                    ->back()
                    ->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
            }

            $user->delete();

            DB::commit();

            return redirect()
                ->route('userindex')
                ->with('success', 'User berhasil dihapus.');
        } catch (Exception $e) {
            DB::rollBack();

            return redirect()
                ->back()
                ->with('error', 'User gagal dihapus: ' . $e->getMessage());
        }
    }
}