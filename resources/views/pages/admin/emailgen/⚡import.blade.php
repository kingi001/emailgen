<?php

use App\Models\StudentEmailRecord;
use App\Services\StudentEmailImportService;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Layout('layouts::app')] #[Title('Import Student Emails | BMA ICT Admin')] class extends Component
{
    use WithFileUploads;

    #[Validate('required|file|mimes:csv,txt,xlsx,xls|max:15360', as: 'Student Roster File')]
    public $file = null;

    #[Validate('nullable|string|max:120', as: 'Batch Label')]
    public string $batchLabel = '';

    #[Validate('nullable|string|max:80', as: 'Sheet Name')]
    public string $sheetName = 'Sheet1';

    public ?array $summary = null;
    public ?string $errorMessage = null;

    public function updatedFile(): void
    {
        $this->errorMessage = null;
        $this->summary = null;
        $this->validateOnly('file');
    }

    public function import(StudentEmailImportService $importer): void
    {
        // abort_unless(auth()->user()?->can('emailgen.import'), 403);

        $this->errorMessage = null;
        $this->summary = null;

        $this->validate();

        $originalName = $this->file->getClientOriginalName();
        $extension = strtolower(
            $this->file->getClientOriginalExtension() ?: pathinfo($originalName, PATHINFO_EXTENSION)
        );

        $batch = trim($this->batchLabel) !== '' ? trim($this->batchLabel) : $originalName;

        // Store privately outside public/ and remove after processing
        $storedPath = $this->file->store('emailgen-imports', 'local');
        $fullPath = Storage::disk('local')->path($storedPath);

        try {
            $result = $importer->importFromPath(
                fullPath: $fullPath,
                sourceBatch: $batch,
                extension: $extension,
                sheetName: in_array($extension, ['xlsx', 'xls'], true) && trim($this->sheetName) !== ''
                    ? trim($this->sheetName)
                    : null,
            );

            $this->summary = [
                'batch' => $batch,
                'file_name' => $originalName,
                'imported' => $result['imported'],
                'skipped' => $result['skipped'],
                'errors' => $result['errors'],
            ];

            $this->reset(['file', 'batchLabel']);
            unset($this->recentBatches, $this->totalStudents);
        } catch (\Throwable $e) {
            report($e);
            $this->errorMessage = $e->getMessage();
        } finally {
            Storage::disk('local')->delete($storedPath);
        }
    }

    public function clearUpload(): void
    {
        $this->reset(['file', 'errorMessage']);
        $this->resetValidation('file');
    }

    #[Computed]
    public function totalStudents(): int
    {
        return StudentEmailRecord::count();
    }

    #[Computed]
    public function recentBatches()
    {
        return StudentEmailRecord::query()
            ->whereNotNull('source_batch')
            ->selectRaw('source_batch, COUNT(*) as total_records, MAX(imported_at) as last_imported_at')
            ->groupBy('source_batch')
            ->orderByDesc('last_imported_at')
            ->limit(10)
            ->get();
    }
};
?>

