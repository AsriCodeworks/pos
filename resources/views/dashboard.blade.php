<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Dashboard') }}
            </h2>
            <span class="text-sm text-gray-500">Welcome back, {{ Auth::user()->name }} 👋</span>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <!-- Logged-in Section -->
            <div class="bg-gradient-to-r from-indigo-500 to-blue-600 text-white rounded-xl shadow-lg overflow-hidden">
                <div class="p-6 sm:flex sm:items-center sm:justify-between">
                    <div class="flex items-center space-x-4">
                        <!-- Avatar -->
                        <div class="flex items-center justify-center w-16 h-16 bg-white bg-opacity-20 rounded-full text-2xl font-bold uppercase">
                            {{ substr(Auth::user()->name, 0, 1) }}
                        </div>

                        <!-- Welcome Text -->
                        <div>
                            <h3 class="text-2xl font-semibold">Hi, {{ Auth::user()->name }}!</h3>
                            <p class="text-sm text-blue-100">
                                You're successfully logged in to your dashboard.
                            </p>
                        </div>
                    </div>

                    <!-- Quick Info -->
                    <div class="mt-4 sm:mt-0">
                        <span class="inline-block bg-white text-blue-600 font-semibold px-4 py-2 rounded-lg shadow-sm hover:shadow-md transition">
                            {{ ucfirst(Auth::user()->role ?? 'User') }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Dashboard Widgets -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 space-y-6">
                    @livewire('dashboard-widget')

                    <!-- Sales Chart Widget -->
                    @livewire('dashboard.sales-chart')
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
