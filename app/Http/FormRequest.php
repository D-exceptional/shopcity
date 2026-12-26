<?php

declare(strict_types=1);

namespace App\Http;

use App\Exceptions\MiddlewareException;
use App\Validations\Validator;

abstract class FormRequest extends Request
{
    protected array $validatedData = [];

    abstract public function rules(): array;

    public function authorize(): bool
    {
        return true;
    }

    public function messages(): array
    {
        return [];
    }

    public function attributes(): array
    {
        return [];
    }

    public static function createFrom(
        Request $request
    ): static {

        $form = new static([], [], [], []);
        $request->copyStateTo($form);
        return $form;
    }

    public function validateResolved(
        Validator $validator
    ): void {

        if (!$this->authorize()) {
            throw new MiddlewareException('This action is unauthorized', 403);
        }

        $data = array_merge($this->all(), array_filter(
            $this->files(),
            fn ($file) => is_array($file) && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE
        ));

        $this->validatedData = $validator->validate(
            $data,
            $this->rules(),
            $this->messages(),
            $this->attributes()
        );
    }

    public function validated(
        ?string $key = null, 
        mixed $default = null
    ): mixed {
        
        if ($key === null) {
            return $this->validatedData;
        }

        return $this->validatedData[$key] ?? $default;
    }

    public function safe(): array
    {
        return $this->validatedData;
    }
}