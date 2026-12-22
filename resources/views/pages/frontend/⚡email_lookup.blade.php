<?php

use App\Models\EmailLookupLog;
use App\Models\StudentEmailRecord;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

new #[Layout('layouts::app')] #[Title('BMA Student Email Portal | Bandari Maritime Academy')] class extends Component
{
    #[Validate('required|string|min:4|max:40|regex:/^[A-Za-z0-9\/\-\_]+$/', as: 'Admission Number')]
    public string $admissionNumber = '';

    #[Validate('required|string|min:2|max:80|regex:/^[A-Za-z\s\-\']+$/', as: 'Last Name')]
    public string $lastName = '';

    public ?array $result = null;
    public ?string $errorMessage = null;

    protected array $messages = [
        'admissionNumber.required' => 'Please enter your Bandari Maritime Academy admission number.',
        'admissionNumber.regex' => 'Admission number may only contain letters, numbers, slashes (/), or hyphens (-).',
        'lastName.required' => 'Please enter your last name (surname) as registered.',
        'lastName.regex' => 'Last name may only contain letters, spaces, hyphens, or apostrophes.',
    ];

    public function updated(string $propertyName): void
    {
        $this->errorMessage = null;
        $this->validateOnly($propertyName);
    }

    public function search(): void
    {
        $this->errorMessage = null;
        $this->result = null;

        $validated = $this->validate();

        $normalizedAdm = $this->normalizeAdmission($validated['admissionNumber']);
        $normalizedLastName = $this->normalizeName($validated['lastName']);

        $ip = request()->ip() ?? '0.0.0.0';
        $throttleKey = 'emaillookup:' . sha1($ip . '|' . $normalizedAdm);

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->logAttempt(null, $normalizedAdm, 'rate_limited');
            $this->errorMessage = "Too many lookup attempts. Please wait {$seconds} seconds and try again.";
            return;
        }

        RateLimiter::hit($throttleKey, 60);

        $record = StudentEmailRecord::query()
            ->where('admission_number', $normalizedAdm)
            ->first();

        if (! $record) {
            $this->logAttempt(null, $normalizedAdm, 'not_found');
            $this->errorMessage = 'Record not found. Check your Admission Number and Last Name, or contact ictsupport@bma.ac.ke.';
            return;
        }

        if (! hash_equals((string) $record->last_name_hash, hash('sha256', $normalizedLastName))) {
            $this->logAttempt($record->id, $normalizedAdm, 'mismatch');
            $this->errorMessage = 'Record not found. Check your Admission Number and Last Name, or contact ictsupport@bma.ac.ke.';
            return;
        }

        RateLimiter::clear($throttleKey);
        $this->logAttempt($record->id, $normalizedAdm, 'matched');

        $initialPassword = null;
        if (! empty($record->initial_password_encrypted)) {
            try {
                $initialPassword = Crypt::decryptString($record->initial_password_encrypted);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        $fullName = trim("{$record->first_name} {$record->last_name}");

        $this->result = [
            'admission_number' => $record->admission_number,
            'full_name' => $fullName !== '' ? $fullName : null,
            'email' => $record->email_address,
            'org_unit_path' => $record->org_unit_path,
            'initial_password' => $initialPassword,
            'status' => 'Verified Account',
        ];
    }

    public function resetForm(): void
    {
        $this->reset(['admissionNumber', 'lastName', 'result', 'errorMessage']);
        $this->resetValidation();
    }

    private function normalizeAdmission(string $value): string
    {
        return strtoupper(preg_replace('/\s+/', '', trim($value)) ?? '');
    }

    private function normalizeName(string $value): string
    {
        return strtoupper(preg_replace('/\s+/', ' ', trim($value)) ?? '');
    }

    private function logAttempt(?int $recordId, string $admissionNumber, string $outcome): void
    {
        EmailLookupLog::create([
            'student_email_record_id' => $recordId,
            'admission_number' => $admissionNumber,
            'ip_address' => request()->ip() ?? '0.0.0.0',
            'user_agent' => request()->userAgent(),
            'outcome' => $outcome,
        ]);
    }
};
?>

<div class="min-h-screen bg-slate-50/70">
    {{-- Header --}}
    <header class="sticky top-0 z-50 w-full overflow-hidden border-b border-white/15 bg-[#009ED8] shadow-md">
        <div class="pointer-events-none absolute inset-0 opacity-15">
            <div class="absolute -right-20 -top-20 h-64 w-64 rounded-full border-[30px] border-white"></div>
            <div class="absolute -right-5 -bottom-32 h-72 w-72 rounded-full border-[20px] border-white"></div>
        </div>

        <div
            class="relative mx-auto flex max-w-6xl flex-col gap-3 px-4 py-2.5 sm:px-6 md:flex-row md:items-center md:justify-between lg:px-10">
            {{-- Brand --}}
            <div class="flex min-w-0 items-center gap-3 sm:gap-4">
                <div
                    class="group relative flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-white/40 bg-gradient-to-br from-white via-white to-sky-50 p-1 shadow-md shadow-[#005a7d]/30 ring-2 ring-white/15 transition-all duration-300 hover:scale-105 hover:ring-white/25 sm:h-14 sm:w-14 md:h-16 md:w-16 md:p-1.5">
                    <img src="{{ asset('images/BMA_Logo.png') }}" alt="Bandari Maritime Academy Logo"
                        class="h-full w-full object-contain transition-transform duration-300 group-hover:scale-105"
                        onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');" />
                    <div class="hidden text-center leading-none">
                        <span class="block text-[10px] font-extrabold text-[#073B65]">BMA</span>
                        <span class="block text-[7px] font-bold uppercase text-amber-600">MSA</span>
                    </div>
                </div>

                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1
                            class="text-base font-extrabold leading-tight tracking-wide text-white sm:text-xl md:text-2xl">
                            BMA Student Email Portal
                        </h1>
                        <span
                            class="hidden items-center gap-1 rounded-full border border-white/20 bg-white/10 px-2 py-0.5 text-[10px] font-bold text-[#F4C542] sm:inline-flex">
                            <span class="relative flex h-1.5 w-1.5">
                                <span
                                    class="absolute inline-flex h-full w-full animate-ping rounded-full bg-[#F4C542] opacity-75"></span>
                                <span class="relative inline-flex h-1.5 w-1.5 rounded-full bg-[#F4C542]"></span>
                            </span>
                            @bma.ac.ke
                        </span>
                    </div>

                    <div class="mt-0.5 flex items-center gap-2 sm:mt-1">
                        <div class="h-[2px] w-6 shrink-0 rounded-full bg-[#F4C542] sm:w-8"></div>
                        <p
                            class="truncate text-[10px] font-semibold uppercase tracking-[0.14em] text-white/90 sm:text-xs sm:tracking-[0.18em]">
                            Bandari Maritime Academy
                        </p>
                    </div>

                    <p class="mt-1 hidden truncate text-xs text-white/90 sm:block">
                        Activate &amp; retrieve your <span
                            class="font-mono font-semibold text-[#F4C542]">@bma.ac.ke</span> account
                    </p>
                </div>
            </div>

            {{-- Actions --}}
            <div class="flex w-full items-center gap-2 md:w-auto md:shrink-0 md:gap-2.5">
                <div
                    class="hidden items-center gap-3 rounded-xl border border-white/20 bg-[#0077a3]/45 px-3.5 py-2 backdrop-blur-sm transition hover:bg-[#0077a3]/60 lg:flex">
                    <div
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-white/15 ring-1 ring-white/25">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-white" fill="none"
                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-xs font-bold leading-tight text-white">@student.bma.ac.ke Mail</p>
                        <p class="mt-0.5 text-[11px] leading-tight text-white/85">Student lookup</p>
                    </div>
                </div>

                @auth
                <a href="{{ route('admin.dashboard') }}" wire:navigate
                    class="inline-flex flex-1 cursor-pointer items-center justify-center gap-1.5 rounded-lg border border-white/25 bg-white/10 px-3 py-2 text-xs font-bold text-white transition hover:bg-white/20 md:flex-none">
                    <svg class="h-3.5 w-3.5 shrink-0 text-[#F4C542]" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                    </svg>
                    <span class="truncate">Admin Dashboard</span>
                </a>
                @else
                <a href="{{ route('login') }}"
                    class="inline-flex flex-1 cursor-pointer items-center justify-center gap-1.5 rounded-lg border border-white/25 bg-white/10 px-3 py-2 text-xs font-bold text-white transition hover:bg-white/20 md:flex-none">
                    <svg class="h-3.5 w-3.5 shrink-0 text-[#F4C542]" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                    </svg>
                    <span class="truncate">Admin Login</span>
                </a>
                @endauth

                <a href="https://mail.google.com" target="_blank" rel="noopener"
                    class="group inline-flex flex-1 cursor-pointer items-center justify-center gap-1.5 rounded-lg border border-[#F4C542] bg-[#005f82] px-3.5 py-2 text-xs font-bold text-white transition hover:bg-[#F4C542] hover:text-[#004b66] focus:outline-none focus:ring-2 focus:ring-[#F4C542]/60 md:flex-none">
                    <span>Gmail</span>
                    <svg class="h-3.5 w-3.5 shrink-0 text-[#F4C542] transition-colors group-hover:text-[#004b66]"
                        fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                    </svg>
                </a>
            </div>
        </div>
    </header>

    {{-- Main --}}
    <main class="mx-auto max-w-6xl px-4 py-4 sm:px-6 sm:py-6 lg:px-8">
        <div
            class="mb-4 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-[#009ED8]/25 bg-white px-4 py-2.5 text-xs text-slate-600 shadow-2xs">
            <div class="flex items-center gap-2">
                <span class="h-2 w-2 rounded-full bg-[#009ED8]"></span>
                <span>Verify your admission number and last name to retrieve your registered <strong
                        class="text-[#005f82]">@bma.ac.ke</strong> email address.</span>
            </div>
            <span class="font-mono text-[11px] font-semibold text-[#0077a3]">@student.bma.ac.ke</span>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
            {{-- Left Column --}}
            <div class="space-y-4 lg:col-span-5">
                <div class="overflow-hidden rounded-xl border border-slate-200/90 bg-white shadow-2xs">
                    <div class="h-1 w-full bg-gradient-to-r from-[#005f82] via-[#009ED8] to-[#F4C542]"></div>

                    <div class="p-4 sm:p-5">
                        <div class="mb-3.5 flex items-center justify-between border-b border-slate-100 pb-2.5">
                            <div>
                                <h2 class="text-sm font-extrabold text-[#005f82]">Student Verification</h2>
                                <p class="text-[11px] text-slate-500">Exact match required from imported roster.</p>
                            </div>
                            <span
                                class="rounded-full bg-[#009ED8]/10 px-2 py-0.5 text-[10px] font-bold text-[#0077a3] ring-1 ring-[#009ED8]/20">
                                Instant Lookup
                            </span>
                        </div>

                        @if ($errorMessage)
                        <div
                            class="mb-3 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700">
                            {{ $errorMessage }}
                        </div>
                        @endif

                        <form wire:submit="search" class="space-y-3" novalidate>
                            <div x-data="{
                                pasteNotice: '',
                                async pasteAdm() {
                                    this.pasteNotice = '';
                                    const input = this.$refs.admInput;
                                    if (!input) return;
                                    if (navigator.clipboard?.readText) {
                                        try {
                                            const val = (await navigator.clipboard.readText() || '').trim().toUpperCase();
                                            if (val) {
                                                input.value = val;
                                                input.dispatchEvent(new Event('input', { bubbles: true }));
                                                input.focus();
                                                return;
                                            }
                                        } catch (_) {}
                                    }
                                    input.focus();
                                    this.pasteNotice = 'Press Ctrl+V / Cmd+V to paste.';
                                    setTimeout(() => this.pasteNotice = '', 2000);
                                }
                            }">
                                <label for="admissionNumber" class="block text-xs font-bold text-[#005f82]">
                                    Admission Number <span class="text-rose-600">*</span>
                                </label>
                                <div class="relative mt-1">
                                    <input type="text" id="admissionNumber" x-ref="admInput"
                                        wire:model.blur="admissionNumber" placeholder="e.g. 2026S/BMA/CCNS/00161"
                                        autocomplete="off"
                                        class="block w-full rounded-lg border py-1.5 pl-3 pr-16 font-mono text-xs font-bold uppercase tracking-wider transition focus:outline-none focus:ring-2
                                            {{ $errors->has('admissionNumber')
                                                ? 'border-rose-400 bg-rose-50/40 text-rose-900 focus:border-rose-500 focus:ring-rose-500/20'
                                                : 'border-slate-200 bg-slate-50/60 text-[#005f82] focus:border-[#009ED8] focus:bg-white focus:ring-[#009ED8]/20' }}">
                                    <button type="button" @click="pasteAdm()"
                                        class="absolute inset-y-1 right-1 inline-flex cursor-pointer items-center rounded-md border border-slate-200 bg-white px-2 text-[11px] font-bold text-[#005f82] transition hover:border-[#009ED8] hover:text-[#009ED8]">
                                        Paste
                                    </button>
                                </div>
                                <p x-show="pasteNotice" x-cloak x-text="pasteNotice"
                                    class="mt-1 text-[11px] text-[#0077a3]"></p>
                                @error('admissionNumber')
                                <p class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="lastName" class="block text-xs font-bold text-[#005f82]">
                                    Last Name (Surname) <span class="text-rose-600">*</span>
                                </label>
                                <input type="text" id="lastName" wire:model.blur="lastName" placeholder="e.g. Mwatume"
                                    autocomplete="off"
                                    class="mt-1 block w-full rounded-lg border px-3 py-1.5 text-xs font-semibold transition focus:outline-none focus:ring-2
                                        {{ $errors->has('lastName')
                                            ? 'border-rose-400 bg-rose-50/40 text-rose-900 focus:border-rose-500 focus:ring-rose-500/20'
                                            : 'border-slate-200 bg-slate-50/60 text-slate-900 focus:border-[#009ED8] focus:bg-white focus:ring-[#009ED8]/20' }}">
                                @error('lastName')
                                <p class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="flex items-center justify-between gap-2 pt-1">
                                @if ($result || $admissionNumber || $lastName || $errorMessage)
                                <button type="button" wire:click="resetForm"
                                    class="cursor-pointer rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-bold text-slate-600 transition hover:bg-slate-100 hover:text-[#005f82]">
                                    Clear
                                </button>
                                @else
                                <span></span>
                                @endif

                                <button type="submit" wire:loading.attr="disabled"
                                    class="inline-flex cursor-pointer items-center justify-center gap-1.5 rounded-lg border border-[#F4C542] bg-[#005f82] px-4 py-1.5 text-xs font-bold text-white shadow-2xs transition hover:bg-[#F4C542] hover:text-[#004b66] focus:outline-none focus:ring-2 focus:ring-[#F4C542]/60 disabled:opacity-60">
                                    <svg wire:loading wire:target="search"
                                        class="h-3.5 w-3.5 animate-spin text-[#F4C542]" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                            stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor"
                                            d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                    </svg>
                                    <span wire:loading.remove wire:target="search">Get Email Details</span>
                                    <span wire:loading wire:target="search">Checking...</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                @if ($result)
                <div x-data="{ copiedEmail: false, copiedPass: false }"
                    class="overflow-hidden rounded-xl border border-emerald-200 bg-white shadow-xs transition-all duration-200">
                    <div
                        class="flex items-center justify-between gap-2 border-b border-emerald-100 bg-emerald-50/80 px-4 py-2.5">
                        <div class="flex items-center gap-2">
                            <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                            <h3 class="text-xs font-extrabold text-emerald-950">Email Details Found</h3>
                        </div>
                        <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-800">
                            {{ $result['status'] }}
                        </span>
                    </div>

                    <div class="space-y-2.5 p-4 text-xs">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Admission
                                No.</span>
                            <span class="font-mono font-bold text-[#005f82]">{{ $result['admission_number'] }}</span>
                        </div>

                        @if (! empty($result['full_name']))
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Student
                                Name</span>
                            <span class="font-semibold text-slate-800">{{ $result['full_name'] }}</span>
                        </div>
                        @endif
                        <div>
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Official
                                Student Email</span>
                            <div
                                class="mt-1 flex items-center justify-between gap-2 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5">
                                <code
                                    class="truncate font-mono text-xs font-bold text-[#005f82]">{{ $result['email'] }}</code>
                                <button type="button"
                                    @click="navigator.clipboard.writeText(@js($result['email'])); copiedEmail = true; setTimeout(() => copiedEmail = false, 2000)"
                                    class="shrink-0 cursor-pointer rounded border border-slate-200 bg-white px-2 py-0.5 text-[11px] font-bold text-slate-700 hover:border-[#009ED8] hover:text-[#009ED8]">
                                    <span x-show="!copiedEmail">Copy</span>
                                    <span x-show="copiedEmail" x-cloak class="text-emerald-700">Copied</span>
                                </button>
                            </div>
                        </div>

                        @if (! empty($result['initial_password']))
                        <div>
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Initial
                                Password</span>
                            <div
                                class="mt-1 flex items-center justify-between gap-2 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5">
                                <code
                                    class="truncate font-mono text-xs font-bold text-slate-900">{{ $result['initial_password'] }}</code>
                                <button type="button"
                                    @click="navigator.clipboard.writeText(@js($result['initial_password'])); copiedPass = true; setTimeout(() => copiedPass = false, 2000)"
                                    class="shrink-0 cursor-pointer rounded border border-slate-200 bg-white px-2 py-0.5 text-[11px] font-bold text-slate-700 hover:border-[#009ED8] hover:text-[#009ED8]">
                                    <span x-show="!copiedPass">Copy</span>
                                    <span x-show="copiedPass" x-cloak class="text-emerald-700">Copied</span>
                                </button>
                            </div>
                            <p class="mt-1 text-[11px] text-amber-700">
                                Change this password immediately after your first sign-in.
                            </p>
                        </div>
                        @else
                        <div
                            class="rounded-lg border border-[#009ED8]/25 bg-[#009ED8]/[0.06] px-3 py-2 text-[11px] text-[#005f82]">
                            No initial password is stored for this record. Use
                            <a href="https://accounts.google.com/signin/recovery" target="_blank" rel="noopener"
                                class="font-bold underline">Google Recovery</a>
                            or contact <a href="mailto:helpdesk@bma.ac.ke"
                                class="font-bold underline">helpdesk@bma.ac.ke</a>.
                        </div>
                        @endif

                        <a href="https://mail.google.com" target="_blank" rel="noopener"
                            class="mt-1 inline-flex w-full items-center justify-center gap-1.5 rounded-lg bg-[#005f82] px-3.5 py-2 text-xs font-bold text-white transition hover:bg-[#004b66]">
                            <span>Continue to Gmail Login</span>
                            <span class="text-[#F4C542]">&rarr;</span>
                        </a>
                    </div>
                </div>
                @endif
            </div>

            {{-- Right Column --}}
            <div class="lg:col-span-7">
                <div class="overflow-hidden rounded-xl border border-slate-200/90 bg-white shadow-2xs">
                    <div
                        class="flex items-center justify-between border-b border-slate-100 bg-[#0077a3]/[0.04] px-4 py-3 sm:px-5">
                        <div>
                            <h2 class="text-sm font-extrabold text-[#005f82]">Activation &amp; Login Instructions</h2>
                            <p class="text-[11px] text-slate-500">Complete these steps to access your institutional
                                email.</p>
                        </div>
                        <span
                            class="h-1.5 w-12 rounded-full bg-gradient-to-r from-[#005f82] via-[#009ED8] to-[#F4C542]"></span>
                    </div>

                    <ol class="divide-y divide-slate-100 text-xs text-slate-700">
                        <li class="flex items-start gap-3 px-4 py-2.5 transition hover:bg-[#009ED8]/[0.04] sm:px-5">
                            <span
                                class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#005f82] text-[10px] font-bold text-[#F4C542]">1</span>
                            <div>
                                <p class="font-bold text-[#005f82]">Enter Admission Number &amp; Last Name</p>
                                <p class="text-[11px] text-slate-500">Match slashes or hyphens exactly as printed (e.g.
                                    <span class="font-mono">2026S/BMA/CCNS/00161</span>).
                                </p>
                            </div>
                        </li>

                        <li class="flex items-start gap-3 px-4 py-2.5 transition hover:bg-[#009ED8]/[0.04] sm:px-5">
                            <span
                                class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#005f82] text-[10px] font-bold text-[#F4C542]">2</span>
                            <div>
                                <p class="font-bold text-[#005f82]">Retrieve &amp; Copy Your Email Address</p>
                                <p class="text-[11px] text-slate-500">Click <span
                                        class="font-semibold text-[#009ED8]">Get Email Details</span> and copy your
                                    registered email address.</p>
                            </div>
                        </li>

                        <li class="flex items-start gap-3 px-4 py-2.5 transition hover:bg-[#009ED8]/[0.04] sm:px-5">
                            <span
                                class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#005f82] text-[10px] font-bold text-[#F4C542]">3</span>
                            <div>
                                <p class="font-bold text-[#005f82]">Sign In via Gmail</p>
                                <p class="text-[11px] text-slate-500">
                                    Open <a href="https://mail.google.com" target="_blank" rel="noopener"
                                        class="font-semibold text-[#009ED8] hover:underline">mail.google.com</a> (use an
                                    Incognito/Private window if signed into a personal account).
                                </p>
                            </div>
                        </li>

                        <li class="flex items-start gap-3 px-4 py-2.5 transition hover:bg-[#009ED8]/[0.04] sm:px-5">
                            <span
                                class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#005f82] text-[10px] font-bold text-[#F4C542]">4</span>
                            <div>
                                <p class="font-bold text-[#005f82]">Accept Terms &amp; Set Personal Password</p>
                                <p class="text-[11px] text-slate-500">Complete Google Workspace prompts and set a strong
                                    password.</p>
                            </div>
                        </li>

                        <li class="flex items-start gap-3 px-4 py-2.5 transition hover:bg-[#009ED8]/[0.04] sm:px-5">
                            <span
                                class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#005f82] text-[10px] font-bold text-[#F4C542]">5</span>
                            <div>
                                <p class="font-bold text-[#005f82]">Configure Recovery Options</p>
                                <p class="text-[11px] text-slate-500">Add a phone number or personal email in Google
                                    Security for self-service recovery.</p>
                            </div>
                        </li>

                        <li class="flex items-start gap-3 bg-[#F4C542]/10 px-4 py-2.5 sm:px-5">
                            <span
                                class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#F4C542] text-[10px] font-extrabold text-[#004b66]">6</span>
                            <div>
                                <p class="font-bold text-[#005f82]">Record Not Found or Need Assistance?</p>
                                <p class="text-[11px] text-slate-600">
                                    Contact the ICT Helpdesk at <a href="mailto:helpdesk@bma.ac.ke"
                                        class="font-bold text-[#0077a3] hover:underline">helpdesk@bma.ac.ke</a> with
                                    your admission letter.
                                </p>
                            </div>
                        </li>
                    </ol>
                </div>
            </div>
        </div>
    </main>
</div>