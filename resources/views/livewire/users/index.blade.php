<div class="max-w-7xl mx-auto p-4">
    <h2 class="text-2xl font-bold mb-6 text-gray-800">Manajemen Pengguna</h2>

    {{-- Notifikasi --}}
    @if (session()->has('message'))
        <div class="bg-green-100 text-green-800 border border-green-300 p-3 mb-4 rounded-lg text-sm">
            {{ session('message') }}
        </div>
    @endif

    {{-- Form Tambah / Edit User --}}
    @php $formKey = $editMode ? 'edit-'.$editingUserId : 'create' @endphp
    <form wire:submit.prevent="{{ $editMode ? 'updateUser' : 'saveUser' }}" wire:key="{{ $formKey }}" class="bg-white p-6 rounded-xl shadow-md space-y-4 mb-8">
        <div class="grid md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Nama</label>
                <input type="text" wire:model="name" placeholder="Masukkan nama"
                    class="w-full border-gray-300 focus:ring-blue-500 focus:border-blue-500 rounded-lg p-2 text-sm">
                @error('name') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Display Name</label>
                <input type="text" wire:model="display_name" placeholder="Masukkan display name"
                    class="w-full border-gray-300 focus:ring-blue-500 focus:border-blue-500 rounded-lg p-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                <input type="email" wire:model="email" placeholder="Masukkan email"
                    class="w-full border-gray-300 focus:ring-blue-500 focus:border-blue-500 rounded-lg p-2 text-sm">
                @error('email') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Phone</label>
                <input type="text" wire:model="phone" placeholder="Masukkan phone"
                    class="w-full border-gray-300 focus:ring-blue-500 focus:border-blue-500 rounded-lg p-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                <input type="password" wire:model="password" placeholder="Masukkan password"
                    class="w-full border-gray-300 focus:ring-blue-500 focus:border-blue-500 rounded-lg p-2 text-sm">
                @error('password') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Role</label>
                <select wire:model="role" class="w-full border-gray-300 focus:ring-blue-500 focus:border-blue-500 rounded-lg p-2 text-sm">
                    <option value="">-- Pilih Role --</option>
                    @foreach($roles as $r)
                        <option value="{{ $r }}">{{ ucfirst($r) }}</option>
                    @endforeach
                </select>
                @error('role') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                <select wire:model="is_active" class="w-full border-gray-300 focus:ring-blue-500 focus:border-blue-500 rounded-lg p-2 text-sm">
                    <option value="1">Aktif</option>
                    <option value="0">Non-Aktif</option>
                </select>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2 rounded-lg text-sm transition">
                {{ $editMode ? 'Perbarui User' : 'Tambah User' }}
            </button>
            @if($editMode)
                <button type="button" wire:click="resetForm" class="bg-gray-400 hover:bg-gray-500 text-white px-5 py-2 rounded-lg text-sm transition">
                    Batal
                </button>
            @endif
        </div>
    </form>

    {{-- Daftar User dalam Grid --}}
    @if($users->count() > 0)
        <div class="grid sm:grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($users as $user)
                <div class="border border-gray-200 rounded-xl shadow-sm p-4 flex flex-col justify-between bg-white hover:shadow-lg transition">
                    <div>
                        <h3 class="font-semibold text-lg text-gray-800">{{ $user->name }}</h3>
                        <p class="text-sm text-gray-500 mt-1">Email: <span class="font-medium text-gray-700">{{ $user->email }}</span></p>
                        <p class="text-sm text-gray-500">Role: <span class="font-medium text-gray-700">{{ $user->roles->pluck('name')->implode(', ') ?: '-' }}</span></p>
                        <p class="text-sm text-gray-500">Status: 
                            <span class="{{ $user->is_active ? 'text-green-600' : 'text-red-600' }}">
                                {{ $user->is_active ? 'Aktif' : 'Non-Aktif' }}
                            </span>
                        </p>
                    </div>

                    <div class="flex justify-end gap-2 mt-3">
                        <button wire:click="editUser({{ $user->id }})"
                            class="bg-yellow-400 hover:bg-yellow-500 text-white text-sm px-3 py-1 rounded">
                            Edit
                        </button>
                        <button wire:click="deleteUser({{ $user->id }})"
                            onclick="return confirm('Yakin ingin menghapus user ini?')"
                            class="bg-red-500 hover:bg-red-600 text-white text-sm px-3 py-1 rounded">
                            Hapus
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="text-center py-6 text-gray-500 bg-gray-50 rounded-lg border border-gray-200">
            Belum ada user yang ditambahkan.
        </div>
    @endif
</div>
