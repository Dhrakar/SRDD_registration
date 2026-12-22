<?php 
    /*
     *  Main SRDD reporting page
     */

    use Illuminate\Support\Facades\Auth;
    use Illuminate\Support\Facades\DB;
    use Illuminate\Support\Carbon;
    use App\Models\Session;
    use App\Models\Schedule;
    use App\Models\User;
    use App\Models\Event;
    
    // init the Year selector if not already set
    $selectedYear = $selectedYear ?? (int) config('constants.srdd_year');

    $reg = DB::table('schedules')
        ->select(DB::raw('session_id as id, count(user_id) as cnt '))
        ->where('schedules.year', $selectedYear)
        ->groupBy('session_id')
        ->get()
    ;
    $regArray = $reg->values()->toArray();
    $my_events = Event::with(['sessions.venue', 'sessions.slot'])
    ->where('user_id', Auth::id())
    ->where('year', $selectedYear)
    ->get(); 

    // random user (not root and has alaska.edu email)
    $registeredUserIds = Schedule::where('year', $selectedYear)
        ->distinct()
        ->pluck('user_id');

    $r_user = User::whereIn('id', $registeredUserIds)
        ->where('email', 'like', '%@alaska.edu')
        ->where('id', '!=', 1)
        ->inRandomOrder()
        ->first();
 ?>
@extends('template.app')

