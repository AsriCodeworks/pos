<?php

namespace App\Livewire\Users;

use Livewire\Component;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class Index extends Component
{
    public $name;
    public $display_name;
    public $email;
    public $phone;
    public $password;
    public $is_active = true;
    public $role;
    public $users = [];
    public $roles = [];

    public $editMode = false;
    public $editingUserId = null;

    protected $rules = [
        'name' => 'required|string|min:3',
        'display_name' => 'nullable|string',
        'email' => 'required|email|unique:users,email',
        'phone' => 'nullable|string',
        'password' => 'required|min:6',
        'role' => 'required|string',
        'is_active' => 'boolean',
    ];

    public function mount()
    {
        $this->users = User::with('roles')->latest()->get();
        $this->roles = Role::pluck('name')->toArray();
    }

    public function saveUser()
    {
        $this->validate();

        $user = User::create([
            'name' => $this->name,
            'display_name' => $this->display_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'password' => Hash::make($this->password),
            'is_active' => $this->is_active,
        ]);

        // assign role dari spatie
        $user->assignRole($this->role);

        $this->resetForm();
        $this->refreshUsers();

        $this->dispatch('alert', type: 'success', message: 'User berhasil ditambahkan.');
    }

    public function editUser($id)
    {
        $user = User::findOrFail($id);
        $this->editingUserId = $user->id;
        $this->editMode = true;

        $this->name = $user->name;
        $this->display_name = $user->display_name;
        $this->email = $user->email;
        $this->phone = $user->phone;
        $this->is_active = $user->is_active;
        $this->role = $user->roles->pluck('name')->first();
        $this->password = '';
    }

    public function updateUser()
    {
        $user = User::findOrFail($this->editingUserId);

        $this->validate([
            'name' => 'required|string|min:3',
            'display_name' => 'nullable|string',
            'email' => 'required|email|unique:users,email,'.$user->id,
            'phone' => 'nullable|string',
            'password' => 'nullable|min:6', // password opsional
            'role' => 'required|string',
        ]);

        $updateData = [
            'name' => $this->name,
            'display_name' => $this->display_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'is_active' => $this->is_active,
        ];

        // hanya update password jika diisi
        if ($this->password) {
            $updateData['password'] = Hash::make($this->password);
        }

        $user->update($updateData);

        // update role
        $user->syncRoles([$this->role]);

        $this->resetForm();
        $this->refreshUsers();

        $this->dispatch('alert', type: 'success', message: 'User berhasil diperbarui.');
    }

    public function deleteUser($id)
    {
        $user = User::findOrFail($id);
        $user->delete();

        $this->refreshUsers();
        $this->dispatch('alert', type: 'success', message: 'User dihapus.');
    }

    private function refreshUsers()
    {
        $this->users = User::with('roles')->latest()->get();
    }

    private function resetForm()
    {
        $this->reset(['name', 'display_name', 'email', 'phone', 'password', 'role', 'is_active', 'editingUserId', 'editMode']);
    }

    public function render()
    {
        return view('livewire.users.index')->layout('layouts.app');
    }
}
