<?php

use App\Models\EmailLookupLog;
use App\Models\StudentEmailRecord;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Crypt;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts::app')] #[Title('Email Portal Dashboard | BMA ICT Admin')] class extends Component
{
    use WithPagination;

    #[Url(as: 'outcome')]
    public string $outcomeFilter = '';

    #[Url(as: 'q')]
    public string $searchQuery = '';

    #[Url(as: 'student_q')]
    public string $studentSearch = '';

    public string $window = '7d'; // 24h, 7d, 30d

    public function updatedOutcomeFilter(): void
    {
        $this->resetPage();
    }

    public function updatedSearchQuery(): void
    {
        $this->resetPage();
    }

    public function updatedStudentSearch(): void
    {
        $this->resetPage('studentsPage');
    }

    public function updatedWindow(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['outcomeFilter', 'searchQuery', 'window']);
        $this->resetPage();
    }

    public function resetStudentSearch(): void
    {
        $this->reset('studentSearch');
        $this->resetPage('studentsPage');
    }

    private function windowStart()
    {
        return match ($this->window) {
            '24h' => now()->subDay(),
            '30d' => now()->subDays(30),
            default => now()->subDays(7),
        };
    }

    public function decryptInitialPassword(StudentEmailRecord $student): ?string
    {
        try {
            $raw = $student->initial_password_encrypted;

            if (blank($raw)) {
                return null;
            }

            return Crypt::decryptString($raw);
        } catch (DecryptException) {
            return null;
        }
    }

    #[Computed]
    public function stats(): array
    {
        $since = $this->windowStart();

        $totalRecords = StudentEmailRecord::count();
        $recordsWithPasswords = StudentEmailRecord::whereNotNull('initial_password_encrypted')->count();
        $batchCount = StudentEmailRecord::whereNotNull('source_batch')->distinct('source_batch')->count('source_batch');

        $logCounts = EmailLookupLog::query()
            ->where('created_at', '>=', $since)
            ->selectRaw('outcome, COUNT(*) as total')
            ->groupBy('outcome')
            ->pluck('total', 'outcome');

        $matched = (int) ($logCounts['matched'] ?? 0);
        $mismatch = (int) ($logCounts['mismatch'] ?? 0);
        $notFound = (int) ($logCounts['not_found'] ?? 0);
        $rateLimited = (int) ($logCounts['rate_limited'] ?? 0);
        $totalLookups = $matched + $mismatch + $notFound + $rateLimited;

        return [
            'total_records' => $totalRecords,
            'records_with_passwords' => $recordsWithPasswords,
            'batch_count' => $batchCount,
            'total_lookups' => $totalLookups,
            'matched' => $matched,
            'mismatch' => $mismatch,
            'not_found' => $notFound,
            'rate_limited' => $rateLimited,
            'match_rate' => $totalLookups > 0 ? round(($matched / $totalLookups) * 100, 1) : 0.0,
        ];
    }

    #[Computed]
    public function recentBatches()
    {
        return StudentEmailRecord::query()
            ->whereNotNull('source_batch')
            ->selectRaw('source_batch, COUNT(*) as total_records, MAX(imported_at) as last_imported_at')
            ->groupBy('source_batch')
            ->orderByDesc('last_imported_at')
            ->limit(6)
            ->get();
    }

    #[Computed]
    public function studentRecords()
    {
        return StudentEmailRecord::query()
            ->when(trim($this->studentSearch) !== '', function (Builder $query): void {
                $term = trim($this->studentSearch);
                $query->where(function (Builder $sub) use ($term): void {
                    $sub->where('admission_number', 'like', "%{$term}%")
                        ->orWhere('first_name', 'like', "%{$term}%")
                        ->orWhere('last_name', 'like', "%{$term}%")
                        ->orWhere('email_address', 'like', "%{$term}%")
                        ->orWhere('org_unit_path', 'like', "%{$term}%")
                        ->orWhere('source_batch', 'like', "%{$term}%");
                });
            })
            ->latest('imported_at')
            ->paginate(10, ['*'], 'studentsPage');
    }

    #[Computed]
    public function auditLogs()
    {
        return EmailLookupLog::query()
            ->with('studentEmailRecord:id,email_address,org_unit_path')
            ->when($this->outcomeFilter !== '', function (Builder $query): void {
                $query->where('outcome', $this->outcomeFilter);
            })
            ->when(trim($this->searchQuery) !== '', function (Builder $query): void {
                $term = strtoupper(trim($this->searchQuery));
                $query->where(function (Builder $sub) use ($term): void {
                    $sub->where('admission_number', 'like', "%{$term}%")
                        ->orWhere('ip_address', 'like', "%{$term}%");
                });
            })
            ->latest()
            ->paginate(10);
    }
};
?>

