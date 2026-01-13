<div class="grid grid-cols-1 gap-6 sm:grid-cols-2 xl:grid-cols-3">
<div class="bg-white shadow rounded-lg p-6">
<div class="flex items-center justify-between">
<div>
<p class="text-sm text-gray-500">Total Revenue</p>
<p class="text-2xl font-semibold text-green-600"><x-money :amount="$this->totals['total_revenue']" :currency="$this->totals['reporting_currency']" :show-indicator="false" /></p>
</div>
<div class="rounded-full bg-green-50 p-3 text-green-600">
<svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h4l3 8 4-16 3 8h4" />
</svg>
</div>
</div>
<a href="{{ route('reports.financials.monthly') }}" class="mt-4 inline-flex text-sm text-blue-600 hover:text-blue-700">View monthly report</a>
</div>
<div class="bg-white shadow rounded-lg p-6">
<div class="flex items-center justify-between">
<div>
<p class="text-sm text-gray-500">Outstanding Balance</p>
<p class="text-2xl font-semibold text-red-600"><x-money :amount="$this->totals['total_outstanding']" :currency="$this->totals['reporting_currency']" :show-indicator="false" /></p>
</div>
<div class="rounded-full bg-red-50 p-3 text-red-600">
<svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 1.343-3 3h6c0-1.657-1.343-3-3-3zm0 0V4m0 10v6m6-6a6 6 0 11-12 0 6 6 0 0112 0z" />
</svg>
</div>
</div>
<a href="{{ route('reports.financials.outstanding') }}" class="mt-4 inline-flex text-sm text-blue-600 hover:text-blue-700">View outstanding balances</a>
</div>
<div class="bg-white shadow rounded-lg p-6">
<div class="flex items-center justify-between">
<div>
<p class="text-sm text-gray-500">This Month Earned</p>
<p class="text-2xl font-semibold text-blue-600"><x-money :amount="$this->totals['this_month']" :currency="$this->totals['reporting_currency']" :show-indicator="false" /></p>
</div>
<div class="rounded-full bg-blue-50 p-3 text-blue-600">
<svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10m-11 8h12a2 2 0 002-2V7a2 2 0 00-2-2H6a2 2 0 00-2 2v10a2 2 0 002 2z" />
</svg>
</div>
</div>
<a href="{{ route('reports.financials.monthly') }}" class="mt-4 inline-flex text-sm text-blue-600 hover:text-blue-700">View details</a>
</div>
</div>
