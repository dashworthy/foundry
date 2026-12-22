<?php

declare(strict_types=1);

use Dashworthy\Foundry\Data\ProvidesData;
use Dashworthy\Foundry\Tests\Fixtures\RenameWidgetData;
use Dashworthy\Foundry\Tests\Fixtures\RenameWidgetRequest;
use Dashworthy\Foundry\Tests\Fixtures\Widget;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    Schema::create('widgets', function (Blueprint $table) {
        $table->id();
        $table->string('name');
    });
});

it('is a ProvidesData', function () {
    expect(new RenameWidgetRequest)->toBeInstanceOf(ProvidesData::class);
});

it('builds its Data from its own validated input and route parameter, given no arguments', function () {
    $widget = Widget::create(['name' => 'before']);
    $data = null;

    /*
     | Implicit route model binding resolves only the parameters the route's own
     | signature names, so `Widget $widget` stays here for {widget} to reach the
     | request as a model. The route never hands it to toData(): the request
     | reads it back with $this->route('widget').
     */
    Route::put('/widgets/{widget}', function (RenameWidgetRequest $request, Widget $widget) use (&$data) {
        $data = $request->toData();

        return response()->noContent();
    })->middleware(SubstituteBindings::class);

    $this->putJson("/widgets/{$widget->id}", ['name' => 'after'])->assertNoContent();

    expect($data)->toBeInstanceOf(RenameWidgetData::class)
        ->and($data->widget->is($widget))->toBeTrue()
        ->and($data->name)->toBe('after');
});
