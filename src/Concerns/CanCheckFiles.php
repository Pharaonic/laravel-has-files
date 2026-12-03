<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Files\Concerns;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Pharaonic\Laravel\Files\Definitions\AbstractFile;
use Pharaonic\Laravel\Files\Models\File;
use Pharaonic\Laravel\Files\Support\Key;
use Pharaonic\Laravel\Uploader\Models\Upload;

/**
 * Validates new files against a fileable and the files it keeps.
 *
 * @internal Used by AbstractFile.
 */
trait CanCheckFiles
{
    /**
     * Validate new files against the fileable, together with the files it keeps.
     * Returns the definition each file belongs to: this one, or a listed type
     * of a mixed fileable.
     *
     * @internal
     *
     * @param  list<UploadedFile|Upload>  $inputs
     * @param  Collection<int, File>  $kept
     * @return list<AbstractFile>
     *
     * @throws ValidationException
     */
    public function check(array $inputs, Collection $kept, Model $owner): array
    {
        if (! $this->multiple && count($inputs) !== 1) {
            throw new InvalidArgumentException('The ['.$this->name.'] fileable holds one file.');
        }

        $errors = [];
        $types = [];
        $uploads = $this->duplicates ? [] : Key::ints($kept->pluck('upload_id'));

        foreach ($inputs as $index => $input) {
            $attribute = $this->multiple ? $this->name.'.'.$index : $this->name;
            $type = $this->definitionFor($input instanceof Upload ? Key::string($input->getAttribute('mime')) : (string) $input->getMimeType());

            $error = $this->problem($input, $type, $owner, $attribute);

            if ($error === null && $input instanceof Upload && ! $this->duplicates) {
                $id = Key::int($input->getKey());
                $error = in_array($id, $uploads, true) ? self::message('duplicate', $attribute) : null;
                $uploads[] = $id;
            }

            if ($error !== null) {
                $errors[$attribute][] = $error;
            } elseif ($type !== null) {
                $types[] = $type;
            }
        }

        if ($this->multiple && $this->maxFiles !== null && $kept->count() + count($inputs) > $this->maxFiles) {
            $errors[$this->name][] = self::message('max_files', $this->name, ['max' => (string) $this->maxFiles]);
        }

        foreach ($this->countErrors($types, $kept) as $error) {
            $errors[$this->name][] = $error;
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $types;
    }

    /**
     * Errors of the per-type limits; only a mixed fileable has them.
     *
     * @param  list<AbstractFile>  $types
     * @param  Collection<int, File>  $kept
     * @return list<string>
     */
    protected function countErrors(array $types, Collection $kept): array
    {
        return [];
    }

    /**
     * The first problem of one file, as a message, or null.
     */
    private function problem(UploadedFile|Upload $input, ?AbstractFile $type, Model $owner, string $attribute): ?string
    {
        if ($input instanceof UploadedFile && ! $input->isValid()) {
            return self::message('upload_failed', $attribute);
        }

        if ($input instanceof Upload && ! $input->exists) {
            return self::message('missing_upload', $attribute);
        }

        if ($input instanceof Upload && $this->reuseAuthorizer !== null && ($this->reuseAuthorizer)($input, $owner) !== true) {
            return self::message('unauthorized', $attribute);
        }

        if ($type === null) {
            return self::message('type', $attribute);
        }

        $sizes = array_filter([$this->maxSize, $type->maxSize]);

        if ($sizes !== [] && ($input instanceof Upload ? $input->size : $input->getSize()) > min($sizes)) {
            return self::message('size', $attribute, ['max' => (string) ceil(min($sizes) / 1024)]);
        }

        $levels = $type === $this ? [$this] : [$this, $type];

        foreach ($levels as $level) {
            if ($input instanceof UploadedFile && $level->rules !== []) {
                $validator = Validator::make([$attribute => $input], [$attribute => $level->rules]);

                if ($validator->fails()) {
                    return (string) $validator->errors()->first($attribute);
                }
            }

            foreach ($level->validators as $validator) {
                if ($validator($input, $owner) === false) {
                    return self::message('invalid', $attribute);
                }
            }
        }

        return null;
    }

    /**
     * @param  array<string, string>  $replace
     */
    protected static function message(string $key, string $attribute, array $replace = []): string
    {
        $message = Lang::get('files::validation.'.$key, ['attribute' => $attribute] + $replace);

        return is_string($message) ? $message : $key;
    }
}
