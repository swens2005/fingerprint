<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

class StoreImportRequest extends FormRequest
{
    /** Ten megabytes: about fifteen years of a busy account. */
    public const int MAX_KILOBYTES = 10_240;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * The extension and size are checked here; whether it really is a bank
     * export is decided by reading it.
     *
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'extensions:xls', 'max:'.self::MAX_KILOBYTES],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'Choose a file to import.',
            'file.file' => 'Choose a file to import.',
            'file.uploaded' => 'The file could not be uploaded. It may be too large.',
            'file.extensions' => 'Choose the XLS file from your bank (a name ending in .xls).',
            'file.max' => 'This file is larger than 10 MB. Export a shorter period.',
        ];
    }

    public function export(): UploadedFile
    {
        /** @var UploadedFile $file */
        $file = $this->file('file');

        return $file;
    }
}
