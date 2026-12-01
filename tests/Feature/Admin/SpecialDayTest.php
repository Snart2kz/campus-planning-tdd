<?php

use App\Models\SpecialDay;
use App\Models\User;
use App\Http\Controllers\Admin\SpecialDayController;

beforeEach(function () {
    $this->travelTo('2026-11-09 08:00:00');
});

test('un admin ne peut pas déclarer deux fois le même jour spécial', function () {
    // Arrange : le 11/11 est déjà déclaré, un admin essaie de le redéclarer
    $admin = User::factory()->admin()->create();
    SpecialDay::factory()->create(['date' => '2026-11-11']);

    // Act
    $response = $this->actingAs($admin)->post(route('admin.special-days.store'), [
        'date' => '2026-11-11',
    ]);

    // Assert : une erreur sur la date, et toujours une seule ligne
    $response->assertSessionHasErrors('date');
    $this->assertDatabaseCount('special_days', 1);
});