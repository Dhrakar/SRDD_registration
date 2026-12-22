<!DOCTYPE html>
<html>
    <head>
        <title>{{ config('app.name', 'Application') }} - {{ $selectedYear }} Registration Summary</title>
        {{-- Meta tags, CSS and JS libraries --}}
        <x-global.header/>
    </head>
    <main>
        <div class="container">
            <div class="mx-4 mt-4 text-2xl font-bold">
                {{ $selectedYear }} Staff Recognition &amp; Development Day — Overall Registration Report
            </div>
            <div class="mx-4 mt-1 text-sm text-slate-700">
                Total Sessions: {{ $sessions->count() }}
                &nbsp;|&nbsp;
                Total Unique Registered Accounts: {{ $totalRegisteredUsers }}
            </div>

            <table class="w-full mt-4 ml-4 mr-4 table-auto border-collapse border border-slate-800 text-sm">
                <thead>
                    <tr class="bg-slate-200">
                        <th class="border border-slate-600 px-2 py-1 text-left">Event ID</th>
                        <th class="border border-slate-600 px-2 py-1 text-left">Event Title</th>
                        <th class="border border-slate-600 px-2 py-1 text-left">Description</th>
                        <th class="border border-slate-600 px-2 py-1 text-left">Presenter</th>
                        <th class="border border-slate-600 px-2 py-1 text-center"># Reg.</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($sessions as $session)
                        @php
                            $regCount = $regCounts[$session->id] ?? 0;
                        @endphp
                        <tr class="border border-slate-400 align-top">
                            <td class="border border-slate-400 px-2 py-1">
                                {{ $session->event->id ?? '---' }}
                            </td>
                            <td class="border border-slate-400 px-2 py-1 font-medium">
                                {{ $session->event->title ?? '---' }}
                            </td>
                            <td class="border border-slate-400 px-2 py-1">
                                {{ $session->event->description ?? '---' }}
                            </td>
                            <td class="border border-slate-400 px-2 py-1">
                                @if(($session->event->user_id ?? 0) > 0)
                                    {{ $session->event->instructor->name }}
                                @else
                                    ---
                                @endif
                            </td>
                            <td class="border border-slate-400 px-2 py-1 text-center">
                                {{ $regCount }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="border border-slate-600 px-2 py-2 text-center">
                                No sessions found for {{ $selectedYear }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <div class="flex gap-2 pl-4 mt-4 print:hidden">
                <a class="px-4 py-2 bg-emerald-500 border border-emerald-950 rounded-sm
                          font-semibold text-xs text-gray-700 uppercase tracking-widest
                          shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2
                          focus:ring-indigo-500 focus:ring-offset-2"
                   id="printme"
                   onclick="window.print()"
                   href="#">
                    <i class="bi bi-printer-fill"></i> Print this page
                </a>
                <a class="px-4 py-2 bg-sky-500 border border-sky-950 rounded-sm
                          font-semibold text-xs text-gray-700 uppercase tracking-widest
                          shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2
                          focus:ring-indigo-500 focus:ring-offset-2"
                   href="{{ route('reports', ['year' => $selectedYear]) }}">
                    <i class="bi bi-arrow-90deg-left"></i> Return to Reports
                </a>
            </div>
        </div>
    </main>
</html>