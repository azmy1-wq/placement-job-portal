<?php

namespace App\Http\Requests\Candidate;

use App\Exceptions\BusinessRuleException;
use App\Models\Application;
use Illuminate\Foundation\Http\FormRequest;

class StoreApplicationRequest extends FormRequest
{
    /**
     * 2 MB is also PHP's default upload limit, so no php.ini change is needed.
     */
    public const RESUME_MAX_KB = 2048;

    public const COVER_LETTER_MAX = 5000;

    public function authorize(): bool
    {
        return $this->user()->can('create', [Application::class, $this->route('opportunity')]);
    }

    /**
     * "mimes" reads the content of the file and "extensions" its name, so a renamed file is refused.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'cover_letter' => ['required', 'string', 'max:'.self::COVER_LETTER_MAX],
            'resume' => ['bail', 'nullable', 'file', 'extensions:pdf', 'mimes:pdf', 'max:'.self::RESUME_MAX_KB],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cover_letter.required' => 'Write a short cover letter.',
            'resume.uploaded' => 'The resume could not be uploaded. It must be 2 MB or smaller.',
            'resume.extensions' => 'The resume must be a PDF file.',
            'resume.mimes' => 'The resume must be a PDF file.',
            'resume.max' => 'The resume must be 2 MB or smaller.',
        ];
    }

    /**
     * The page may be out of date, so explain what changed instead of showing a bare 403.
     */
    protected function failedAuthorization(): void
    {
        $opportunity = $this->route('opportunity');

        if ($this->user()->candidateProfile === null) {
            throw new BusinessRuleException('Create your candidate profile before you apply.');
        }

        if ($this->user()->can('view', $opportunity) && ! $opportunity->isActive()) {
            throw new BusinessRuleException('This opportunity no longer accepts applications.');
        }

        parent::failedAuthorization();
    }
}
