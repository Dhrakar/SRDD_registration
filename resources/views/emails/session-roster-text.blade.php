<?php
    $startTime = ($session->slot->id == 1) ? $session->start_time : $session->slot->start_time;
    $endTime   = ($session->slot->id == 1) ? $session->end_time   : $session->slot->end_time;
    $instructorName = $session->event->instructor->name ?? 'Instructor';
    $dateLabel = $selectedYear ?: ($session->date_held ?? config('constants.fmt_srdd_date'));

    print "Hello {$instructorName},\n\n"
        . "Here are the session details and registered attendee roster for your {$dateLabel} Staff Recognition and Development Day session:\n\n"
        . "Session #:   {$session->id}\n"
        . "Event Title: " . ($session->event->title ?? '---') . "\n"
        . "Date:        {$session->date_held}\n"
        . "Time:        " . substr($startTime, 0, 5) . " - " . substr($endTime, 0, 5) . " ({$session->slot->title})\n"
        . "Location:    " . ($session->venue->location ?? '---') . "\n\n"
        . "Registered Attendees ({$attendees->count()}):\n";

    if ($attendees->isEmpty()) {
        print "  There are currently no registered attendees for this session.\n";
    } else {
        printf("  %-4s  %-30s  %s\n", "#", "Name", "Email Address");
        foreach ($attendees->values() as $idx => $attendee) {
            printf("  %-4d  %-30s  %s\n", $idx + 1, $attendee->name, $attendee->email);
        }
    }

    print "\nIf you have any questions about this session or SRDD in general, please email the committee at UAF-Staff-SRDD@alaska.edu\n\n"
        . "Regards,\n"
        . "  UAF SRDD Committee\n";