<div class="min-h-screen bg-slate-50/70">
    {{-- Sticky BMA Admin Header --}}
    <header class="sticky top-0 z-50 w-full overflow-hidden border-b border-white/15 bg-[#009ED8] shadow-md">
        <div class="pointer-events-none absolute inset-0 opacity-15">
            <div class="absolute -right-20 -top-20 h-64 w-64 rounded-full border-[30px] border-white"></div>
            <div class="absolute -right-5 -bottom-32 h-72 w-72 rounded-full border-[20px] border-white"></div>
        </div>

        <div class="relative mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-1.5 sm:px-6 lg:px-8">
            <div class="flex min-w-0 items-center gap-3.5">
                <div
                    class="group relative flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border border-white/40 bg-gradient-to-br from-white via-white to-sky-50 p-1 shadow-md shadow-[#005a7d]/30 ring-2 ring-white/15 sm:h-14 sm:w-14">
                    <img src="{{ asset('images/BMA_Logo.png') }}" alt="Bandari Maritime Academy Logo"
                        class="h-full w-full object-contain transition-transform duration-300 group-hover:scale-105"
                        onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');" />
                    <div class="hidden text-center leading-none">
                        <span class="block text-[10px] font-extrabold text-[#073B65]">BMA</span>
                        <span class="block text-[7px] font-bold uppercase text-amber-600">MSA</span>
                    </div>
                </div>

                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1
                            class="truncate text-sm font-extrabold leading-tight tracking-wide text-white sm:text-lg md:text-xl">
                            Student Email Roster Import
                        </h1>
                        <span
                            class="hidden items-center gap-1 rounded-full border border-white/20 bg-white/10 px-2 py-0.5 text-[10px] font-bold text-[#F4C542] sm:inline-flex">
                            ICT Admin
                        </span>
                    </div>
                    <div class="mt-0.5 flex items-center gap-2">
                        <div class="h-[2px] w-6 shrink-0 rounded-full bg-[#F4C542]"></div>
                        <p
                            class="truncate text-[10px] font-semibold uppercase tracking-[0.16em] text-white/90 sm:text-[11px]">
                            Bandari Maritime Academy
                        </p>
                    </div>
                </div>
            </div>

            <div class="flex shrink-0 items-center gap-2">
                <div
                    class="hidden items-center gap-2 rounded-lg border border-white/20 bg-[#0077a3]/50 px-3 py-1.5 text-right backdrop-blur-sm md:flex">
                    <div>
                        <span class="block text-[9px] font-bold uppercase tracking-wider text-white/80">Indexed</span>
                        <span class="font-mono text-sm font-extrabold leading-none text-[#F4C542]">
                            {{ number_format($this->totalStudents) }}
                        </span>
                    </div>
                </div>

                <a href="{{ route('admin.dashboard') }}" wire:navigate
                    class="inline-flex shrink-0 cursor-pointer items-center gap-1.5 rounded-lg border border-[#F4C542] bg-[#005f82] px-3 py-1.5 text-xs font-bold text-white transition hover:bg-[#F4C542] hover:text-[#004b66]">
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                    </svg>
                    <span>View Dashboard</span>
                </a>

                <a href="{{ url('/') }}"
                    class="hidden shrink-0 cursor-pointer items-center gap-1.5 rounded-lg border border-white/25 bg-white/10 px-3 py-1.5 text-xs font-bold text-white transition hover:bg-white/20 sm:inline-flex">
                    <span>Lookup Portal</span>
                </a>
            </div>
        </div>
    </header>

    {{-- Main Content --}}
    <main class="mx-auto max-w-6xl space-y-4 px-4 py-4 sm:px-6 sm:py-5 lg:px-8">
        {{-- Compact Status / Requirement Strip --}}
        <div
            class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-[#009ED8]/25 bg-white px-4 py-2 text-xs text-slate-600 shadow-2xs">
            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                <span class="h-2 w-2 rounded-full bg-[#009ED8]"></span>
                <span>Required columns:</span>
                <code
                    class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-[#005f82]">Employee ID</code>
                <code
                    class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-[#005f82]">Last Name [Required]</code>

                <code
                    class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-[#005f82]">Password [Required]</code>
                <code
                    class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-[#005f82]">Email Address [Required]</code>
                <code
                    class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-[#005f82]">Org Unit Path [Required]</code>
            </div>
            <span class="font-mono text-[11px] font-semibold text-[#0077a3] sm:hidden">
                {{ number_format($this->totalStudents) }} indexed
            </span>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
            {{-- Left Column: Upload Form + Result Summary --}}
            <div class="space-y-4 lg:col-span-7">
                <div class="overflow-hidden rounded-xl border border-slate-200/90 bg-white shadow-2xs">
                    <div class="h-1 w-full bg-gradient-to-r from-[#005f82] via-[#009ED8] to-[#F4C542]"></div>

                    <div class="p-4 sm:p-5">
                        <div class="mb-3.5 flex items-center justify-between border-b border-slate-100 pb-2.5">
                            <div>
                                <h2 class="text-sm font-extrabold text-[#005f82]">Upload Student Roster</h2>
                                <p class="text-[11px] text-slate-500">Supports CSV, XLSX, and XLS exported from Google
                                    Workspace.</p>
                            </div>
                            <span
                                class="rounded-full bg-[#009ED8]/10 px-2 py-0.5 text-[10px] font-bold text-[#0077a3] ring-1 ring-[#009ED8]/20">
                                Max 15 MB
                            </span>
                        </div>

                        @if ($errorMessage)
                        <div
                            class="mb-3 flex items-start gap-2 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700">
                            <span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-rose-500"></span>
                            <span>{{ $errorMessage }}</span>
                        </div>
                        @endif

                        <form wire:submit="import" class="space-y-3.5" novalidate>
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-12">
                                <div class="sm:col-span-8">
                                    <label for="batchLabel" class="block text-xs font-bold text-[#005f82]">
                                        Batch Label <span class="font-normal text-slate-400">(optional)</span>
                                    </label>
                                    <input type="text" id="batchLabel" wire:model.blur="batchLabel"
                                        placeholder="e.g. CCNS-2026-Intake"
                                        class="mt-1 block w-full rounded-lg border border-slate-200 bg-slate-50/60 px-3 py-1.5 text-xs font-medium text-slate-900 transition focus:border-[#009ED8] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#009ED8]/20">
                                    @error('batchLabel')
                                    <p class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="sm:col-span-4">
                                    <label for="sheetName" class="block text-xs font-bold text-[#005f82]">
                                        Excel Sheet
                                    </label>
                                    <input type="text" id="sheetName" wire:model.blur="sheetName" placeholder="Sheet1"
                                        class="mt-1 block w-full rounded-lg border border-slate-200 bg-slate-50/60 px-3 py-1.5 font-mono text-xs text-slate-900 transition focus:border-[#009ED8] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#009ED8]/20">
                                    @error('sheetName')
                                    <p class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>

                            <div>
                                <label for="rosterFile" class="block text-xs font-bold text-[#005f82]">
                                    Roster File <span class="text-rose-600">*</span>
                                </label>
                                <div
                                    class="mt-1 flex items-center gap-2 rounded-lg border border-dashed border-[#009ED8]/40 bg-[#009ED8]/[0.03] p-2">
                                    <input type="file" id="rosterFile" wire:model="file" accept=".csv,.txt,.xlsx,.xls"
                                        class="block w-full text-xs text-slate-700 file:mr-3 file:cursor-pointer file:rounded-md file:border-0 file:bg-[#005f82] file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-white file:transition hover:file:bg-[#004b66]">
                                    @if ($file)
                                    <button type="button" wire:click="clearUpload"
                                        class="shrink-0 cursor-pointer rounded-md border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-bold text-slate-600 transition hover:border-rose-300 hover:text-rose-600">
                                        Remove
                                    </button>
                                    @endif
                                </div>

                                <div wire:loading wire:target="file"
                                    class="mt-1.5 flex items-center gap-1.5 text-[11px] font-semibold text-[#0077a3]">
                                    <svg class="h-3 w-3 animate-spin" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                            stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor"
                                            d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z">
                                        </path>
                                    </svg>
                                    <span>Uploading file...</span>
                                </div>

                                @if ($file && ! $errors->has('file'))
                                <p class="mt-1.5 text-[11px] text-slate-600">
                                    Ready: <span class="font-mono font-bold text-[#005f82]">{{
                                        $file->getClientOriginalName() }}</span>
                                </p>
                                @endif

                                @error('file')
                                <p class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="flex items-center justify-between border-t border-slate-100 pt-3">
                                <span class="text-[11px] text-slate-400">Existing admission numbers will be
                                    updated.</span>
                                <button type="submit" wire:loading.attr="disabled" wire:target="import,file"
                                    class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-[#F4C542] bg-[#005f82] px-4 py-1.5 text-xs font-bold text-white shadow-2xs transition hover:bg-[#F4C542] hover:text-[#004b66] focus:outline-none focus:ring-2 focus:ring-[#F4C542]/60 disabled:opacity-60">
                                    <svg wire:loading wire:target="import"
                                        class="h-3.5 w-3.5 animate-spin text-[#F4C542]" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                            stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor"
                                            d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z">
                                        </path>
                                    </svg>
                                    <span wire:loading.remove wire:target="import">Import Roster</span>
                                    <span wire:loading wire:target="import">Importing...</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                @if ($summary)
                <div class="overflow-hidden rounded-xl border border-emerald-200 bg-white shadow-2xs">
                    <div
                        class="flex items-center justify-between border-b border-emerald-100 bg-emerald-50/80 px-4 py-2.5">
                        <div class="flex items-center gap-2">
                            <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                            <h2 class="text-xs font-extrabold text-emerald-950">Import Completed</h2>
                        </div>
                        <span class="truncate font-mono text-[11px] font-bold text-emerald-800">{{ $summary['batch']
                            }}</span>
                    </div>

                    <div class="p-4">
                        <div class="grid grid-cols-3 gap-2.5 text-xs">
                            <div class="rounded-lg bg-emerald-50 px-3 py-2">
                                <span
                                    class="block text-[10px] font-semibold uppercase tracking-wider text-emerald-700">Imported</span>
                                <span class="font-mono text-base font-extrabold text-emerald-900">{{
                                    $summary['imported'] }}</span>
                            </div>
                            <div class="rounded-lg bg-amber-50 px-3 py-2">
                                <span
                                    class="block text-[10px] font-semibold uppercase tracking-wider text-amber-700">Skipped</span>
                                <span class="font-mono text-base font-extrabold text-amber-900">{{ $summary['skipped']
                                    }}</span>
                            </div>
                            <div class="rounded-lg bg-slate-50 px-3 py-2">
                                <span
                                    class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Source</span>
                                <span class="block truncate font-mono text-xs font-bold text-[#005f82]"
                                    title="{{ $summary['file_name'] }}">
                                    {{ $summary['file_name'] }}
                                </span>
                            </div>
                        </div>

                        @if (! empty($summary['errors']))
                        <div
                            class="mt-3 max-h-36 overflow-y-auto rounded-lg border border-rose-100 bg-rose-50/60 p-2.5">
                            <ul class="list-disc space-y-1 pl-4 text-[11px] text-rose-700">
                                @foreach ($summary['errors'] as $err)
                                <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                        @endif
                    </div>
                </div>
                @endif
            </div>

            {{-- Right Column: Recent Batches --}}
            <div class="lg:col-span-5">
                <div class="overflow-hidden rounded-xl border border-slate-200/90 bg-white shadow-2xs">
                    <div
                        class="flex items-center justify-between border-b border-slate-100 bg-[#0077a3]/[0.04] px-4 py-3">
                        <h2 class="text-sm font-extrabold text-[#005f82]">Recent Import Batches</h2>
                        <span
                            class="rounded-full bg-white px-2 py-0.5 text-[10px] font-bold text-slate-500 ring-1 ring-slate-200">
                            Latest 10
                        </span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100 text-xs">
                            <thead
                                class="bg-slate-50/70 text-left text-[10px] font-bold uppercase tracking-wider text-slate-500">
                                <tr>
                                    <th class="px-4 py-2">Batch</th>
                                    <th class="px-3 py-2 text-right">Rows</th>
                                    <th class="px-4 py-2 text-right">Imported</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($this->recentBatches as $batch)
                                <tr class="transition hover:bg-[#009ED8]/[0.04]">
                                    <td class="max-w-[160px] truncate px-4 py-2 font-mono font-semibold text-[#005f82]"
                                        title="{{ $batch->source_batch }}">
                                        {{ $batch->source_batch }}
                                    </td>
                                    <td class="px-3 py-2 text-right font-mono font-bold text-slate-700">
                                        {{ number_format($batch->total_records) }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-2 text-right text-[11px] text-slate-500">
                                        {{ optional($batch->last_imported_at)->diffForHumans() }}
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="3" class="px-4 py-6 text-center text-xs text-slate-400">
                                        No batches imported yet.
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>