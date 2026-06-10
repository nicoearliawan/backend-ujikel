<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Concert;
use App\Models\TicketType;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Seed Admin User
        User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
            'phone' => '081234567890',
            'role' => 'admin',
        ]);

        // Seed Customer User
        User::factory()->create([
            'name' => 'Customer User',
            'email' => 'customer@example.com',
            'password' => Hash::make('password'),
            'phone' => '089876543210',
            'role' => 'customer',
        ]);

        // Seed Concert 1
        $concert1 = Concert::create([
            'title' => 'Coldplay: Music of the Spheres World Tour',
            'artist' => 'Coldplay',
            'venue' => 'Gelora Bung Karno Main Stadium, Jakarta',
            'concert_date' => '2026-11-15',
            'concert_time' => '20:00:00',
            'description' => 'Coldplay is returning to Jakarta for their spectacular Music of the Spheres World Tour. Expect mind-blowing lights, wristbands, and all your favorite anthems.',
            'poster' => 'posters/coldplay.jpg',
        ]);

        // Seed Ticket Types for Concert 1
        TicketType::create([
            'concert_id' => $concert1->id,
            'name' => 'Ultimate Experience (VIP)',
            'price' => 11000000.00,
            'quota' => 50,
            'sold' => 0,
        ]);

        TicketType::create([
            'concert_id' => $concert1->id,
            'name' => 'CAT 1 (Numbered Seating)',
            'price' => 5000000.00,
            'quota' => 200,
            'sold' => 0,
        ]);

        TicketType::create([
            'concert_id' => $concert1->id,
            'name' => 'CAT 3 (Festival Standing)',
            'price' => 3500000.00,
            'quota' => 500,
            'sold' => 0,
        ]);

        // Seed Concert 2
        $concert2 = Concert::create([
            'title' => 'Taylor Swift | The Eras Tour',
            'artist' => 'Taylor Swift',
            'venue' => 'Indonesia Convention Exhibition (ICE) BSD, Tangerang',
            'concert_date' => '2026-12-05',
            'concert_time' => '19:00:00',
            'description' => 'Experience a journey through all of Taylor Swift\'s musical eras in this record-breaking stadium show.',
            'poster' => 'posters/taylor_swift.jpg',
        ]);

        // Seed Ticket Types for Concert 2
        TicketType::create([
            'concert_id' => $concert2->id,
            'name' => 'Karma is My Boyfriend (VIP 1)',
            'price' => 9000000.00,
            'quota' => 80,
            'sold' => 0,
        ]);

        TicketType::create([
            'concert_id' => $concert2->id,
            'name' => 'Festival A (Standing)',
            'price' => 4000000.00,
            'quota' => 300,
            'sold' => 0,
        ]);

        TicketType::create([
            'concert_id' => $concert2->id,
            'name' => 'CAT 2 (Seated)',
            'price' => 2500000.00,
            'quota' => 400,
            'sold' => 0,
        ]);
    }
}
