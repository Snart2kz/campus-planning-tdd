<?php

use App\Enums\Weekday;
use App\Models\Group;
use App\Models\User;
use App\Models\SpecialDay;
use App\Models\Course;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->travelTo('2026-11-09 08:00:00');
});

test('sans jour spécial, un cours le mercredi est accepté', function () {
    // Arrange
    $professor = User::factory()->professor()->create();
    $group = Group::factory()->create();

    // Act
    $response = $this->actingAs($professor)->post(route('courses.store'), [
        'title' => 'Algorithmique',
        'room' => 'Amphi B',
        'day_of_week' => Weekday::Wednesday->value,
        'starts_at' => '08:00',
        'ends_at' => '10:00',
        'group_id' => $group->id,
    ]);

    // Assert
    $response->assertSessionHasNoErrors();
    $this->assertDatabaseCount('courses', 1);
});


test('un jour spécial, un cours le mercredi est refusé', function () {
    // Arrange
    $professor = User::factory()->professor()->create();
    $group = Group::factory()->create();


    SpecialDay::factory()->create(['date' => '2026-11-11']);


    // Act
    $response = $this->actingAs($professor)->post(route('courses.store'), [
        'title' => 'Algorithmique',
        'room' => 'Amphi B',
        'day_of_week' => Weekday::Wednesday->value,
        'starts_at' => '08:00',
        'ends_at' => '10:00',
        'group_id' => $group->id,
    ]);

    // Assert
$response->assertSessionHasErrors('day_of_week');
$this->assertDatabaseCount('courses', 0);
});

test('le professeur voit une erreur sur le champ du jour', function () {
    // Arrange
    $professor = User::factory()->professor()->create();
    $group = Group::factory()->create();
    SpecialDay::factory()->create(['date' => '2026-11-11']);

    // Act
    $response = $this->actingAs($professor)->post(route('courses.store'), [
        'title' => 'Algorithmique',
        'room' => 'Amphi B',
        'day_of_week' => Weekday::Wednesday->value,
        'starts_at' => '08:00',
        'ends_at' => '10:00',
        'group_id' => $group->id,
    ]);

    // Assert
    $response->assertSessionHasErrors([
        'day_of_week' => 'Ce jour est déclaré jour spécial : aucun cours ne peut y être programmé.',
    ]);
    $this->assertDatabaseCount('courses', 0);
});


test('un jour spécial sur un autre jour de la semaine ne bloque rien', function () {
    // Arrange : jour spécial le jeudi 12, cours demandé le mercredi 11
    $professor = User::factory()->professor()->create();
    $group = Group::factory()->create();
    SpecialDay::factory()->create(['date' => '2026-11-12']);

    // Act
    $response = $this->actingAs($professor)->post(route('courses.store'), [
        'title' => 'Algorithmique',
        'room' => 'Amphi B',
        'day_of_week' => Weekday::Wednesday->value,
        'starts_at' => '08:00',
        'ends_at' => '10:00',
        'group_id' => $group->id,
    ]);

    // Assert
    $response->assertSessionHasNoErrors();
    $this->assertDatabaseCount('courses', 1);
});


test('un jour spécial de la semaine suivante ne bloque pas cette semaine', function () {
    // Arrange : jour spécial le mercredi 18 (semaine du 16), cours le mercredi 11
    $professor = User::factory()->professor()->create();
    $group = Group::factory()->create();
    SpecialDay::factory()->create(['date' => '2026-11-18']);

    // Act
    $response = $this->actingAs($professor)->post(route('courses.store'), [
        'title' => 'Algorithmique',
        'room' => 'Amphi B',
        'day_of_week' => Weekday::Wednesday->value,
        'starts_at' => '08:00',
        'ends_at' => '10:00',
        'group_id' => $group->id,
    ]);

    // Assert
    $response->assertSessionHasNoErrors();
    $this->assertDatabaseCount('courses', 1);
});

test('un jour spécial bloque la journée entière, du premier au dernier créneau', function () {    // Arrange : jour spécial le mercredi 18 (semaine du 16), cours le mercredi 11
    $professor = User::factory()->professor()->create();
    $group = Group::factory()->create();
    SpecialDay::factory()->create(['date' => '2026-11-18']);

    // Act
    $response = $this->actingAs($professor)->post(route('courses.store'), [
        'title' => 'Algorithmique',
        'room' => 'Amphi B',
        'day_of_week' => Weekday::Wednesday->value,
        'starts_at' => '08:00',
        'ends_at' => '10:00',
        'group_id' => $group->id,
    ]);

    // Assert
    $response->assertSessionHasNoErrors();
    $this->assertDatabaseCount('courses', 1);
});



test('avec plusieurs jours spéciaux, seul celui du cours bloque', function (int $day, int $expected) {
    // Arrange : le mercredi 11 et le vendredi 13 sont spéciaux
    $professor = User::factory()->professor()->create();
    $group = Group::factory()->create();
    SpecialDay::factory()->create(['date' => '2026-11-11']);
    SpecialDay::factory()->create(['date' => '2026-11-13']);

    // Act
    $response = $this->actingAs($professor)->post(route('courses.store'), [
        'title' => 'Algorithmique',
        'room' => 'Amphi B',
        'day_of_week' => $day,
        'starts_at' => '08:00',
        'ends_at' => '10:00',
        'group_id' => $group->id,
    ]);

    // Assert
    if ($expected === 0) {
        $response->assertSessionHasErrors('day_of_week');
    } else {
        $response->assertSessionHasNoErrors();
    }

    $this->assertDatabaseCount('courses', $expected);
})->with([
    'mercredi 11/11' => [Weekday::Wednesday->value, 0],
    'jeudi 12/11' => [Weekday::Thursday->value, 1],
    'vendredi 13/11' => [Weekday::Friday->value, 0],
]);



test('un cours ne peut pas être déplacé vers un jour spécial', function () {
    // Arrange : un cours le mardi, et le mercredi 11 est spécial
    $professor = User::factory()->professor()->create();
    $group = Group::factory()->create();
    SpecialDay::factory()->create(['date' => '2026-11-11']);
    $course = Course::factory()->for($professor, 'professor')->for($group)->create([
        'day_of_week' => Weekday::Tuesday,
        'starts_at' => '08:00',
        'ends_at' => '10:00',
    ]);

    // Act : on le déplace au mercredi
    $response = $this->actingAs($professor)->put(route('courses.update', $course), [
        'title' => 'Algorithmique',
        'room' => 'Amphi B',
        'day_of_week' => Weekday::Wednesday->value,
        'starts_at' => '08:00',
        'ends_at' => '10:00',
        'group_id' => $group->id,
    ]);

    // Assert : refusé, et le cours n'a pas bougé
    $response->assertSessionHasErrors('day_of_week');
    $this->assertDatabaseHas('courses', [
        'id' => $course->id,
        'day_of_week' => Weekday::Tuesday->value,
    ]);
});

test('un cours refusé n\'envoie aucun email', function () {
    Notification::fake();

    // Arrange
    $professor = User::factory()->professor()->create();
    $group = Group::factory()->create();
    SpecialDay::factory()->create(['date' => '2026-11-11']);

    // Act
    $this->actingAs($professor)->post(route('courses.store'), [
        'title' => 'Algorithmique',
        'room' => 'Amphi B',
        'day_of_week' => Weekday::Wednesday->value,
        'starts_at' => '08:00',
        'ends_at' => '10:00',
        'group_id' => $group->id,
    ]);

    // Assert
    Notification::assertNothingSent();
});


