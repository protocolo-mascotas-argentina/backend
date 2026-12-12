<?php

namespace Tests\Unit\Services\Process;

use App\Models\Contact;
use App\Models\FormSubmission;
use App\Models\Location;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Services\Process\ProcessSeenPet;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(\App\Services\Process\ProcessSeenPet::class)]
class ProcessSeenPetTest extends TestCase
{
    use DatabaseTransactions;

    public function test_it_processes_simplified_seen_pet_form_without_creating_entities(): void
    {
        // Create a realistic payload for a simplified seen pet report (SP type)
        // This form only captures minimal data: gender, remarks, and photo
        $payload = '{"event_id":"20240226-SP-SimplifiedTest12345","pet_gender":"M","pet_remarks":"Vi este perro suelto en la esquina de mi casa, parecía perdido","photo-front":{}}';

        // Create the form submission
        $formSubmission = FormSubmission::updateOrCreate([
            'event_id' => '20240226-SP-SimplifiedTest12345',
        ], [
            'type' => 'SP',
            'form_id' => 'seen-pet-v1',
            'payload' => $payload,
        ]);

        // Count existing records before processing
        $seenPetsCountBefore = SeenPet::count();
        $petsCountBefore = Pet::count();
        $contactsCountBefore = Contact::count();
        $locationsCountBefore = Location::count();

        // Resolve and execute the processor
        $processSeenPet = resolve(ProcessSeenPet::class);
        $processSeenPet->execute($formSubmission);

        // Refresh the form submission
        $formSubmission->refresh();

        // Assert that NO entities were created (simplified form doesn't process)
        $this->assertEquals($seenPetsCountBefore, SeenPet::count());
        $this->assertEquals($petsCountBefore, Pet::count());
        $this->assertEquals($contactsCountBefore, Contact::count());
        $this->assertEquals($locationsCountBefore, Location::count());

        // Assert the form submission is NOT marked as processed (no reportable created)
        $this->assertFalse($formSubmission->isProcessed());
        $this->assertNull($formSubmission->reportable);

        // Assert the form submission still exists and has the correct data
        $this->assertEquals('SP', $formSubmission->type);
        $this->assertEquals('seen-pet-v1', $formSubmission->form_id);
        $this->assertEquals('20240226-SP-SimplifiedTest12345', $formSubmission->event_id);
    }

    public function test_it_handles_simplified_form_with_female_pet(): void
    {
        // Test with female pet
        $payload = '{"event_id":"20240227-SP-FemaleSimplified","pet_gender":"F","pet_remarks":"Gata naranja en el parque, sin collar"}';

        $formSubmission = FormSubmission::updateOrCreate([
            'event_id' => '20240227-SP-FemaleSimplified',
        ], [
            'type' => 'SP',
            'form_id' => 'seen-pet-v1',
            'payload' => $payload,
        ]);

        $processSeenPet = resolve(ProcessSeenPet::class);
        $processSeenPet->execute($formSubmission);

        $formSubmission->refresh();

        // Assert no processing occurred
        $this->assertNull($formSubmission->reportable);
        $this->assertEquals('SP', $formSubmission->type);

        // Verify the payload is accessible
        $payloadData = $formSubmission->getPayload();
        $this->assertEquals('F', $payloadData['pet_gender']);
        $this->assertEquals('Gata naranja en el parque, sin collar', $payloadData['pet_remarks']);
    }

    public function test_it_handles_simplified_form_with_undetermined_gender(): void
    {
        // Test with undetermined gender
        $payload = '{"event_id":"20240228-SP-UndeterminedGender","pet_gender":"U","pet_remarks":"Perro mediano, no pude ver bien el género"}';

        $formSubmission = FormSubmission::updateOrCreate([
            'event_id' => '20240228-SP-UndeterminedGender',
        ], [
            'type' => 'SP',
            'form_id' => 'seen-pet-v1',
            'payload' => $payload,
        ]);

        $processSeenPet = resolve(ProcessSeenPet::class);
        $processSeenPet->execute($formSubmission);

        $formSubmission->refresh();

        // Assert no processing occurred
        $this->assertNull($formSubmission->reportable);

        // Verify the payload
        $payloadData = $formSubmission->getPayload();
        $this->assertEquals('U', $payloadData['pet_gender']);
    }

