<x-layouts::auth :title="__('ICT Admin Sign In | BMA')">
    <div class="overflow-hidden rounded-xl border border-slate-200/90 bg-white shadow-sm">
        {{-- BMA Accent Strip --}}
        <div class="h-1 w-full bg-gradient-to-r from-[#005f82] via-[#009ED8] to-[#F4C542]"></div>
        <div class="space-y-4 p-5 sm:p-6">
            {{-- Branded Header --}}
            <div class="flex items-center justify-between gap-3 border-b border-slate-100 pb-4">
                <div class="flex min-w-0 items-center gap-3">
                    <div
                        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-[#009ED8]/25 bg-gradient-to-br from-white to-sky-50 p-1 shadow-2xs">
                        <img src="{{ asset('images/BMA_Logo.png') }}" alt="Bandari Maritime Academy Logo"
                            class="h-full w-full object-contain"
                            onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');" />
                        <span class="hidden text-[10px] font-extrabold text-[#005f82]">BMA</span>
                    </div>

                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <h1 class="truncate text-base font-extrabold text-[#005f82]">
                                {{ __('ICT Portal Sign In') }}
                            </h1>
                            <span class="rounded-full bg-[#005f82] px-2 py-0.5 text-[10px] font-bold text-white">
                                {{ __('Admin') }}
                            </span>
                            <span
                                class="hidden rounded-full bg-[#009ED8]/10 px-2 py-0.5 text-[10px] font-semibold text-[#0077a3] sm:inline-flex">
                                {{ __('Student Emails Portal') }}
                            </span>
                        </div>

                        <div class="mt-0.5 flex items-center gap-1.5 text-[11px] text-slate-500">
                            <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-[#F4C542]"></span>
                            <p class="truncate">
                                {{ __('Bandari Maritime Academy · Staff Credentials') }}
                            </p>
                        </div>
                    </div>
                </div>

                <a href="{{ url('/') }}"
                    class="inline-flex shrink-0 items-center gap-1 rounded-lg border border-[#009ED8]/25 bg-[#0077a3]/[0.05] px-2.5 py-1.5 text-[11px] font-bold text-[#005f82] transition hover:border-[#005f82] hover:bg-[#005f82] hover:text-white"
                    title="{{ __('Open BMA Student Emails Portal') }}">
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                    </svg>
                    <span class="hidden sm:inline">{{ __('Emails Portal') }}</span>
                </a>
            </div>
            <!-- Session Status -->
            <x-auth-session-status
                class="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-center text-xs font-medium text-emerald-800"
                :status="session('status')" />
            <form method="POST" action="{{ route('login.store') }}" class="space-y-3.5">
                @csrf
                <!-- Email Address -->
                <flux:input name="email" :label="__('Staff Email')" :value="old('email')" type="email" required
                    autofocus autocomplete="email" placeholder="ict.staff@bma.ac.ke" class="text-sm" />
                <!-- Password -->
                <div class="space-y-1">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-slate-700">{{ __('Password') }}</span>
                        @if (Route::has('password.request'))
                        <flux:link class="text-[11px] font-semibold text-[#0077a3] hover:text-[#005f82]"
                            :href="route('password.request')" wire:navigate>
                            {{ __('Forgot password?') }}
                        </flux:link>
                        @endif
                    </div>
                    <flux:input name="password" type="password" required autocomplete="current-password"
                        :placeholder="__('Enter your password')" viewable />
                </div>
                <!-- Remember Me -->
                <div class="flex items-center justify-between pt-0.5">
                    <flux:checkbox name="remember" :label="__('Keep me signed in')" :checked="old('remember')" />
                    <span class="font-mono text-[10px] text-slate-400">2FA / Fortify</span>
                </div>
                <flux:button variant="primary" type="submit"
                    class="w-full cursor-pointer !bg-[#005f82] !text-white hover:!bg-[#004b66]"
                    data-test="login-button">
                    {{ __('Sign in to Console') }}
                </flux:button>
            </form>

            {{-- Footer Return Link --}}
            <div class="flex items-center justify-between border-t border-slate-100 pt-3 text-[11px] text-slate-500">
                <a href="{{ url('/') }}" class="font-semibold text-[#0077a3] hover:underline">
                    &larr; {{ __('Public Lookup Portal') }}
                </a>
                <span class="text-slate-400">@bma.ac.ke</span>
            </div>
        </div>
    </div>
</x-layouts::auth>