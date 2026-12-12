<?php

namespace Tests\Feature\Admin;

use App\Http\Controllers\Admin\FaqController;
use App\Models\FrequentlyAskedQuestion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(FaqController::class)]
class FaqControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::findOrCreate('system');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.faqs.index'))->assertRedirect(route('login'));
    }

    public function test_a_user_without_the_permission_is_forbidden(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.faqs.index'))
            ->assertForbidden();
    }

    public function test_the_index_lists_questions_in_position_order_with_counters(): void
    {
        FrequentlyAskedQuestion::factory()->create(['question' => 'Segunda', 'position' => 2]);
        FrequentlyAskedQuestion::factory()->create(['question' => 'Primera', 'position' => 1]);
        FrequentlyAskedQuestion::factory()->hidden()->create(['question' => 'Tercera', 'position' => 3]);

        $response = $this->actingAs($this->admin())->get(route('admin.faqs.index'));

        $response->assertOk();
        $this->assertSame(
            ['Primera', 'Segunda', 'Tercera'],
            $response->viewData('faqs')->pluck('question')->all()
        );
        $this->assertSame(3, $response->viewData('stats')['total']);
        $this->assertSame(2, $response->viewData('stats')['visible']);
        $this->assertSame(1, $response->viewData('stats')['hidden']);
    }

    public function test_a_question_is_created_at_the_end_when_no_position_is_given(): void
    {
        FrequentlyAskedQuestion::factory()->create(['position' => 7]);

        $this->actingAs($this->admin())
            ->post(route('admin.faqs.store'), [
                'question' => '¿Cómo publico una mascota?',
                'answer' => 'Desde el formulario de carga.',
                'display_front' => '1',
            ])
            ->assertRedirect(route('admin.faqs.index'))
            ->assertSessionHas('success');

        $faq = FrequentlyAskedQuestion::query()->where('question', '¿Cómo publico una mascota?')->sole();

        $this->assertSame(8, $faq->position);
        $this->assertTrue((bool) $faq->display_front);
    }

    public function test_a_question_can_be_created_hidden(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.faqs.store'), [
                'question' => 'Borrador',
                'answer' => 'Todavía no publicada.',
                'display_front' => '0',
            ])
            ->assertRedirect(route('admin.faqs.index'));

        $this->assertFalse(
            (bool) FrequentlyAskedQuestion::query()->where('question', 'Borrador')->sole()->display_front
        );
    }

    public function test_unchecking_the_visibility_box_actually_hides_the_question(): void
    {
        $faq = FrequentlyAskedQuestion::factory()->create(['display_front' => true, 'position' => 1]);

        // An unchecked box submits nothing at all.
        $this->actingAs($this->admin())
            ->put(route('admin.faqs.update', $faq), [
                'question' => $faq->question,
                'answer' => $faq->answer,
                'position' => 1,
            ])
            ->assertRedirect(route('admin.faqs.index'));

        $this->assertFalse((bool) $faq->fresh()->display_front);
    }

    public function test_a_question_is_updated(): void
    {
        $faq = FrequentlyAskedQuestion::factory()->create(['position' => 1]);

        $this->actingAs($this->admin())
            ->put(route('admin.faqs.update', $faq), [
                'question' => 'Pregunta corregida',
                'answer' => 'Respuesta corregida',
                'position' => 3,
                'display_front' => '1',
            ])
            ->assertRedirect(route('admin.faqs.index'));

        $faq->refresh();

        $this->assertSame('Pregunta corregida', $faq->question);
        $this->assertSame(3, $faq->position);
    }

    public function test_a_question_is_deleted(): void
    {
        $faq = FrequentlyAskedQuestion::factory()->create();

        $this->actingAs($this->admin())
            ->delete(route('admin.faqs.destroy', $faq))
            ->assertRedirect(route('admin.faqs.index'));

        $this->assertModelMissing($faq);
    }

    public function test_reordering_accepts_the_payload_the_screen_submits(): void
    {
        $first = FrequentlyAskedQuestion::factory()->create(['position' => 1]);
        $second = FrequentlyAskedQuestion::factory()->create(['position' => 2]);

        $this->actingAs($this->admin())
            ->post(route('admin.faqs.reorder'), [
                'faqs' => [
                    ['id' => $second->id, 'position' => 1],
                    ['id' => $first->id, 'position' => 2],
                ],
            ])
            ->assertRedirect(route('admin.faqs.index'))
            ->assertSessionHas('success');

        $this->assertSame(1, $second->fresh()->position);
        $this->assertSame(2, $first->fresh()->position);
    }

    public function test_reordering_rejects_a_json_string_payload(): void
    {
        $faq = FrequentlyAskedQuestion::factory()->create(['position' => 1]);

        $this->actingAs($this->admin())
            ->post(route('admin.faqs.reorder'), [
                'faqs' => json_encode([['id' => $faq->id, 'position' => 2]]),
            ])
            ->assertSessionHasErrors('faqs');

        $this->assertSame(1, $faq->fresh()->position);
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->givePermissionTo('system');

        return $user;
    }
}
