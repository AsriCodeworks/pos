<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
    <!-- Card 1 -->
    <div class="bg-white p-4 shadow-md rounded-lg flex flex-col items-center justify-center text-center hover:shadow-lg transition-shadow duration-200">
        <h2 class="font-bold text-gray-700 text-sm sm:text-base">Today Sales</h2>
        <p class="text-2xl sm:text-3xl font-semibold text-blue-600 mt-1">Rp{{ number_format($dailySales, 0, ',', '.') }}</p>
    </div>

    <!-- Card 2 -->
    <div class="bg-white p-4 shadow-md rounded-lg flex flex-col items-center justify-center text-center hover:shadow-lg transition-shadow duration-200">
        <h2 class="font-bold text-gray-700 text-sm sm:text-base">This Week Sales</h2>
        <p class="text-2xl sm:text-3xl font-semibold text-green-600 mt-1">Rp{{ number_format($weeklySales, 0, ',', '.') }}</p>
    </div>

    <!-- Card 3 -->
    <div class="bg-white p-4 shadow-md rounded-lg flex flex-col items-center justify-center text-center hover:shadow-lg transition-shadow duration-200">
        <h2 class="font-bold text-gray-700 text-sm sm:text-base">This Month Sales</h2>
        <p class="text-2xl sm:text-3xl font-semibold text-purple-600 mt-1">Rp{{ number_format($monthlySales, 0, ',', '.') }}</p>
    </div>
</div>
