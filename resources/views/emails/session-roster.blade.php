@php
    $startTime = ($session->slot->id == 1) ? $session->start_time : $session->slot->start_time;
    $endTime   = ($session->slot->id == 1) ? $session->end_time   : $session->slot->end_time;
    $instructorName = $session->event->instructor->name ?? 'Instructor';
    $dateLabel = $selectedYear ?: ($session->date_held ?? config('constants.fmt_srdd_date'));
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <title>SRDD Session Roster</title>
        <style>
            table {
                border-collapse: collapse;
                border: 1px solid #ddd;
                width: 80%;
            }
            th {
                background-color: lightgray;
                border: 1px solid #64748b;
                padding: 4px 8px;
                text-align: left;
            }
            td {
                border: 1px solid #cbd5e1;
                padding: 4px 8px;
            }
        </style>
    </head>
    <body style="font-family: sans-serif; font-size: 14px; color: #111827;">
        <p>Hello {{ $instructorName }},</p>
        <p>
            Here are the session details and registered attendee roster for your
            {{ $dateLabel }} Staff Recognition and Development Day session:
        </p>

        <table style="margin-bottom: 16px;">
            <tbody>
                <tr>
                    <th style="width: 25%;">Session #</th>
                    <td>{{ $session->id }}</td>
                </tr>
                <tr>
                    <th>Event Title</th>
                    <td>{{ $session->event->title ?? '---' }}</td>
                </tr>
                <tr>
                    <th>Date</th>
                    <td>{{ $session->date_held }}</td>
                </tr>
                <tr>
                    <th>Time</th>
                    <td>{{ substr($startTime, 0, 5) }} &ndash; {{ substr($endTime, 0, 5) }} ({{ $session->slot->title }})</td>
                </tr>
                <tr>
                    <th>Location</th>
                    <td>{{ $session->venue->location ?? '---' }}</td>
                </tr>
            </tbody>
        </table>

        <h3>Registered Attendees ({{ $attendees->count() }})</h3>
        <table>
            <thead>
                <tr>
                    <th style="width: 40px;">#</th>
                    <th>Name</th>
                    <th>Email Address</th>
                </tr>
            </thead>
            <tbody>
                @forelse($attendees as $attendee)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $attendee->name }}</td>
                        <td>{{ $attendee->email }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3">There are currently no registered attendees for this session.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <p style="margin-top: 20px;">
            If you have any questions about this session or SRDD in general, please email the committee at
            <a href="mailto:UAF-Staff-SRDD@alaska.edu">UAF-Staff-SRDD@alaska.edu</a>.
        </p>
        <p>Regards,<br/>UAF SRDD Committee</p>
    </body>
</html>