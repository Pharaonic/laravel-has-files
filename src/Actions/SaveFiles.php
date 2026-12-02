<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Actions;

use Illuminate\Database\Eloquent\Collection;
use Pharaonic\Laravel\Files\Support\Attachments;
use Pharaonic\Laravel\Files\Support\Declarations;
use Pharaonic\Laravel\Files\Support\Inputs;

/**
 * Save the values assigned to fileables, as the model's save() does. Every
 * value is validated before anything is written.
 *
 * @internal
 */
final class SaveFiles
{
    public function __construct(private Attachments $attachments)
    {
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    public function handle(array $changes): void
    {
        $owner = $this->attachments->owner();
        $plans = [];

        foreach ($changes as $name => $value) {
            $definition = Declarations::get($owner, $name);
            $inputs = Inputs::of($definition, $value);
            $append = $inputs !== [] && $definition->appendsOnUpdate();
            $existing = $append ? $this->attachments->fresh($name) : new Collection;
            $types = $inputs === [] ? [] : $definition->check($inputs, $existing, $owner);

            $plans[] = [$definition, $inputs, $types, $existing, $append];
        }

        foreach ($plans as [$definition, $inputs, $types, $existing, $append]) {
            if ($inputs === []) {
                (new DetachFiles($this->attachments))->handle($this->attachments->fresh($definition->name()), $definition);
            } elseif ($append) {
                (new AttachFiles($this->attachments))->handle($definition, $inputs, $types, $existing);
            } else {
                (new ReplaceFiles($this->attachments))->handle($definition, $inputs, $types);
            }
        }
    }
}
