<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use App\Models\User;
use App\Models\Session;
use App\Models\Schedule;
use App\Mail\SessionRoster;

class ReportController extends Controller
{
    /**
     * Landing page with year selector
     */
    public function index(Request $request): View
    {
        $defaultYear = (int) config('constants.srdd_year');

        // Distinct years from schedules table, newest first
        $availableYears = Schedule::query()
            ->select('year')
            ->distinct()
            ->orderByDesc('year')
            ->pluck('year')
            ->map(fn ($y) => (int) $y)
            ->values();

        // Selected year from query string (?year=2025), falling back to current SRDD year
        $selectedYear = (int) $request->query('year', $defaultYear);

        if ($availableYears->isEmpty()) {
            $availableYears = collect([$defaultYear]);
        }

        // Registration counts per session for the selected year (keyed by session_id)
        $regCounts = DB::table('schedules')
            ->select('session_id', DB::raw('COUNT(user_id) as cnt'))
            ->where('year', $selectedYear)
            ->groupBy('session_id')
            ->pluck('cnt', 'session_id');

        // All sessions held in the selected year
        $sessions = Session::with(['event.instructor', 'venue', 'slot'])
            ->whereYear('date_held', $selectedYear)
            ->orderBy('date_held')
            ->orderBy('id')
            ->get();

        // Total unique registered users for the selected year
        $totalRegisteredUsers = Schedule::where('year', $selectedYear)
            ->distinct('user_id')
            ->count('user_id');

        // Lunch count for the selected year (session_id = 2)
        $lunchCount = Schedule::where('year', $selectedYear)
            ->where('session_id', 2)
            ->count('user_id');

        // Random user (not root and has @alaska.edu email) for the selected year
        $registeredUserIds = Schedule::where('year', $selectedYear)
            ->distinct()
            ->pluck('user_id');

        $randomUser = User::whereIn('id', $registeredUserIds)
            ->where('email', 'like', '%@alaska.edu')
            ->where('id', '!=', 1)
            ->inRandomOrder()
            ->first();

        // Events the logged-in user is leading in the selected year
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $myEvents = $user
            ->events()
            ->where('year', $selectedYear)
            ->with(['sessions'])
            ->get();

        // Attendees for each of the user's sessions in the selected year
        $mySessionAttendees = [];
        foreach ($myEvents as $event) {
            foreach ($event->sessions as $sess) {
                $userIds = Schedule::where('year', $selectedYear)
                    ->where('session_id', $sess->id)
                    ->pluck('user_id');

                $mySessionAttendees[$sess->id] = User::whereIn('id', $userIds)
                    ->orderBy('name')
                    ->get();
            }
        }

        return view('reports.index', [
            'availableYears'       => $availableYears,
            'selectedYear'         => $selectedYear,
            'sessions'             => $sessions,
            'regCounts'            => $regCounts,
            'totalRegisteredUsers' => $totalRegisteredUsers,
            'lunchCount'           => $lunchCount,
            'r_user'               => $randomUser,
            'my_events'            => $myEvents,
            'mySessionAttendees'   => $mySessionAttendees,
        ]);
    }

    /**
     * Shows the listing for an individual session
     */
    public function show(Request $request, Session $session)
    {
        if (! $this->_validate_access($session)) {
            session()->flash('status', 'ERR');
            return redirect(route('reports'));
        }

        $selectedYear = $request->query('year');

        $scheduleQuery = Schedule::where('session_id', $session->id);
        if ($selectedYear !== null && $selectedYear !== '') {
            $scheduleQuery->where('year', (int) $selectedYear);
        }

        $attendees = User::whereIn('id', $scheduleQuery->pluck('user_id'))
            ->orderBy('name')
            ->get();

        return view('reports.show', [
            'session'      => $session,
            'selectedYear' => $selectedYear ? (int) $selectedYear : null,
            'attendees'    => $attendees,
        ]);
    }

    /**
     * Prints out a session (must be either an admin or the instructor)
     */
    public function print(Request $request, Session $session)
    {
        if (! $this->_validate_access($session)) {
            session()->flash('status', 'ERR');
            return redirect(route('reports'));
        }

        $selectedYear = $request->query('year');

        $scheduleQuery = Schedule::where('session_id', $session->id);
        if ($selectedYear !== null && $selectedYear !== '') {
            $scheduleQuery->where('year', (int) $selectedYear);
        }

        $attendees = User::whereIn('id', $scheduleQuery->pluck('user_id'))
            ->orderBy('name')
            ->get();

        return view('reports.print', [
            'session'      => $session,
            'selectedYear' => $selectedYear ? (int) $selectedYear : null,
            'attendees'    => $attendees,
        ]);
    }

    /**
     * Prints out the overall registration summary for a given year (admin only)
     */
    public function printAll(Request $request)
    {
        if (Auth::user()->level < config('constants.auth_level')['admin']) {
            session()->flash('status', 'ERR');
            return redirect(route('reports'));
        }

        $selectedYear = (int) $request->query('year', config('constants.srdd_year'));

        $regCounts = DB::table('schedules')
            ->select('session_id', DB::raw('COUNT(user_id) as cnt'))
            ->where('year', $selectedYear)
            ->groupBy('session_id')
            ->pluck('cnt', 'session_id');

        $sessions = Session::with(['event.instructor'])
            ->whereYear('date_held', $selectedYear)
            ->orderBy('date_held')
            ->orderBy('id')
            ->get();

        $totalRegisteredUsers = Schedule::where('year', $selectedYear)
            ->distinct('user_id')
            ->count('user_id');

        return view('reports.print_all', [
            'selectedYear'         => $selectedYear,
            'sessions'             => $sessions,
            'regCounts'            => $regCounts,
            'totalRegisteredUsers' => $totalRegisteredUsers,
        ]);
    }
    
    /**
     * Emails the session details and attendee roster to the session instructor
     */
    public function email(Request $request, Session $session)
    {
        if (! $this->_validate_access($session)) {
            session()->flash('status', 'ERR');
            return redirect(route('reports'));
        }

        $selectedYear = $request->query('year');
        $yearInt = ($selectedYear !== null && $selectedYear !== '') ? (int) $selectedYear : null;
        $redirectUrl = route('reports.session', array_filter([
            'session' => $session,
            'year'    => $yearInt,
        ]));

        // Guard against missing instructor or invalid email address
        $instructorEmail = $session->event->instructor->email ?? null;
        if (($session->event->user_id ?? 0) <= 0 || ! $instructorEmail || ! filter_var($instructorEmail, FILTER_VALIDATE_EMAIL)) {
            return redirect($redirectUrl)
                ->with('email_error', 'Cannot send email: this session has no assigned instructor with a valid email address.');
        }

        $scheduleQuery = Schedule::where('session_id', $session->id);
        if ($yearInt !== null) {
            $scheduleQuery->where('year', $yearInt);
        }

        $attendees = User::whereIn('id', $scheduleQuery->pluck('user_id'))
            ->orderBy('name')
            ->get();

        Mail::to($instructorEmail)
            ->send(new SessionRoster($session, $attendees, $yearInt));

        return redirect($redirectUrl)
            ->with('email_status', "Session details emailed to {$instructorEmail}.");
    }
    
    /**
     * Internal function for checking if a person can load/print the session
     */
    protected function _validate_access(Session $session): bool
    {
        $_usr = Auth::user();

        return ($_usr->level >= config('constants.auth_level')['admin'] || $session->event->user_id == $_usr->id);
    }
}