@section('content')
<div class="container">
    <x-global.toolbar :icon="__('bi-file-earmark-ruled')"/>
    <x-srdd.callout :title="__('SRDD Reports')">
        <span>
            This section has reports on the registration and attendance for the events and sessions. If you
            are leading any sessions, you will be able to see a list of the registered attendees and then
            print that report.
            If you are logged in with an admin-level account, you will be able to get a report of the total
            number of attendees as well as pull a random attendee record for any door-prize giveaways.
        </span>
    </x-srdd.callout>

    {{-- SRDD Year Selector --}}
    @if(Auth::user()->level >= config('constants.auth_level')['admin'])
        <div class="my-4 flex items-center gap-3">
            <form method="GET" action="{{ route('reports') }}" class="flex items-center gap-2">
                <label for="srdd-year-select" class="text-sm font-semibold text-std">
                    SRDD Year:
                </label>
                <select id="srdd-year-select"
                        name="year"
                        onchange="this.form.submit()"
                        class="rounded-md border border-indigo-400 bg-white dark:bg-slate-800 px-3 py-1 text-sm text-gray-900 dark:text-slate-100 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    @foreach($availableYears as $yearOption)
                        <option value="{{ $yearOption }}" @selected($yearOption === $selectedYear)>
                            {{ $yearOption }}
                        </option>
                    @endforeach
                </select>
                <noscript>
                    <button type="submit"
                            class="px-3 py-1 bg-indigo-500 text-white text-xs font-semibold uppercase rounded-md">
                        Load
                    </button>
                </noscript>
            </form>
                <a href="{{ route('reports.print.all', ['year' => $selectedYear]) }}"
                   target="_blank"
                   class="ml-10 my-5 px-3 py-1 bg-emerald-500 border border-emerald-700 rounded-md
                          font-semibold text-xs text-std uppercase tracking-widest
                          shadow-sm hover:bg-emerald-400 transition ease-in-out duration-150">
                    <i class="bi bi-printer"></i> Print {{ $selectedYear }} Summary
                </a>
        </div>
    @endif

    {{-- Check for permission status to get to the requested session --}}
    @if(session('status') !== null)
        <x-srdd.error :title="__('Cannot Show Session')">
            Access to that session is not permitted since you are not logged in with an Admin level account or
            the instructor for that session.
        </x-srdd.error>
    @endif

    {{-- Limit this part to just admins --}}
    @if(Auth::user()->level >= config('constants.auth_level')['admin'])

        <x-srdd.notice :title="$selectedYear . ' ' . __('Registration Overview')">
            <span>
                <i class="bi bi-calendar text-emerald-800 dark:text-emerald-300"></i> &nbsp;
                There are {{ $sessions->count() }} total
                sessions for the {{ $selectedYear }} SRDD.
                <br/>
                <i class="bi bi-check2-circle text-emerald-800 dark:text-emerald-300"></i> &nbsp;
                There are a total of {{ $totalRegisteredUsers }} accounts registered
                for sessions in the {{ $selectedYear }} SRDD.
                <br/>
                <i class="bi bi-basket text-emerald-800 dark:text-emerald-300"></i> &nbsp;
                {{ $lunchCount }} attendees are registered for lunch.
                <br/>
                <i class="bi bi-people text-emerald-800 dark:text-emerald-300"></i> &nbsp;
                Random registered user: &nbsp;
                @if(! $r_user)
                    <span>No users are registered for sessions in {{ $selectedYear }} yet</span>
                @else
                    <span>
                        {{ $r_user->name . ' <' . $r_user->email . '>' }}
                        <a class="ml-2 pr-2 px-1 py-1 border bg-indigo-400 border-indigo-200 shadow-sm font-semibold text-xs text-std uppercase rounded-md"
                           href="{{ route('reports', ['year' => $selectedYear]) }}"
                        >
                            <i class="bi bi-arrow-clockwise"></i>Refresh
                        </a>
                    </span>
                @endif
            </span>
        </x-srdd.notice>

        {{-- Show the statuses and give links for all of the selected year's sessions --}}
        <x-srdd.dialog :title="__('Registration For All Sessions in ' . $selectedYear)">
            <div class="mx-2 grid grid-cols-12 gap-0 auto-cols-max-12">
                <div class="px-2 table-header col-span-1">Id</div>
                <div class="px-2 table-header col-span-2">Event Title</div>
                <div class="px-2 table-header col-span-3">Description</div>
                <div class="px-2 table-header col-span-2">Presenter</div>
                <div class="px-2 table-header col-span-1"># Reg.</div>
                <div class="px-2 table-header col-span-2">Location</div>
                <div class="px-2 table-header col-span-1" data-tippy-content="Venue capacity - # Attendees">Seats</div>

                @forelse($sessions as $session)
                    @php
                        $regCount = $regCounts[$session->id] ?? 0;
                    @endphp
                    <div class="table-row col-span-1">
                        <a href="{{ route('reports.session', ['session' => $session, 'year' => $selectedYear]) }}">
                            {{ $session->id }}
                        </a>
                    </div>
                    <div class="table-row col-span-2" data-tippy-content="{{ 'Event #' . ($session->event->id ?? '') }}">
                        {{ $session->event->title ?? '---' }}
                    </div>
                    <div class="table-row col-span-3" data-tippy-content="{{ $session->event->description ?? '---' }}">
                        {{ isset($session->event->description) ? substr($session->event->description, 0, 25) . '...' : '---' }}
                    </div>
                    <div class="table-row col-span-2">
                        @if(($session->event->user_id ?? 0) > 0)
                            {{ $session->event->instructor->name }}
                        @else
                            ---
                        @endif
                    </div>
                    <div class="table-row col-span-1">
                        {{ $regCount }}
                    </div>
                    <div class="table-row col-span-2">
                        {{ $session->venue->location ?? '---' }}
                    </div>
                    <div class="table-row col-span-1">
                        @if(isset($session->venue->max_seats))
                            {!! ($session->venue->max_seats == -1) ? '<i class="bi bi-infinity"></i>' : ($session->venue->max_seats - $regCount) !!}
                        @else
                            ---
                        @endif
                    </div>
                @empty
                    <div class="table-row col-span-12 px-2 py-2">
                        No sessions found for {{ $selectedYear }}.
                    </div>
                @endforelse
            </div>
        </x-srdd.dialog>
    @endif

    {{-- If the logged in user is leading any events, show them here --}}
    @if($my_events->count() > 0)
        <x-srdd.dialog :title="__('Registrations for events I am leading in ' . $selectedYear)">
            @foreach($my_events as $event)
                <x-srdd.notice :title="__('Event # ' . $event->id . ' - ' . $event->title)">
                    @if($event->sessions->count() == 0)
                        Your event has not been added to any sessions.
                    @else
                        @foreach($event->sessions as $my_sess)
                            Session # <b>{{ $my_sess->id }}</b> 
                            <span class="text-sm italic ml-2">
                                From: {{ ( $session->slot->id == 1)?$session->start_time:$session->slot->start_time }} 
                                until {{ ( $session->slot->id == 1)?$session->end_time:$session->slot->end_time }}
                            </span>
                            <br/>
                            @php
                                $attendees = $mySessionAttendees[$my_sess->id] ?? collect();
                            @endphp
                            @if($attendees->count() == 0)
                                This session has no one registered yet for it.
                            @else
                                <div class="ml-2 font-sans text-base text-gray-900">
                                    <table class="w-full table-fixed border-collapse">
                                        <thead>
                                            <tr class="table-header">
                                                <th>#</th>
                                                <th>Name</th>
                                                <th>Email Address</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($attendees as $_usrObj)
                                                <tr class="table-row">
                                                    <td>{{ $loop->iteration }}</td>
                                                    <td>{{ $_usrObj->name }}</td>
                                                    <td>{{ $_usrObj->email }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                                <div class="flex gap-2 h-8 pl-4 mt-4 mb-10">
                                    <a class="ml-8 px-4 py-2
                                            bg-green-500 border border-green-300 rounded-md
                                            font-semibold text-xs text-std uppercase tracking-widest
                                            shadow-sm hover:green-50
                                            disabled:opacity-25 transition ease-in-out duration-150"
                                       href="{{ route('reports.session', ['session' => $my_sess, 'year' => $selectedYear]) }}">
                                        <i class="bi bi-search"></i>
                                        {{ __('Get Session Details') }}
                                    </a>
                                </div>
                                <x-srdd.divider/>
                            @endif
                        @endforeach
                    @endif
                </x-srdd.notice>
            @endforeach
        </x-srdd.dialog>
    @else
        {{-- Sine they are not an instructor, point that out --}}
        <x-srdd.dialog :title="__('No Sessions for ' . $selectedYear)">
            You are not presenting any sessions for this year's srdd
        </x-srdd.dialog>
    @endif
</div>
@endsection