    public function test_it_can_be_executed_multiple_times_safely(): void
    {
        $payload = '{"event_id":"20240301-SP-MultipleExecution","pet_gender":"M","pet_remarks":"Perro pequeño corriendo por la calle"}';

        $formSubmission = FormSubmission::updateOrCreate([
            'event_id' => '20240301-SP-MultipleExecution',
        ], [
            'type' => 'SP',
            'form_id' => 'seen-pet-v1',
            'payload' => $payload,
        ]);

        $processSeenPet = resolve(ProcessSeenPet::class);

        // Execute multiple times
        $processSeenPet->execute($formSubmission);
        $processSeenPet->execute($formSubmission);
        $processSeenPet->execute($formSubmission);

        $formSubmission->refresh();

        // Assert it remains unprocessed and doesn't create duplicate records
        $this->assertNull($formSubmission->reportable);
        $this->assertEquals('SP', $formSubmission->type);

        // Verify the form submission wasn't modified
        $this->assertEquals('20240301-SP-MultipleExecution', $formSubmission->event_id);
    }

    public function test_it_preserves_gps_data_in_payload(): void
    {
        // Simulate form submission with GPS data (as would be extracted from EXIF)
        $payload = '{"event_id":"20240302-SP-WithGPSData","pet_gender":"F","pet_remarks":"Perro perdido cerca del parque","gps_latitude":"-34.6037","gps_longitude":"-58.3816","gps_altitude":"25"}';

        $formSubmission = FormSubmission::updateOrCreate([
            'event_id' => '20240302-SP-WithGPSData',
        ], [
            'type' => 'SP',
            'form_id' => 'seen-pet-v1',
            'payload' => $payload,
        ]);

        $processSeenPet = resolve(ProcessSeenPet::class);
        $processSeenPet->execute($formSubmission);

        $formSubmission->refresh();

        // Assert GPS data is preserved in the payload
        $payloadData = $formSubmission->getPayload();
        $this->assertEquals('-34.6037', $payloadData['gps_latitude']);
        $this->assertEquals('-58.3816', $payloadData['gps_longitude']);
        $this->assertEquals('25', $payloadData['gps_altitude']);
    }

    public function test_it_handles_minimal_remarks(): void
    {
        // Test with very minimal remarks
        $payload = '{"event_id":"20240303-SP-MinimalRemarks","pet_gender":"M","pet_remarks":"Perro suelto"}';

        $formSubmission = FormSubmission::updateOrCreate([
            'event_id' => '20240303-SP-MinimalRemarks',
        ], [
            'type' => 'SP',
            'form_id' => 'seen-pet-v1',
            'payload' => $payload,
        ]);

        $processSeenPet = resolve(ProcessSeenPet::class);
        $processSeenPet->execute($formSubmission);

        $formSubmission->refresh();

        // Verify minimal data is handled correctly
        $payloadData = $formSubmission->getPayload();
        $this->assertEquals('M', $payloadData['pet_gender']);
        $this->assertEquals('Perro suelto', $payloadData['pet_remarks']);
        $this->assertNull($formSubmission->reportable);
    }

    public function test_it_handles_detailed_remarks(): void
    {
        // Test with detailed remarks
        $longRemarks = 'Vi este perro de tamaño mediano, color marrón con manchas blancas, corriendo por la Avenida Corrientes cerca del Obelisco. Parecía asustado y sin collar. Intenté acercarme pero se alejó corriendo hacia el parque. Era aproximadamente las 15:30 del día de hoy. El perro parecía estar en buen estado de salud pero claramente perdido.';

        $payload = json_encode([
            'event_id' => '20240304-SP-DetailedRemarks',
            'pet_gender' => 'M',
            'pet_remarks' => $longRemarks,
        ]);

        $formSubmission = FormSubmission::updateOrCreate([
            'event_id' => '20240304-SP-DetailedRemarks',
        ], [
            'type' => 'SP',
            'form_id' => 'seen-pet-v1',
            'payload' => $payload,
        ]);

        $processSeenPet = resolve(ProcessSeenPet::class);
        $processSeenPet->execute($formSubmission);

        $formSubmission->refresh();

        // Verify detailed remarks are preserved
        $payloadData = $formSubmission->getPayload();
        $this->assertEquals($longRemarks, $payloadData['pet_remarks']);
        $this->assertNull($formSubmission->reportable);
    }
}
