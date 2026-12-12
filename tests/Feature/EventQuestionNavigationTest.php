<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Event\Models\Event;
use App\Modules\Event\Models\EventParticipant;
use App\Modules\Event\Services\EventQuestionService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Role;

uses(DatabaseTransactions::class);

test('organizer and participant question route definitions exist', function (): void {
    expect(Route::has('panel.organizer.questions.index'))->toBeTrue()
        ->and(Route::has('panel.organizer.questions.store'))->toBeTrue()
        ->and(Route::has('panel.organizer.questions.update'))->toBeTrue()
        ->and(Route::has('panel.organizer.questions.destroy'))->toBeTrue()
        ->and(Route::has('panel.organizer.questions.report'))->toBeTrue()
        ->and(Route::has('panel.event-questions.edit'))->toBeTrue()
        ->and(Route::has('panel.event-questions.update'))->toBeTrue()
        ->and(Route::has('panel.event-questions.download'))->toBeTrue();
});

test('question pages render actual organizer form participant branch and report', function (): void {
    $role = Role::firstOrCreate(['name' => 'member', 'guard_name' => 'web'], ['panel_access' => 'external']);
    $owner = User::factory()->create(['is_active' => true]);
    $owner->assignRole($role);
    $event = Event::factory()->create(['user_id' => $owner->id, 'status' => 'published']);
    $team = EventParticipant::factory()->create(['event_id' => $event->id, 'user_id' => $owner->id, 'community_id' => null, 'status' => 'confirmed']);
    $service = app(EventQuestionService::class);
    $parent = $service->save($event, $owner, ['target' => 'team', 'type' => 'select', 'label' => 'Berminat opening?', 'options' => ['Ya', 'Tidak'], 'is_required' => true, 'order' => 1]);
    $child = $service->save($event, $owner, ['target' => 'team', 'type' => 'text', 'label' => 'Nama penampilan', 'depends_on_question_id' => $parent->id, 'conditional_value' => 'Ya', 'is_required' => true, 'order' => 2]);
    $this->actingAs($owner)->get(route('panel.organizer.questions.index', $event))->assertOk()->assertSee('Berminat opening?');
    $fields = view('events.questions._fields', ['question' => null, 'key' => 'test', 'questions' => []])->render();
    expect($fields)->toContain('name="school_levels[]"', 'type="checkbox"', 'value="sma"', 'name="_form_key"')->not->toContain('>MA</option>');
    $this->get(route('panel.event-questions.edit', [$event, 'team', $team->id]))->assertOk()->assertSee('Nama penampilan');
    $this->put(route('panel.event-questions.update', [$event, 'team', $team->id]), ['answers' => [$parent->id => 'Ya', $child->id => 'DEMO Tari']])->assertRedirect()->assertSessionHasNoErrors();
    $this->get(route('panel.organizer.questions.report', $event))->assertOk()->assertSee('DEMO Tari');
});

test('organizer can edit institution questions after an unrelated team answer without breaking conditional branches', function (): void {
    $owner = User::factory()->create(['is_active' => true]);
    $owner->assignRole(Role::firstOrCreate(['name' => 'member', 'guard_name' => 'web'], ['panel_access' => 'external']));
    $event = Event::factory()->create(['user_id' => $owner->id, 'status' => 'published']);
    $team = EventParticipant::factory()->create(['event_id' => $event->id, 'user_id' => $owner->id, 'community_id' => null, 'status' => 'confirmed']);
    $service = app(EventQuestionService::class);
    $parentFields = ['target' => 'institution', 'type' => 'select', 'label' => 'Punya kesenian?', 'options' => ['Ya', 'Tidak'], 'order' => 1];
    $parent = $service->save($event, $owner, $parentFields);
    $childFields = ['target' => 'institution', 'type' => 'select', 'label' => 'Berminat tampil?', 'options' => ['Ya', 'Tidak'], 'order' => 2, 'depends_on_question_id' => $parent->id, 'conditional_value' => 'Ya'];
    $child = $service->save($event, $owner, $childFields);
    $teamFields = ['target' => 'team', 'type' => 'text', 'label' => 'Nama koordinator', 'order' => 1];
    $teamQuestion = $service->save($event, $owner, $teamFields);
    $service->submit($event, $owner, 'team', $team->id, [$teamQuestion->id => 'Koordinator DEMO']);

    $index = route('panel.organizer.questions.index', $event);
    $this->actingAs($owner)->get($index)->assertOk()
        ->assertSee('data-form-key="q-'.$parent->id.'"', false)
        ->assertSee('data-form-key="q-'.$child->id.'"', false)
        ->assertDontSee('data-form-key="q-'.$teamQuestion->id.'"', false)
        ->assertSee('Terkunci karena sudah ada jawaban dari kelompok pengisi ini.');
    foreach ([[$parent, $parentFields], [$child, $childFields]] as [$question, $fields]) {
        $fields['help_text'] = 'Petunjuk diperbarui';
        $fields['order'] = (string) $fields['order'];
        $fields['is_required'] = '0';
        $this->from($index)->post(route('panel.organizer.questions.update', [$event, $question]), $fields + ['_method' => 'PUT', '_form_key' => 'q-'.$question->id])
            ->assertRedirect($index)->assertSessionHasNoErrors()->assertSessionHas('success', 'Pertanyaan diperbarui.');
        expect($question->fresh()->help_text)->toBe('Petunjuk diperbarui');
    }
    $parentUrl = route('panel.organizer.questions.update', [$event, $parent]);
    foreach ([['options' => ['Tidak']], ['order' => 2], ['type' => 'text']] as $invalidChange) {
        $this->putJson($parentUrl, array_replace($parentFields, $invalidChange))
            ->assertUnprocessable()->assertJsonValidationErrors('question');
    }
    $this->putJson(route('panel.organizer.questions.update', [$event, $teamQuestion]), array_replace($teamFields, ['target' => 'institution']))
        ->assertUnprocessable()->assertJsonValidationErrors('question');
    expect($parent->fresh()->options)->toBe(['Ya', 'Tidak'])
        ->and($child->fresh()->conditional_value)->toBe('Ya')
        ->and($teamQuestion->fresh()->target)->toBe('team')
        ->and($service->form($event, $owner, 'team', $team->id)['answers'])->toBe([$teamQuestion->id => 'Koordinator DEMO']);
});

