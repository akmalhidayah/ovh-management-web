<?php

namespace App\Http\Requests\Admin\Schedule\NotulensiRapat;

use App\Models\ScheduleMeetingTorComment;
use Illuminate\Validation\Rule;

class SaveTorCommentRequest extends ScheduleNotulensiWriteRequest
{
    protected function prepareForValidation(): void
    {
        $user = $this->user();
        $authorName = trim((string) $this->input('author_name', ''));
        if ($authorName === '' && $user !== null) {
            $authorName = trim((string) ($user->name ?? ''));
        }

        $this->merge([
            'comment_date' => trim((string) $this->input('comment_date', '')) ?: now()->format('Y-m-d'),
            'author_name' => $authorName,
            'status' => trim((string) $this->input('status', ScheduleMeetingTorComment::STATUS_OPEN)) ?: ScheduleMeetingTorComment::STATUS_OPEN,
            'content' => trim((string) $this->input('content', '')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'comment_date' => ['required', 'date_format:Y-m-d'],
            'author_name' => ['required', 'string', 'max:160'],
            'status' => ['required', 'string', Rule::in(ScheduleMeetingTorComment::STATUSES)],
            'content' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'comment_date.required' => 'Tanggal komentar wajib diisi.',
            'author_name.required' => 'Nama pemberi komentar wajib diisi.',
            'status.in' => 'Status komentar harus Open, Ditindaklanjuti, atau Selesai.',
            'content.required' => 'Isi komentar review wajib diisi.',
            'content.max' => 'Komentar review maksimal 1.000 karakter.',
        ];
    }
}
