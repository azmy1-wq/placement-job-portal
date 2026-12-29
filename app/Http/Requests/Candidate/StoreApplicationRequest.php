<?php

namespace App\Http\Requests\Candidate;

use App\Exceptions\BusinessRuleException;
use App\Models\Application;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

class StoreApplicationRequest extends FormRequest
{
    public const RESUME_MAX_KB = 5120;

    public const COVER_LETTER_MAX = 5000;

    /**
     * PHP refuses files above its own upload_max_filesize, which is 2 MB by default. The form shows the real limit.
     */
    public static function resumeMaxKb(): int
    {
        return (int) min(self::RESUME_MAX_KB, UploadedFile::getMaxFilesize() / 1024);
    }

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
            'resume' => ['bail', 'nullable', 'file', 'extensions:pdf,docx', 'mimes:pdf,docx', $this->contentMatchesName(...), 'max:'.self::RESUME_MAX_KB],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cover_letter.required' => 'Write a short cover letter.',
            'resume.uploaded' => 'The resume could not be uploaded. It must be '.self::resumeMaxKb() / 1024 .' MB or smaller.',
            'resume.extensions' => 'The resume must be a PDF or DOCX file.',
            'resume.mimes' => 'The resume must be a PDF or DOCX file.',
            'resume.max' => 'The resume must be '.self::RESUME_MAX_KB / 1024 .' MB or smaller.',
        ];
    }

    /**
     * Refuses a PDF named .docx, and the reverse: the two rules above accept each half on its own.
     */
    private function contentMatchesName(string $attribute, UploadedFile $resume, Closure $fail): void
    {
        if ($resume->guessExtension() !== strtolower($resume->getClientOriginalExtension())) {
            $fail('The content of the resume does not match its extension.');
        }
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