<div class="min-h-screen bg-slate-50/70">
    @php
    $loginToast = session()->pull('toast');
    @endphp

    @if ($loginToast)
    <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 4500)" x-show="show"
        x-transition:enter="transition ease-out duration-200" x-transition:enter-start="-translate-y-2 opacity-0"
        x-transition:enter-end="translate-y-0 opacity-100" x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" role="status" aria-live="polite"
        class="fixed top-5 right-5 z-[60] flex max-w-sm items-start gap-3 rounded-xl border border-emerald-200 bg-white px-4 py-3 shadow-lg ring-1 ring-[#005f82]/10">
        <span
            class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200">
            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
            </svg>
        </span>

        <div class="min-w-0 flex-1 text-xs">
            <p class="font-extrabold text-[#005f82]">{{ $loginToast['title'] ?? 'Success' }}</p>
            <p class="mt-0.5 text-slate-600">{{ $loginToast['message'] ?? 'You are logged in.' }}</p>
        </div>

        <button type="button" @click="show = false"
            class="cursor-pointer rounded-md p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
            aria-label="Dismiss notification">
            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>
    @endif
    {{-- Sticky BMA Admin Header --}}
    <header class="sticky top-0 z-50 w-full overflow-hidden border-b border-white/15 bg-[#009ED8] shadow-md">
        <div class="pointer-events-none absolute inset-0 opacity-15">
            <div class="absolute -right-20 -top-20 h-64 w-64 rounded-full border-[30px] border-white"></div>
            <div class="absolute -right-5 -bottom-32 h-72 w-72 rounded-full border-[20px] border-white"></div>
        </div>

        <div
            class="relative mx-auto flex max-w-6xl flex-col gap-2.5 px-4 py-2.5 sm:px-6 md:flex-row md:items-center md:justify-between lg:px-8">
            {{-- Brand --}}
            <div class="flex min-w-0 items-center gap-3 sm:gap-3.5">
                <div
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-white/40 bg-gradient-to-br from-white via-white to-sky-50 p-1 shadow-md shadow-[#005a7d]/30 ring-2 ring-white/15 sm:h-14 sm:w-14">
                    <img src="{{ asset('images/BMA_Logo.png') }}" alt="Bandari Maritime Academy Logo"
                        class="h-full w-full object-contain"
                        onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');" />
                    <div class="hidden text-center leading-none">
                        <span class="block text-[10px] font-extrabold text-[#073B65]">BMA</span>
                        <span class="block text-[7px] font-bold uppercase text-amber-600">MSA</span>
                    </div>
                </div>

                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1
                            class="text-base font-extrabold leading-tight tracking-wide text-white sm:text-lg md:text-xl">
                            Student Email Portal Console
                        </h1>
                        <span
                            class="inline-flex items-center rounded-full border border-white/20 bg-white/10 px-2 py-0.5 text-[10px] font-bold text-[#F4C542]">
                            Local DB Mode
                        </span>
                    </div>
                    <div class="mt-0.5 flex items-center gap-2">
                        <div class="h-[2px] w-6 shrink-0 rounded-full bg-[#F4C542]"></div>
                        <p
                            class="truncate text-[10px] font-semibold uppercase tracking-[0.14em] text-white/90 sm:text-[11px] sm:tracking-[0.16em]">
                            Bandari Maritime Academy &middot; ICT Division
                        </p>
                    </div>
                </div>
            </div>

            {{-- Actions --}}
            <div class="flex w-full flex-wrap items-center gap-2 md:w-auto md:shrink-0 md:flex-nowrap">
                {{-- @can('emailgen.import') --}}
                <a href="{{ route('admin.emailgen.import') }}"
                    class="inline-flex flex-1 cursor-pointer items-center justify-center gap-1.5 rounded-lg border border-[#F4C542] bg-[#005f82] px-3 py-1.5 text-xs font-bold text-white transition hover:bg-[#F4C542] hover:text-[#004b66] md:flex-none">
                    <span class="truncate">Import Student Emails</span>
                </a>
                {{-- @endcan --}}

                <a href="{{ url('/') }}"
                    class="inline-flex cursor-pointer items-center justify-center rounded-lg border border-white/25 bg-white/10 px-3 py-1.5 text-xs font-bold text-white transition hover:bg-white/20">
                    <span>Public Lookup</span>
                </a>

                <form method="POST" action="{{ route('logout') }}" class="inline">
                    @csrf
                    <button type="submit"
                        class="inline-flex shrink-0 cursor-pointer items-center justify-center gap-1.5 rounded-lg border border-rose-200/40 bg-rose-600/85 px-3 py-1.5 text-xs font-bold text-white transition hover:bg-rose-600 focus:outline-none focus:ring-2 focus:ring-rose-300/60">
                        <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                            stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                        </svg>
                        <span>Logout</span>
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-6xl space-y-4 px-4 py-4 sm:px-6 sm:py-5 lg:px-8">
        {{-- Controls Strip --}}
        <div
            class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[#009ED8]/25 bg-white px-4 py-2 shadow-2xs">
            <div class="flex items-center gap-2.5">
                <span class="relative flex h-2 w-2 shrink-0">
                    <span
                        class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span>
                    <span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-500"></span>
                </span>
                <div class="flex flex-wrap items-baseline gap-x-2 gap-y-0.5 text-xs">
                    <span class="font-bold text-[#005f82]">BMA Student Emails Dasboard</span>
                    <span class="hidden text-slate-300 sm:inline">|</span>
                    <span class="text-[11px] text-slate-500">
                        Showing <span class="font-mono font-semibold text-slate-700">{{ match($window) { '24h' => 'last
                            24 hours', '30d' => 'last 30 days', default => 'last 7 days' } }}</span>
                    </span>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <span wire:loading wire:target="window"
                    class="inline-flex items-center gap-1 text-[11px] font-semibold text-[#0077a3]">
                    <svg class="h-3 w-3 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4">
                        </circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                    </svg>
                    Updating...
                </span>

                <div
                    class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-100/80 p-0.5 text-[11px] font-bold">
                    @foreach (['24h' => '24h', '7d' => '7 days', '30d' => '30 days'] as $key => $label)
                    <button type="button" wire:click="$set('window', '{{ $key }}')" wire:loading.attr="disabled"
                        wire:target="window"
                        @class([ 'cursor-pointer rounded-md px-2.5 py-1 transition disabled:opacity-60'
                        , 'bg-[#005f82] text-white shadow-2xs ring-1 ring-[#004b66]/20'=> $window === $key,
                        'text-slate-600 hover:bg-white/70 hover:text-[#005f82]' => $window !== $key,
                        ])
                        >
                        {{ $label }}
                    </button>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- KPI Cards --}}
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            <div class="overflow-hidden rounded-xl border border-slate-200/90 bg-white shadow-2xs">
                <div class="h-1 w-full bg-[#005f82]"></div>
                <div class="p-3.5">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">BMA Student
                        Emails</span>
                    <span class="mt-1 block font-mono text-xl font-extrabold text-[#005f82]">
                        {{ number_format($this->stats['total_records']) }}
                    </span>
                    <span class="mt-0.5 block text-[11px] text-slate-500">
                        {{ number_format($this->stats['batch_count']) }} batches · {{
                        number_format($this->stats['records_with_passwords']) }} w/ init pass
                    </span>
                </div>
            </div>

            <div class="overflow-hidden rounded-xl border border-slate-200/90 bg-white shadow-2xs">
                <div class="h-1 w-full bg-[#009ED8]"></div>
                <div class="p-3.5">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Lookups ({{
                        $window }})</span>
                    <span class="mt-1 block font-mono text-xl font-extrabold text-slate-900">
                        {{ number_format($this->stats['total_lookups']) }}
                    </span>
                    <span class="mt-0.5 block text-[11px] font-semibold text-emerald-700">
                        {{ $this->stats['match_rate'] }}% matched
                    </span>
                </div>
            </div>

            <div class="overflow-hidden rounded-xl border border-slate-200/90 bg-white shadow-2xs">
                <div class="h-1 w-full bg-amber-400"></div>
                <div class="p-3.5">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Mismatches &amp;
                        Not Found</span>
                    <span class="mt-1 block font-mono text-xl font-extrabold text-amber-700">
                        {{ number_format($this->stats['mismatch'] + $this->stats['not_found']) }}
                    </span>
                    <span class="mt-0.5 block text-[11px] text-slate-500">
                        {{ $this->stats['mismatch'] }} mismatch · {{ $this->stats['not_found'] }} missing
                    </span>
                </div>
            </div>

            <div class="overflow-hidden rounded-xl border border-slate-200/90 bg-white shadow-2xs">
                <div class="h-1 w-full bg-rose-500"></div>
                <div class="p-3.5">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Rate
                        Limited</span>
                    <span class="mt-1 block font-mono text-xl font-extrabold text-rose-700">
                        {{ number_format($this->stats['rate_limited']) }}
                    </span>
                    <span class="mt-0.5 block text-[11px] text-slate-500">
                        5/min per IP + adm throttle
                    </span>
                </div>
            </div>
        </div>

        {{-- Student Email Records Card --}}
        <div class="overflow-hidden rounded-xl border border-slate-200/90 bg-white shadow-2xs">
            <div class="h-1 w-full bg-gradient-to-r from-[#005f82] via-[#009ED8] to-[#F4C542]"></div>

            <div
                class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 bg-[#0077a3]/[0.04] px-4 py-3">
                <div>
                    <h2 class="text-sm font-extrabold text-[#005f82]">Student Email Records</h2>
                    <p class="text-[11px] text-slate-500">
                        Search imported student accounts by admission number, name, email, org unit, or batch.
                    </p>
                </div>

                <div class="flex items-center gap-2">
                    <div class="relative">
                        <input type="text" wire:model.live.debounce.300ms="studentSearch"
                            placeholder="Search student emails..."
                            class="w-52 rounded-lg border border-slate-200 bg-white py-1.5 pl-8 pr-3 text-xs text-slate-800 focus:border-[#009ED8] focus:outline-none focus:ring-2 focus:ring-[#009ED8]/20 sm:w-64">
                        <svg class="pointer-events-none absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400"
                            fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
                        </svg>
                    </div>

                    @if ($studentSearch !== '')
                    <button type="button" wire:click="resetStudentSearch"
                        class="cursor-pointer rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-bold text-slate-600 hover:text-[#005f82]">
                        Clear
                    </button>
                    @endif
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-xs">
                    <thead
                        class="bg-slate-50/70 text-left text-[10px] font-bold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-2">Admission No.</th>
                            <th class="px-3 py-2">Student Name</th>
                            <th class="px-3 py-2">Email Address</th>
                            <th class="px-3 py-2">Password</th>
                            <th class="px-3 py-2">Org Unit</th>
                            <th class="px-4 py-2 text-right">Batch</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($this->studentRecords as $student)
                        @php
                        $password = $this->decryptInitialPassword($student);
                        @endphp
                        <tr class="transition hover:bg-[#009ED8]/[0.03]">
                            <td class="whitespace-nowrap px-4 py-2">
                                <div x-data="{ copied: false }" class="inline-flex items-center gap-1.5">
                                    <span class="font-mono font-bold text-[#005f82]">{{ $student->admission_number
                                        }}</span>
                                    <button type="button"
                                        @click="navigator.clipboard.writeText(@js($student->admission_number)); copied = true; setTimeout(() => copied = false, 1500)"
                                        class="cursor-pointer rounded border border-slate-200 bg-white px-1.5 py-0.5 text-[10px] font-bold text-slate-500 hover:border-[#009ED8] hover:text-[#009ED8]">
                                        <span x-show="!copied">Copy</span>
                                        <span x-show="copied" x-cloak class="text-emerald-700">Copied</span>
                                    </button>
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-3 py-2 font-medium text-slate-800">
                                {{ trim("{$student->first_name} {$student->last_name}") }}
                            </td>
                            <td class="px-3 py-2">
                                <div x-data="{ copied: false }" class="inline-flex items-center gap-1.5">
                                    <span class="font-mono text-[#005f82]">{{ $student->email_address }}</span>
                                    <button type="button"
                                        @click="navigator.clipboard.writeText(@js($student->email_address)); copied = true; setTimeout(() => copied = false, 1500)"
                                        class="cursor-pointer rounded border border-slate-200 bg-white px-1.5 py-0.5 text-[10px] font-bold text-slate-500 hover:border-[#009ED8] hover:text-[#009ED8]">
                                        <span x-show="!copied">Copy</span>
                                        <span x-show="copied" x-cloak class="text-emerald-700">Copied</span>
                                    </button>
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-3 py-2">
                                @if (filled($password))
                                <div x-data="{ revealed: false, copied: false }"
                                    class="inline-flex items-center gap-1.5">
                                    <span class="font-mono text-slate-700"
                                        x-text="revealed ? @js($password) : '••••••••'"></span>
                                    <button type="button" @click="revealed = !revealed"
                                        class="cursor-pointer rounded border border-slate-200 bg-white px-1.5 py-0.5 text-[10px] font-bold text-slate-500 hover:border-[#009ED8] hover:text-[#009ED8]">
                                        <span x-show="!revealed">Show</span>
                                        <span x-show="revealed" x-cloak>Hide</span>
                                    </button>
                                    <button type="button"
                                        @click="navigator.clipboard.writeText(@js($password)); copied = true; setTimeout(() => copied = false, 1500)"
                                        class="cursor-pointer rounded border border-slate-200 bg-white px-1.5 py-0.5 text-[10px] font-bold text-slate-500 hover:border-[#009ED8] hover:text-[#009ED8]">
                                        <span x-show="!copied">Copy</span>
                                        <span x-show="copied" x-cloak class="text-emerald-700">Copied</span>
                                    </button>
                                </div>
                                @else
                                <span class="font-mono text-[11px] text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="px-3 py-2 font-mono text-[11px] text-slate-500">
                                {{ $student->org_unit_path }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-2 text-right font-mono text-[11px] text-slate-500">
                                {{ $student->source_batch ?? '—' }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-xs text-slate-400">
                                No student records match your search.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($this->studentRecords->hasPages())
            <div
                class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 bg-slate-50/50 px-4 py-2 text-[11px]">
                <p class="text-slate-500">
                    Showing
                    <span class="font-mono font-bold text-[#005f82]">{{ $this->studentRecords->firstItem()
                        }}</span>–<span class="font-mono font-bold text-[#005f82]">{{ $this->studentRecords->lastItem()
                        }}</span>
                    of
                    <span class="font-mono font-bold text-slate-700">{{ number_format($this->studentRecords->total())
                        }}</span>
                </p>

                <nav class="inline-flex items-center gap-1" aria-label="Student records pagination">
                    {{-- Previous --}}
                    <button type="button" wire:click="previousPage('studentsPage')"
                        @disabled($this->studentRecords->onFirstPage())
                        class="inline-flex h-7 cursor-pointer items-center rounded-md border border-slate-200 bg-white
                        px-2 font-bold text-slate-600 transition hover:border-[#009ED8] hover:text-[#005f82]
                        disabled:cursor-not-allowed disabled:opacity-40">
                        &larr; Prev
                    </button>

                    {{-- Compact Page Window --}}
                    @php
                    $current = $this->studentRecords->currentPage();
                    $last = $this->studentRecords->lastPage();
                    $start = max(1, $current - 1);
                    $end = min($last, $current + 1);
                    @endphp

                    @if ($start > 1)
                    <button type="button" wire:click="gotoPage(1, 'studentsPage')"
                        class="inline-flex h-7 min-w-7 cursor-pointer items-center justify-center rounded-md border border-slate-200 bg-white px-1.5 font-mono font-semibold text-slate-600 transition hover:border-[#009ED8] hover:text-[#005f82]">
                        1
                    </button>
                    @if ($start > 2)
                    <span class="px-1 text-slate-400">…</span>
                    @endif
                    @endif

                    @for ($page = $start; $page <= $end; $page++) <button type="button"
                        wire:click="gotoPage({{ $page }}, 'studentsPage')"
                        @class([ 'inline-flex h-7 min-w-7 cursor-pointer items-center justify-center rounded-md border px-1.5 font-mono font-bold transition'
                        , 'border-[#005f82] bg-[#005f82] text-white shadow-2xs'=> $page === $current,
                        'border-slate-200 bg-white text-slate-600 hover:border-[#009ED8] hover:text-[#005f82]' => $page
                        !== $current,
                        ])>
                        {{ $page }}
                        </button>
                        @endfor

                        @if ($end < $last) @if ($end < $last - 1) <span class="px-1 text-slate-400">…</span>
                            @endif
                            <button type="button" wire:click="gotoPage({{ $last }}, 'studentsPage')"
                                class="inline-flex h-7 min-w-7 cursor-pointer items-center justify-center rounded-md border border-slate-200 bg-white px-1.5 font-mono font-semibold text-slate-600 transition hover:border-[#009ED8] hover:text-[#005f82]">
                                {{ $last }}
                            </button>
                            @endif

                            {{-- Next --}}
                            <button type="button" wire:click="nextPage('studentsPage')"
                                @disabled(!$this->studentRecords->hasMorePages())
                                class="inline-flex h-7 cursor-pointer items-center rounded-md border border-slate-200
                                bg-white px-2 font-bold text-slate-600 transition hover:border-[#009ED8]
                                hover:text-[#005f82] disabled:cursor-not-allowed disabled:opacity-40">
                                Next &rarr;
                            </button>
                </nav>
            </div>
            @endif
        </div>

        {{-- Audit Logs + Recent Batches --}}
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
            {{-- Audit Logs Table --}}
            <div class="overflow-hidden rounded-xl border border-slate-200/90 bg-white shadow-2xs lg:col-span-8">
                <div
                    class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 bg-[#0077a3]/[0.04] px-4 py-3">
                    <h2 class="text-sm font-extrabold text-[#005f82]">Lookup Audit Logs</h2>

                    <div class="flex flex-wrap items-center gap-2">
                        <input type="text" wire:model.live.debounce.300ms="searchQuery" placeholder="Admission or IP..."
                            class="w-36 rounded-lg border border-slate-200 bg-white px-2.5 py-1 font-mono text-xs text-slate-800 focus:border-[#009ED8] focus:outline-none focus:ring-2 focus:ring-[#009ED8]/20 sm:w-44">

                        <select wire:model.live="outcomeFilter"
                            class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 focus:border-[#009ED8] focus:outline-none">
                            <option value="">All outcomes</option>
                            <option value="matched">Matched</option>
                            <option value="mismatch">Mismatch</option>
                            <option value="not_found">Not found</option>
                            <option value="rate_limited">Rate limited</option>
                        </select>

                        @if ($outcomeFilter !== '' || $searchQuery !== '' || $window !== '7d')
                        <button type="button" wire:click="resetFilters"
                            class="cursor-pointer rounded-lg border border-slate-200 bg-white px-2 py-1 text-[11px] font-bold text-slate-600 hover:text-[#005f82]">
                            Reset
                        </button>
                        @endif
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-xs">
                        <thead
                            class="bg-slate-50/70 text-left text-[10px] font-bold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-4 py-2">Admission</th>
                                <th class="px-3 py-2">Outcome</th>
                                <th class="px-3 py-2">IP Address</th>
                                <th class="px-4 py-2 text-right">When</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($this->auditLogs as $log)
                            @php
                            $badge = match ($log->outcome) {
                            'matched' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
                            'mismatch' => 'bg-amber-50 text-amber-800 ring-amber-200',
                            'rate_limited' => 'bg-rose-50 text-rose-700 ring-rose-200',
                            default => 'bg-slate-100 text-slate-700 ring-slate-200',
                            };
                            @endphp
                            <tr class="transition hover:bg-[#009ED8]/[0.03]">
                                <td class="px-4 py-2">
                                    <span class="block font-mono font-bold text-[#005f82]">{{ $log->admission_number
                                        }}</span>
                                    @if ($log->studentEmailRecord?->email_address)
                                    <span class="block font-mono text-[10px] text-slate-400">
                                        {{ $log->studentEmailRecord->email_address }}
                                    </span>
                                    @endif
                                </td>
                                <td class="px-3 py-2">
                                    <span
                                        class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-bold ring-1 {{ $badge }}">
                                        {{ str_replace('_', ' ', $log->outcome) }}
                                    </span>
                                </td>
                                <td class="px-3 py-2 font-mono text-[11px] text-slate-600">{{ $log->ip_address }}</td>
                                <td class="whitespace-nowrap px-4 py-2 text-right text-[11px] text-slate-500">
                                    {{ $log->created_at?->diffForHumans() }}
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="px-4 py-8 text-center text-xs text-slate-400">
                                    No lookup logs match the selected filters.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($this->auditLogs->hasPages())
                <div
                    class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 bg-slate-50/50 px-4 py-2 text-[11px]">
                    <p class="text-slate-500">
                        Showing
                        <span class="font-mono font-bold text-[#005f82]">{{ $this->auditLogs->firstItem()
                            }}</span>–<span class="font-mono font-bold text-[#005f82]">{{ $this->auditLogs->lastItem()
                            }}</span>
                        of
                        <span class="font-mono font-bold text-slate-700">{{ number_format($this->auditLogs->total())
                            }}</span>
                    </p>

                    <nav class="inline-flex items-center gap-1" aria-label="Audit logs pagination">
                        {{-- Previous --}}
                        <button type="button" wire:click="previousPage" @disabled($this->auditLogs->onFirstPage())
                            class="inline-flex h-7 cursor-pointer items-center rounded-md border border-slate-200
                            bg-white px-2 font-bold text-slate-600 transition hover:border-[#009ED8]
                            hover:text-[#005f82] disabled:cursor-not-allowed disabled:opacity-40"
                            >
                            &larr; Prev
                        </button>

                        {{-- Compact Page Window --}}
                        @php
                        $current = $this->auditLogs->currentPage();
                        $last = $this->auditLogs->lastPage();
                        $start = max(1, $current - 1);
                        $end = min($last, $current + 1);
                        @endphp

                        @if ($start > 1)
                        <button type="button" wire:click="gotoPage(1)"
                            class="inline-flex h-7 min-w-7 cursor-pointer items-center justify-center rounded-md border border-slate-200 bg-white px-1.5 font-mono font-semibold text-slate-600 transition hover:border-[#009ED8] hover:text-[#005f82]">
                            1
                        </button>
                        @if ($start > 2)
                        <span class="px-1 text-slate-400">…</span>
                        @endif
                        @endif

                        @for ($page = $start; $page <= $end; $page++) <button type="button"
                            wire:click="gotoPage({{ $page }})"
                            @class([ 'inline-flex h-7 min-w-7 cursor-pointer items-center justify-center rounded-md border px-1.5 font-mono font-bold transition'
                            , 'border-[#005f82] bg-[#005f82] text-white shadow-2xs'=> $page === $current,
                            'border-slate-200 bg-white text-slate-600 hover:border-[#009ED8] hover:text-[#005f82]' =>
                            $page !== $current,
                            ])
                            >
                            {{ $page }}
                            </button>
                            @endfor

                            @if ($end < $last) @if ($end < $last - 1) <span class="px-1 text-slate-400">…</span>
                                @endif
                                <button type="button" wire:click="gotoPage({{ $last }})"
                                    class="inline-flex h-7 min-w-7 cursor-pointer items-center justify-center rounded-md border border-slate-200 bg-white px-1.5 font-mono font-semibold text-slate-600 transition hover:border-[#009ED8] hover:text-[#005f82]">
                                    {{ $last }}
                                </button>
                                @endif

                                {{-- Next --}}
                                <button type="button" wire:click="nextPage" @disabled(!
                                    $this->auditLogs->hasMorePages())
                                    class="inline-flex h-7 cursor-pointer items-center rounded-md border
                                    border-slate-200 bg-white px-2 font-bold text-slate-600 transition
                                    hover:border-[#009ED8] hover:text-[#005f82] disabled:cursor-not-allowed
                                    disabled:opacity-40"
                                    >
                                    Next &rarr;
                                </button>
                    </nav>
                </div>
                @endif
            </div>

            {{-- Right Column: Recent Batches --}}
            <div class="lg:col-span-4">
                <div class="overflow-hidden rounded-xl border border-slate-200/90 bg-white shadow-2xs">
                    <div
                        class="flex items-center justify-between border-b border-slate-100 bg-[#0077a3]/[0.04] px-4 py-3">
                        <h2 class="text-sm font-extrabold text-[#005f82]">Recent Batches</h2>
                        {{-- @can('emailgen.import') --}}
                        <a href="{{ route('admin.emailgen.import') }}"
                            class="text-[11px] font-bold text-[#009ED8] hover:underline">
                            + Upload
                        </a>
                        {{-- @endcan --}}
                    </div>

                    <div class="divide-y divide-slate-100 text-xs">
                        @forelse ($this->recentBatches as $batch)
                        <div class="flex items-center justify-between gap-2 px-4 py-2.5">
                            <div class="min-w-0">
                                <p class="truncate font-mono font-semibold text-[#005f82]"
                                    title="{{ $batch->source_batch }}">
                                    {{ $batch->source_batch }}
                                </p>
                                <p class="text-[10px] text-slate-400">
                                    {{ optional($batch->last_imported_at)->diffForHumans() }}
                                </p>
                            </div>
                            <span
                                class="shrink-0 rounded-md bg-slate-100 px-2 py-0.5 font-mono text-[11px] font-bold text-slate-700">
                                {{ number_format($batch->total_records) }}
                            </span>
                        </div>
                        @empty
                        <div class="px-4 py-6 text-center text-slate-400">No batches imported yet.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>