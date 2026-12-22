<?php

declare(strict_types=1);

namespace Dashworthy\Foundry\Tests\Fixtures;

use Dashworthy\Foundry\Data\ProvidesData;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A form request that turns its own input into the one {@see RenameWidgetData}
 * its unit takes, with nothing passed in: the widget from the `{widget}` route
 * parameter and the new name from its validated input.
 *
 * @implements ProvidesData<RenameWidgetData>
 */
final class RenameWidgetRequest extends FormRequest implements ProvidesData
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string'],
        ];
    }

    public function toData(): RenameWidgetData
    {
        return new RenameWidgetData(
            widget: $this->route('widget'),
            name: $this->validated('name'),
        );
    }
}
