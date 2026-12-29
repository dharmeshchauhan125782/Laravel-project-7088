<?php

namespace Database\Seeders;

use App\Enums\ApprovalStatus;
use App\Models\CulturalEvent;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class CulturalEventSeeder extends Seeder
{
    public function run(): void
    {
        // Was CulturalEvent::truncate(), which fails on MySQL once foreign keys exist.
        Schema::disableForeignKeyConstraints();
        Registration::truncate();
        CulturalEvent::truncate();
        Schema::enableForeignKeyConstraints();

        $admin = User::where('email', 'admin@example.com')->first();
        $o1 = User::where('email', 'organizer@example.com')->first();
        $o2 = User::where('email', 'organizer2@example.com')->first();

        $d = fn (int $days) => now()->addDays($days)->format('Y-m-d');

        // [name, category, description, date, start, end, venue, organizer name, email, phone, status, capacity, approval, owner]
        $events = [
            ['Navratri Garba Festival', 'Traditional Celebration', 'Nine nights of Garba and Dandiya with live folk singers and community dinner.', $d(12), '19:00', '23:30', 'College Main Ground', 'Prof. Meera Desai', 'meera.desai@college.edu', '9876543210', 'Upcoming', 150, 'approved', $o1],
            ['College Annual Cultural Fest', 'Cultural Festival', 'Three-day inter-department festival with music, dance, drama and food stalls.', $d(45), '09:30', '21:00', 'Open Air Theatre', 'Rahul Mehta', 'rahul.mehta@college.edu', '9898012345', 'Upcoming', 500, 'approved', $o2],
            ['Traditional Folk Dance Competition', 'Dance', 'Teams perform Garba, Bhangra, Lavani and other regional folk dances.', $d(20), '10:00', '16:00', 'Auditorium Hall A', 'Anita Joshi', 'anita.joshi@college.edu', '9811122233', 'Upcoming', 5, 'approved', $o1],  // tiny capacity -> waitlist demo
            ['Indian Classical Music Night', 'Music', 'An evening of sitar, tabla and Hindustani vocal recitals by guest artists.', $d(-30), '18:30', '21:30', 'Sangeet Bhavan', 'Dr. Suresh Iyer', 'suresh.iyer@arts.org', '9822334455', 'Completed', 120, 'approved', $o1],
            ['Intercollege Singing Competition', 'Singing Competition', 'Solo and duet rounds judged by professional playback singers.', $d(8), '11:00', '17:00', 'Main Auditorium', 'Neha Kapoor', 'neha.kapoor@college.edu', '9833445566', 'Upcoming', 200, 'approved', $o2],
            ['Gujarati Drama Festival', 'Drama', 'Five one-act Gujarati plays performed by student theatre groups.', $d(-12), '17:00', '21:00', 'Town Hall Theatre', 'Hitesh Parekh', 'hitesh.parekh@theatre.org', '9844556677', 'Completed', 250, 'approved', $o2],
            ['Traditional Art Exhibition', 'Art Exhibition', 'Madhubani, Warli and Pithora paintings by students and local artisans.', $d(25), '10:00', '18:00', 'Heritage Gallery', 'Kavita Rao', 'kavita.rao@college.edu', '9855667788', 'Upcoming', 80, 'approved', $o1],
            ['Diwali Cultural Celebration', 'Traditional Celebration', 'Rangoli contest, diya decoration, cultural performances and sweets.', $d(-60), '16:00', '20:30', 'College Courtyard', 'Prof. Sanjay Shah', 'sanjay.shah@college.edu', '9866778899', 'Completed', 300, 'approved', $o1],
            ['College Talent Show', 'Other', 'Open-stage show for singing, mimicry, stand-up, magic and instruments.', $d(-5), '15:00', '19:00', 'Seminar Hall', 'Pooja Nair', 'pooja.nair@college.edu', '9877889900', 'Cancelled', 100, 'approved', $o2],
            ['Folk Music Competition', 'Singing Competition', 'Regional folk songs performed with traditional instruments.', $d(33), '14:00', '19:00', 'Open Air Theatre', 'Vikram Solanki', 'vikram.solanki@college.edu', '9888990011', 'Upcoming', 150, 'pending', $o2],   // awaiting approval
            ['Kathak and Bharatanatyam Showcase', 'Dance', 'Classical dance recital by senior students and invited guru-shishya pairs.', $d(-90), '18:00', '20:30', 'Sangeet Bhavan', 'Smita Pillai', 'smita.pillai@arts.org', '9899001122', 'Completed', 120, 'approved', $o1],
            // New demo rows for the added features
            ['Open Mic Evening (Today)', 'Music', 'Live open-mic - the demo event for testing QR check-in, because it takes place today.', $d(0), '06:00', '23:59', 'Student Activity Centre', 'Prof. Meera Desai', 'meera.desai@college.edu', '9876543210', 'Upcoming', 60, 'approved', $o1],
            ['Street Theatre Workshop', 'Drama', 'Hands-on workshop on Nukkad Natak. Needs a venue clash check before publishing.', $d(18), '11:00', '15:00', 'Room 204', 'Rahul Mehta', 'rahul.mehta@college.edu', '9898012345', 'Upcoming', 40, 'pending', $o2],
            ['Late Night Bollywood Party', 'Other', 'Rejected demo: sample event to show the rejection reason shown to organizers.', $d(10), '21:00', '23:00', 'Open Air Theatre', 'Rahul Mehta', 'rahul.mehta@college.edu', '9898012345', 'Upcoming', 400, 'rejected', $o2],
        ];

        foreach ($events as [$name, $cat, $desc, $date, $start, $end, $venue, $org, $email, $phone, $status, $capacity, $approval, $owner]) {
            $event = new CulturalEvent([
                'event_name' => $name, 'category' => $cat, 'description' => $desc,
                'event_date' => $date, 'start_time' => $start, 'end_time' => $end,
                'venue' => $venue, 'organizer_name' => $org, 'contact_email' => $email,
                'contact_number' => $phone, 'status' => $status, 'capacity' => $capacity,
            ]);
            // Protected workflow columns are set explicitly, never via mass assignment.
            $event->organizer_id = $owner?->id;
            $event->approval_status = ApprovalStatus::from($approval);
            if ($approval !== 'pending') {
                $event->reviewed_by = $admin?->id;
                $event->reviewed_at = now()->subDays(2);
            }
            if ($approval === 'rejected') {
                $event->rejection_reason = 'Open Air Theatre is booked for exams that evening, and amplified music after 10 PM is not permitted. Please choose another venue/time.';
            }
            $event->save();
        }
    }
}
