<?php

namespace Database\Seeders\Demo;

use App\Models\FormSubmission;
use Illuminate\Database\Seeder;

class FormSubmissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $payload = '{"event_id":"20240131-LD-DRFa3iRgHcteyQ67L48z","contact_name":"Ana","contact_phone":"+5491155551234","contact_phone_confirmation":"+5491155551234","contact_email":null,"contact_email_confirmation":null,"pet_name":"toto","pet_breed":"caniche","pet_gender":"F","pet_age":"5","pet_age_unit":"Y","pet_age_estimate":"A","pet_size":"3","pet_colors":"negro, blanco","pet_remarks":null,"day":"5","month":"1","year":"2024","time":null,"location_state":"Buenos Aires","location_city":"berazategui","location_postal_code":"1883","location_zone":"el pato","location_street":"calle 14","location_number":"1234","location_extra":"esq calle 15","link_instagram":null,"link_facebook":null,"link_other":null,"photo-front":{}}';

        $formSubmission = FormSubmission::updateOrCreate([
            'event_id' => '20240131-LD-DRFa3iRgHcteyQ67L48z',
        ], [
            'type' => 'LD',
            'form_id' => 'lost-dog-v1',
            'payload' => $payload,
        ]);
    }
}
