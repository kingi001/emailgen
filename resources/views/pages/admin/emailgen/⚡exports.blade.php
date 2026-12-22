<?php

use App\Models\EmailLookupLog;
use App\Models\StudentEmailRecord;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::app')] #[Title('Export Logs & Roster | BMA ICT Admin')] class extends Component
{
    public string $outcome = '';
    public string $logQuery = '';
    public string $studentQuery = '';

    #[Computed]
    public function logCount(): int
    {
        $term = strtoupper(trim($this->logQuery));

        return EmailLookupLog::query()
            ->when($this->outcome !== '', fn (Builder $q) => $q->where('outcome', $this->outcome))
            ->when($term !== '', function (Builder $q) use ($term): void {
                $q->where(function (Builder $sub) use ($term): void {
                    $sub->where('admission_number', 'like', "%{$term}%")
                        ->orWhere('ip_address', 'like', "%{$term}%");
                });
            })
            ->count();
    }

    #[Computed]
    public function studentCount(): int
    {
        $term = trim($this->studentQuery);

        return StudentEmailRecord::query()
            ->when($term !== '', function (Builder $q) use ($term): void {
                $q->where(function (Builder $sub) use ($term): void {
                    $sub->where('admission_number', 'like', "%{$term}%")
                        ->orWhere('first_name', 'like', "%{$term}%")
                        ->orWhere('last_name', 'like', "%{$term}%")
                        ->orWhere('email_address', 'like', "%{$term}%")
                        ->orWhere('org_unit_path', 'like', "%{$term}%")
                        ->orWhere('source_batch', 'like', "%{$term}%");
                });
            })
            ->count();
    }
};
?>

<div class="min-h-screen bg-slate-50/70">
    <header class="sticky top-0 z-50 w-full border-b border-white/15 bg-[#009ED8] shadow-md">
        <div class="mx-auto flex max-w-5xl items-center justify-between gap-3 px-4 py-2.5 sm:px-6">
            <div>
                <h1 class="text-base font-extrabold text-white sm:text-lg">Export Rosters &amp; Audit Logs</h1>
                <p class="text-[11px] text-white/85">Bandari Maritime Academy · ICT Division</p>
            </div>
            <a href="{{ route('admin.emailgen.dashboard') }}" class="rounded-lg border border-[#F4C542] bg-[#005f82] px-3 py-1.5 text-xs font-bold text-white hover:bg-[#F4C542] hover:text-[#004b66]">
                Dashboard
            </a>
        </div>
    </header>

    <main class="mx-auto grid max-w-5xl grid-cols-1 gap-4 px-4 py-5 sm:px-6 md:grid-cols-2">
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-2xs">
            <div class="h-1 bg-[#005f82]"></div>
            <div class="space-y-3 p-5 text-xs">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-extrabold text-[#005f82]">Lookup Audit Logs CSV</h2>
                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 font-mono font-bold text-slate-700">{{ number_format($this->logCount) }} rows</span>
                </div>
                <select wire:model.live="outcome" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold">
                    <option value="">All outcomes</option>
                    <option value="matched">Matched</option>
                    <option value="mismatch">Mismatch</option>
                    <option value="not_found">Not found</option>
                    <option value="rate_limited">Rate limited</option>
                </select>
                <input type="text" wire:model.live.debounce.300ms="logQuery" placeholder="Filter admission or IP..." class="w-full rounded-lg border border-slate-200 px-3 py-2 font-mono text-xs" />
                <a
                    href="{{ route('admin.emailgen.exports.logs', ['outcome' => $outcome, 'q' => $logQuery]) }}"
                    class="inline-flex w-full items-center justify-center rounded-lg bg-[#005f82] px-4 py-2 font-bold text-white hover:bg-[#004b66]"
                >
                    Download Logs CSV
                </a>
            </div>
        </div>

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-2xs">
            <div class="h-1 bg-[#009ED8]"></div>
            <div class="space-y-3 p-5 text-xs">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-extrabold text-[#005f82]">Student Email Records CSV</h2>
                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 font-mono font-bold text-slate-700">{{ number_format($this->studentCount) }} rows</span>
                </div>
                <input type="text" wire:model.live.debounce.300ms="studentQuery" placeholder="Filter admission, name, email, batch..." class="w-full rounded-lg border border-slate-200 px-3 py-2 text-xs" />
                <a
                    href="{{ route('admin.emailgen.exports.students', ['q' => $studentQuery]) }}"
                    class="inline-flex w-full items-center justify-center rounded-lg bg-[#005f82] px-4 py-2 font-bold text-white hover:bg-[#004b66]"
                >
                    Download Students CSV
                </a>
            </div>
        </div>
    </main>
</div>