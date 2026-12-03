<div class="space-y-6 pb-16">
    <!-- Top Header & Overdue Alert -->
    <div class="sm:flex sm:items-center sm:justify-between pb-4 border-b border-slate-200/80">
        <div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">Papan Monitoring Produksi</h1>
            <p class="text-xs text-slate-500 mt-0.5 font-normal">Pantau dan kendalikan alur pengerjaan sablon &amp; konveksi secara real-time.</p>
        </div>

        <div class="mt-4 sm:mt-0 flex items-center gap-2.5">
            @if($overdueCount > 0)
                <button type="button" 
                        wire:click="$toggle('onlyOverdue')"
                        class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold transition-all shadow-2xs cursor-pointer
                            {{ $onlyOverdue ? 'bg-rose-600 text-white shadow-md shadow-rose-600/30 ring-2 ring-rose-400' : 'bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100' }}">
                    <span class="w-2 h-2 rounded-full bg-rose-500 {{ $onlyOverdue ? 'bg-white' : 'animate-ping' }}"></span>
                    <span>{{ $overdueCount }} Terlambat (Overdue)</span>
                </button>
            @endif
            <a href="{{ route('transactions.create') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-[#0e3f32] hover:bg-[#124b3c] text-white font-bold text-xs rounded-xl shadow-md shadow-[#0e3f32]/20 transition-all active:scale-98">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                <span>Order Baru</span>
            </a>
        </div>
    </div>

    <!-- Search & Filter Bar -->
    <div class="bg-white p-3.5 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col sm:flex-row items-center justify-between gap-3">
        <div class="relative flex-1 w-full max-w-md">
            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            </div>
            <input wire:model.live.debounce.300ms="search" 
                   type="text" 
                   placeholder="Cari nomor invoice, nama pemesan, atau artikel sablon..." 
                   class="w-full pl-10 pr-8 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium focus:ring-2 focus:ring-[#0e3f32] focus:bg-white focus:outline-none transition-all">
            @if($search)
                <button type="button" wire:click="$set('search', '')" class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-400 hover:text-slate-600">
                    &times;
                </button>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2.5 w-full sm:w-auto justify-end text-xs">
            <!-- Overdue Filter Toggle -->
            <div class="flex items-center gap-1.5">
                <button type="button" 
                        wire:click="$set('onlyOverdue', false)"
                        class="px-3 py-1.5 rounded-lg font-semibold transition-all text-xs cursor-pointer {{ !$onlyOverdue ? 'bg-slate-900 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                    Semua
                </button>
                @if($overdueCount > 0)
                    <button type="button" 
                            wire:click="$set('onlyOverdue', true)"
                            class="px-3 py-1.5 rounded-lg font-semibold transition-all text-xs cursor-pointer flex items-center gap-1.5 {{ $onlyOverdue ? 'bg-rose-600 text-white shadow-xs' : 'bg-rose-50 text-rose-700 hover:bg-rose-100 border border-rose-200' }}">
                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                        <span>Terlambat ({{ $overdueCount }})</span>
                    </button>
                @endif
            </div>

            <!-- View Mode Switcher (Papan Menyamping vs Alur Menurun) -->
            <div class="flex items-center p-1 bg-slate-100 rounded-xl border border-slate-200/80">
                <button type="button" 
                        wire:click="setViewMode('kanban')" 
                        title="Tampilan Papan Kolom Menyamping"
                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-semibold transition-all cursor-pointer {{ $viewMode === 'kanban' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-500 hover:text-slate-800' }}">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2"/></svg>
                    <span>Papan</span>
                </button>
                <button type="button" 
                        wire:click="setViewMode('vertical')" 
                        title="Tampilan Alur Tahap Menurun"
                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-semibold transition-all cursor-pointer {{ $viewMode === 'vertical' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-500 hover:text-slate-800' }}">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    <span>Alur Menurun</span>
                </button>
            </div>
        </div>
    </div>

    @if($viewMode === 'kanban')
        <!-- 5 Columns Kanban Horizontal Scrolling Container -->
        <div class="w-full overflow-x-auto pb-6 pt-1">
            <div class="flex items-start gap-4 min-w-max">
                @foreach($columns as $key => $column)
                    @php
                        $isPrinting = ($key === 'printing');
                        $isSelesai = ($key === 'selesai');
                        $isCutting = ($key === 'cutting');
                        $isJahit = ($key === 'jahit');
                        $isPacking = ($key === 'packing');
                    @endphp
                    <div class="w-72 sm:w-80 shrink-0 bg-white rounded-2xl p-3.5 border transition-all flex flex-col shadow-xs
                        @if($isPrinting) border-emerald-300 ring-2 ring-emerald-400/20 bg-gradient-to-b from-emerald-50/30 to-white
                        @elseif($isSelesai) border-teal-200 bg-gradient-to-b from-teal-50/20 to-white
                        @elseif($isJahit) border-purple-200 bg-gradient-to-b from-purple-50/20 to-white
                        @elseif($isPacking) border-amber-200 bg-gradient-to-b from-amber-50/20 to-white
                        @else border-slate-200/90
                        @endif">
                        
                        <!-- Column Header -->
                        <div class="flex items-center justify-between pb-3 mb-3 border-b border-slate-100">
                            <div class="flex items-center gap-2">
                                <!-- Stage Icon -->
                                <div class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0
                                    @if($isCutting) bg-slate-100 text-slate-700
                                    @elseif($isJahit) bg-purple-100 text-purple-700
                                    @elseif($isPrinting) bg-[#0e3f32] text-white shadow-xs
                                    @elseif($isPacking) bg-amber-100 text-amber-700
                                    @elseif($isSelesai) bg-emerald-100 text-emerald-800
                                    @endif">
                                    @if($isCutting)
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.121 14.121L19 19m-7-7l7-7m-7 7l-2.879 2.879a3 3 0 11-4.242-4.242L12 12m0 0l2.879-2.879a3 3 0 114.242 4.242L12 12z"/></svg>
                                    @elseif($isJahit)
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                                    @elseif($isPrinting)
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01"/></svg>
                                    @elseif($isPacking)
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                                    @elseif($isSelesai)
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                    @endif
                                </div>
                                <div>
                                    <h3 class="font-bold text-xs uppercase tracking-wider text-slate-900">
                                        {{ $column['title'] }}
                                    </h3>
                                    <p class="text-xs text-slate-400 font-normal">{{ $column['desc'] }}</p>
                                </div>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold shadow-2xs
                                @if($isCutting) bg-slate-100 text-slate-800 border border-slate-200
                                @elseif($isJahit) bg-purple-100 text-purple-900 border border-purple-200
                                @elseif($isPrinting) bg-[#0e3f32] text-white shadow-sm shadow-[#0e3f32]/25
                                @elseif($isPacking) bg-amber-100 text-amber-900 border border-amber-200
                                @elseif($isSelesai) bg-emerald-100 text-emerald-900 border border-emerald-200
                                @endif">
                                {{ $column['items']->count() }}
                            </span>
                        </div>

                        <!-- Cards List -->
                        <div class="space-y-3 flex-1 min-h-[160px]">
                            @forelse($column['items'] as $item)
                                @php
                                    $pipelineStages = $item->tahapan_list;
                                    $currStageIdx = array_search($item->status_produksi, $pipelineStages);
                                    $totalStages = count($pipelineStages);
                                    $stepNumber = ($currStageIdx !== false ? $currStageIdx + 1 : 1);
                                @endphp
                                <div onclick="window.location.href='{{ route('transactions.detail', $item) }}'"
                                     class="bg-white p-4 rounded-2xl border transition-all space-y-3 shadow-2xs hover:shadow-md cursor-pointer hover:border-[#0e3f32] hover:-translate-y-0.5 active:scale-[0.99] group
                                    {{ $item->is_overdue ? 'border-rose-300 ring-1 ring-rose-200 bg-rose-50/20' : 'border-slate-200/90 hover:border-[#0e3f32]/50' }}">
                                    
                                    <!-- Card Header: Invoice & Deadline Chip -->
                                    <div class="flex items-center justify-between gap-2">
                                        <a href="{{ route('transactions.detail', $item) }}" class="font-mono text-xs font-bold text-[#0e3f32] group-hover:underline tracking-tight truncate">
                                            {{ $item->invoice_no }}
                                        </a>
                                        @if($item->is_overdue)
                                            <span class="px-2.5 py-0.5 rounded-full bg-rose-600 text-white text-xs font-semibold flex items-center gap-1 shadow-2xs shrink-0">
                                                <span class="w-1.5 h-1.5 rounded-full bg-white"></span>
                                                <span>Terlambat</span>
                                            </span>
                                        @elseif($item->is_deadline_near)
                                            <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-900 border border-amber-300 text-xs font-semibold shrink-0">
                                                H-{{ \Carbon\Carbon::today()->diffInDays(\Carbon\Carbon::parse($item->deadline)) }}
                                            </span>
                                        @else
                                            <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 text-xs font-medium shrink-0">
                                                {{ $item->deadline->format('d M') }}
                                            </span>
                                        @endif
                                    </div>

                                    <!-- Customer Info & Core Spec Summary -->
                                    <div>
                                        <h4 class="text-sm font-bold text-slate-900 truncate group-hover:text-[#0e3f32] transition-colors">
                                            {{ $item->customer->nama ?? '-' }}
                                        </h4>
                                        <p class="text-xs text-slate-500 font-medium truncate mt-0.5">
                                            <span class="text-slate-800 font-semibold">{{ $item->details->sum('jumlah') }} pcs</span> &bull; {{ $item->details->first()?->nama_produk_snapshot ?? 'Item Sablon' }}
                                            @if($item->details->count() > 1)
                                                <span class="text-slate-400 font-normal">(+{{ $item->details->count() - 1 }})</span>
                                            @endif
                                        </p>
                                    </div>

                                    <!-- Sleek Visual Progress Bar (Tahap X dari Y) -->
                                    <div class="flex items-center gap-1" title="Tahap {{ $stepNumber }} dari {{ $totalStages }}: {{ ucfirst($item->status_produksi) }}">
                                        @foreach($pipelineStages as $sIndex => $stgKey)
                                            <div class="h-1 flex-1 rounded-full transition-all {{ $sIndex <= $currStageIdx ? 'bg-[#0e3f32]' : 'bg-slate-200' }}"></div>
                                        @endforeach
                                    </div>

                                    <!-- Card Footer: Quick Advance or Options Modal -->
                                    <div class="pt-2 border-t border-slate-100 flex items-center justify-between gap-2" onclick="event.stopPropagation()">
                                        <button type="button" 
                                                wire:click="openStatusModal({{ $item->id }})" 
                                                class="text-xs font-medium text-slate-500 hover:text-slate-800 p-1.5 rounded-lg hover:bg-slate-100 transition-colors cursor-pointer"
                                                title="Catatan / Pindah Tahap Manual">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v.01M12 12v.01M12 19v.01M12 6a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2z"/></svg>
                                        </button>

                                        @if($key !== 'selesai')
                                            @php
                                                $next = $item->getNextStage();
                                            @endphp
                                            <button type="button" 
                                                    wire:click="advanceStage({{ $item->id }})"
                                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-[#0e3f32] hover:bg-[#124b3c] active:scale-95 text-white text-xs font-bold rounded-xl shadow-xs transition-all cursor-pointer">
                                                <span>Lanjut: {{ ucfirst($next ?? 'Selesai') }}</span>
                                                <svg class="w-3.5 h-3.5 text-emerald-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                                            </button>
                                        @else
                                            <a href="{{ route('transactions.detail', $item) }}" 
                                               class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 text-xs font-bold rounded-xl transition-colors">
                                                <span>Siap Diambil</span>
                                                <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <div class="h-32 flex flex-col items-center justify-center border-2 border-dashed border-slate-200/80 rounded-2xl text-center p-4 text-xs text-slate-400 space-y-1">
                                    <svg class="w-6 h-6 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                                    <span class="font-semibold text-slate-500">Antrean Kosong</span>
                                    <span class="text-xs text-slate-400 font-normal">Tidak ada pesanan pada tahap ini</span>
                                </div>
                            @endforelse
                        </div>

                    </div>
                @endforeach
            </div>
        </div>
    @else
        <!-- Mode Alur Menurun (Vertical Flex Stacking) -->
        <div class="space-y-6">
            @foreach($columns as $key => $column)
                @php
                    $isPrinting = ($key === 'printing');
                    $isSelesai = ($key === 'selesai');
                    $isCutting = ($key === 'cutting');
                    $isJahit = ($key === 'jahit');
                    $isPacking = ($key === 'packing');
                @endphp
                <div class="bg-white rounded-2xl border transition-all shadow-xs overflow-hidden
                    @if($isPrinting) border-emerald-300 ring-1 ring-emerald-400/20
                    @elseif($isSelesai) border-teal-200
                    @elseif($isJahit) border-purple-200
                    @elseif($isPacking) border-amber-200
                    @else border-slate-200/90
                    @endif">
                    
                    <!-- Stage Header Banner -->
                    <div class="p-4 sm:p-5 flex items-center justify-between border-b border-slate-100
                        @if($isPrinting) bg-gradient-to-r from-emerald-50/60 via-emerald-50/20 to-white
                        @elseif($isSelesai) bg-gradient-to-r from-teal-50/60 via-teal-50/20 to-white
                        @elseif($isJahit) bg-gradient-to-r from-purple-50/60 via-purple-50/20 to-white
                        @elseif($isPacking) bg-gradient-to-r from-amber-50/60 via-amber-50/20 to-white
                        @else bg-slate-50/60
                        @endif">
                        <div class="flex items-center gap-3">
                            <!-- Stage Icon -->
                            <div class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 shadow-xs
                                @if($isCutting) bg-slate-100 text-slate-700
                                @elseif($isJahit) bg-purple-100 text-purple-700
                                @elseif($isPrinting) bg-[#0e3f32] text-white shadow-sm shadow-[#0e3f32]/25
                                @elseif($isPacking) bg-amber-100 text-amber-700
                                @elseif($isSelesai) bg-emerald-100 text-emerald-800
                                @endif">
                                @if($isCutting)
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.121 14.121L19 19m-7-7l7-7m-7 7l-2.879 2.879a3 3 0 11-4.242-4.242L12 12m0 0l2.879-2.879a3 3 0 114.242 4.242L12 12z"/></svg>
                                @elseif($isJahit)
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                                @elseif($isPrinting)
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01"/></svg>
                                @elseif($isPacking)
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                                @elseif($isSelesai)
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                @endif
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <h3 class="font-extrabold text-sm sm:text-base text-slate-900 tracking-tight">
                                        {{ $column['title'] }}
                                    </h3>
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold
                                        @if($isCutting) bg-slate-100 text-slate-800 border border-slate-200
                                        @elseif($isJahit) bg-purple-100 text-purple-900 border border-purple-200
                                        @elseif($isPrinting) bg-[#0e3f32] text-white shadow-sm shadow-[#0e3f32]/25
                                        @elseif($isPacking) bg-amber-100 text-amber-900 border border-amber-200
                                        @elseif($isSelesai) bg-emerald-100 text-emerald-900 border border-emerald-200
                                        @endif">
                                        {{ $column['items']->count() }} Pesanan
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500 font-normal mt-0.5">{{ $column['desc'] }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Stage Cards Body -->
                    <div class="p-4 sm:p-5">
                        @if($column['items']->count() > 0)
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                                @foreach($column['items'] as $item)
                                    @php
                                        $pipelineStages = $item->tahapan_list;
                                        $currStageIdx = array_search($item->status_produksi, $pipelineStages);
                                        $totalStages = count($pipelineStages);
                                        $stepNumber = ($currStageIdx !== false ? $currStageIdx + 1 : 1);
                                    @endphp
                                    <div onclick="window.location.href='{{ route('transactions.detail', $item) }}'"
                                         class="bg-white p-4 rounded-xl border transition-all space-y-3 shadow-2xs hover:shadow-md cursor-pointer hover:border-[#0e3f32] hover:-translate-y-0.5 active:scale-[0.99] group flex flex-col justify-between
                                            {{ $item->is_overdue ? 'border-rose-300 ring-1 ring-rose-200 bg-rose-50/20' : 'border-slate-200/90' }}">
                                        
                                        <div class="space-y-3">
                                            <!-- Header: Invoice & Deadline -->
                                            <div class="flex items-center justify-between gap-2">
                                                <a href="{{ route('transactions.detail', $item) }}" class="font-mono text-xs font-bold text-[#0e3f32] group-hover:underline tracking-tight truncate">
                                                    {{ $item->invoice_no }}
                                                </a>
                                                @if($item->is_overdue)
                                                    <span class="px-2.5 py-0.5 rounded-full bg-rose-600 text-white text-xs font-semibold flex items-center gap-1 shadow-2xs shrink-0">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-white"></span>
                                                        <span>Terlambat</span>
                                                    </span>
                                                @elseif($item->is_deadline_near)
                                                    <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-900 border border-amber-300 text-xs font-semibold shrink-0">
                                                        H-{{ \Carbon\Carbon::today()->diffInDays(\Carbon\Carbon::parse($item->deadline)) }}
                                                    </span>
                                                @else
                                                    <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 text-xs font-medium shrink-0">
                                                        {{ $item->deadline->format('d M') }}
                                                    </span>
                                                @endif
                                            </div>

                                            <!-- Customer Info & Specs -->
                                            <div>
                                                <h4 class="text-sm font-bold text-slate-900 truncate group-hover:text-[#0e3f32] transition-colors">
                                                    {{ $item->customer->nama ?? '-' }}
                                                </h4>
                                                <p class="text-xs text-slate-500 font-medium truncate mt-0.5">
                                                    <span class="text-slate-800 font-semibold">{{ $item->details->sum('jumlah') }} pcs</span> &bull; {{ $item->details->first()?->nama_produk_snapshot ?? 'Item Sablon' }}
                                                    @if($item->details->count() > 1)
                                                        <span class="text-slate-400 font-normal">(+{{ $item->details->count() - 1 }})</span>
                                                    @endif
                                                </p>
                                            </div>

                                            <!-- Progress Bar -->
                                            <div class="flex items-center gap-1" title="Tahap {{ $stepNumber }} dari {{ $totalStages }}: {{ ucfirst($item->status_produksi) }}">
                                                @foreach($pipelineStages as $sIndex => $stgKey)
                                                    <div class="h-1 flex-1 rounded-full transition-all {{ $sIndex <= $currStageIdx ? 'bg-[#0e3f32]' : 'bg-slate-200' }}"></div>
                                                @endforeach
                                            </div>
                                        </div>

                                        <!-- Footer Actions -->
                                        <div class="pt-2.5 mt-1 border-t border-slate-100 flex items-center justify-between gap-2" onclick="event.stopPropagation()">
                                            <button type="button" 
                                                    wire:click="openStatusModal({{ $item->id }})" 
                                                    class="text-xs font-medium text-slate-500 hover:text-slate-800 p-1.5 rounded-lg hover:bg-slate-100 transition-colors cursor-pointer"
                                                    title="Catatan / Pindah Tahap Manual">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v.01M12 12v.01M12 19v.01M12 6a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2z"/></svg>
                                            </button>

                                            @if($key !== 'selesai')
                                                @php
                                                    $next = $item->getNextStage();
                                                @endphp
                                                <button type="button" 
                                                        wire:click="advanceStage({{ $item->id }})"
                                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-[#0e3f32] hover:bg-[#124b3c] active:scale-95 text-white text-xs font-bold rounded-xl shadow-xs transition-all cursor-pointer">
                                                    <span>Lanjut: {{ ucfirst($next ?? 'Selesai') }}</span>
                                                    <svg class="w-3.5 h-3.5 text-emerald-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                                                </button>
                                            @else
                                                <a href="{{ route('transactions.detail', $item) }}" 
                                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 text-xs font-bold rounded-xl transition-colors">
                                                    <span>Siap Diambil</span>
                                                    <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                                </a>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="py-6 flex items-center justify-center gap-2 text-xs text-slate-400 bg-slate-50/50 rounded-xl border border-dashed border-slate-200">
                                <svg class="w-4 h-4 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span>Tidak ada antrean pesanan pada tahap {{ strtolower($column['title']) }}.</span>
                            </div>
                        @endif
                    </div>

                </div>

                <!-- Directional Flow Indicator (except for last stage) -->
                @if(! $loop->last)
                    <div class="flex justify-center -my-3">
                        <div class="w-7 h-7 rounded-full bg-white border border-slate-200 shadow-2xs flex items-center justify-center text-slate-400">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 14l-7 7m0 0l-7-7m7 7V3"/></svg>
                        </div>
                    </div>
                @endif
            @endforeach
        </div>
    @endif

    <!-- Status Change Modal -->
    @if($showStatusModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <!-- Overlay Backdrop -->
            <div class="fixed inset-0 bg-slate-900/60 transition-opacity" wire:click="$set('showStatusModal', false)" aria-hidden="true"></div>

            <!-- Centered Modal Container -->
            <div class="flex min-h-screen items-center justify-center p-4 text-center">
                <div class="relative z-10 w-full max-w-sm transform overflow-hidden rounded-3xl bg-white p-6 text-left shadow-2xl transition-all border border-slate-200" wire:click.stop>
                    <form wire:submit="submitStatusModal">
                        <h3 class="text-base font-black text-slate-900 mb-1">Pindahkan Tahap Produksi</h3>
                        @if($selectedTransaction)
                            <div class="mb-3 p-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                                <span class="font-mono font-bold text-[#0e3f32] block">{{ $selectedTransaction->invoice_no }}</span>
                                <span class="text-[10px] text-slate-500">Alur: {{ $selectedTransaction->pipeline_label }}</span>
                            </div>
                        @endif

                        <div class="space-y-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Pilih Tahap Tujuan</label>
                                <select wire:model="newStatus" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold focus:ring-2 focus:ring-[#0e3f32] focus:outline-none">
                                    @if($selectedTransaction)
                                        @foreach(\App\Models\Transaction::STAGE_LABELS as $sKey => $sLabel)
                                            @php
                                                $isInPipeline = $selectedTransaction->hasStage($sKey);
                                            @endphp
                                            <option value="{{ $sKey }}">
                                                {{ $sLabel }} {{ $isInPipeline ? '[Alur Pesanan]' : '[Di Luar Alur]' }}
                                            </option>
                                        @endforeach
                                    @else
                                        <option value="cutting">Cutting (Pemotongan Bahan)</option>
                                        <option value="jahit">Jahit (Penjahitan Pola)</option>
                                        <option value="printing">Printing (Sablon / Cetak)</option>
                                        <option value="packing">Packing (Finishing & Kemas)</option>
                                        <option value="selesai">Selesai (Siap Diambil)</option>
                                    @endif
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Catatan Tambahan (Opsional)</label>
                                <textarea wire:model="statusNotes" rows="2" placeholder="Keterangan pengerjaan oleh petugas..." class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:ring-2 focus:ring-[#0e3f32] focus:outline-none"></textarea>
                            </div>
                        </div>

                        <div class="mt-6 flex items-center justify-end gap-2 border-t border-slate-100 pt-3">
                            <button type="button" wire:click="$set('showStatusModal', false)" class="px-4 py-2 text-xs font-bold text-slate-600 hover:text-slate-800 rounded-xl hover:bg-slate-100">Batal</button>
                            <button type="submit" class="px-5 py-2 bg-[#0e3f32] hover:bg-[#124b3c] text-white text-xs font-bold rounded-xl shadow-md shadow-[#0e3f32]/20">Simpan Perubahan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