test('question editors retain all options and isolate failed form input', function (): void {
    $question = ['id' => 1, 'label' => 'Stored label', 'target' => 'institution', 'type' => 'select', 'order' => 1, 'options' => ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'], 'institution_types' => ['school']];
    request()->setLaravelSession(session()->driver());
    session()->flashInput(['_form_key' => 'new', 'label' => 'Failed new label', 'school_levels' => ['sma']]);
    $stored = view('events.questions._fields', ['question' => $question, 'key' => 'q-1', 'questions' => [$question]])->render();
    expect($stored)->toContain('value="Stored label"', 'value="H"')->not->toContain('value="Failed new label"');
    $new = view('events.questions._fields', ['question' => null, 'key' => 'new', 'questions' => [$question]])->render();
    expect($new)->toContain('value="Failed new label"');
});

test('organizer can delete unlocked questions without dependents and is blocked when dependents or answers exist', function (): void {
    $role = Role::firstOrCreate(['name' => 'member', 'guard_name' => 'web'], ['panel_access' => 'external']);
    $owner = User::factory()->create(['is_active' => true]);
    $stranger = User::factory()->create(['is_active' => true]);
    $owner->assignRole($role);
    $stranger->assignRole($role);

    $event = Event::factory()->create(['user_id' => $owner->id, 'status' => 'published']);
    $otherEvent = Event::factory()->create(['user_id' => $owner->id, 'status' => 'published']);
    $team = EventParticipant::factory()->create(['event_id' => $event->id, 'user_id' => $owner->id, 'community_id' => null, 'status' => 'confirmed']);
    $service = app(EventQuestionService::class);

    $parent = $service->save($event, $owner, ['target' => 'institution', 'type' => 'select', 'label' => 'Punya kesenian?', 'options' => ['Ya', 'Tidak'], 'order' => 1]);
    $child = $service->save($event, $owner, ['target' => 'institution', 'type' => 'text', 'label' => 'Nama kesenian', 'order' => 2, 'depends_on_question_id' => $parent->id, 'conditional_value' => 'Ya']);
    $teamQuestion = $service->save($event, $owner, ['target' => 'team', 'type' => 'text', 'label' => 'Nama koordinator', 'order' => 1]);
    $service->submit($event, $owner, 'team', $team->id, [$teamQuestion->id => 'Koordinator']);

    $this->actingAs($stranger)->deleteJson(route('panel.organizer.questions.destroy', [$event, $child]))->assertForbidden();
    $this->actingAs($owner)->deleteJson(route('panel.organizer.questions.destroy', [$otherEvent, $child]))->assertNotFound();

    $this->actingAs($owner)->deleteJson(route('panel.organizer.questions.destroy', [$event, $parent]))
        ->assertUnprocessable()->assertJsonValidationErrors('question');

    $this->actingAs($owner)->deleteJson(route('panel.organizer.questions.destroy', [$event, $teamQuestion]))
        ->assertUnprocessable()->assertJsonValidationErrors('question');

    $index = route('panel.organizer.questions.index', $event);
    $this->actingAs($owner)->from($index)->delete(route('panel.organizer.questions.destroy', [$event, $child]))
        ->assertRedirect($index)->assertSessionHasNoErrors()->assertSessionHas('success', 'Pertanyaan dihapus.');
    expect($child->fresh())->toBeNull();

    $this->actingAs($owner)->from($index)->delete(route('panel.organizer.questions.destroy', [$event, $parent]))
        ->assertRedirect($index)->assertSessionHasNoErrors()->assertSessionHas('success', 'Pertanyaan dihapus.');
    expect($parent->fresh())->toBeNull();
});

test('empty answer records do not lock editing or deleting questions', function (): void {
    $role = Role::firstOrCreate(['name' => 'member', 'guard_name' => 'web'], ['panel_access' => 'external']);
    $owner = User::factory()->create(['is_active' => true]);
    $owner->assignRole($role);

    $event = Event::factory()->create(['user_id' => $owner->id, 'status' => 'published']);
    $team = EventParticipant::factory()->create(['event_id' => $event->id, 'user_id' => $owner->id, 'community_id' => null, 'status' => 'confirmed']);
    $service = app(EventQuestionService::class);

    $service->submit($event, $owner, 'team', $team->id, []);
    $question = $service->save($event, $owner, ['target' => 'team', 'type' => 'text', 'label' => 'Rencana dana juara', 'is_required' => true, 'order' => 1]);

    expect($service->definitions($event, $owner)[0]['has_answers'])->toBeFalse();

    $index = route('panel.organizer.questions.index', $event);
    $this->actingAs($owner)->from($index)->put(route('panel.organizer.questions.update', [$event, $question]), [
        'target' => 'team',
        'type' => 'text',
        'label' => 'Rencana dana pembinaan juara',
        'is_required' => '1',
        'order' => '1',
    ])->assertRedirect($index)->assertSessionHasNoErrors();

    expect($question->fresh()->label)->toBe('Rencana dana pembinaan juara');
});
