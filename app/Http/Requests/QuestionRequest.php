<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class QuestionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', 'in:mcq,true_false,short'],
            'body' => ['required', 'string', 'max:2000'],
            'marks' => ['required', 'integer', 'min:1', 'max:100'],
            'explanation' => ['nullable', 'string', 'max:2000'],

            'options' => ['exclude_unless:type,mcq', 'required', 'array', 'size:4'],
            'options.*' => ['exclude_unless:type,mcq', 'required', 'string', 'max:500'],
            'correct' => ['exclude_unless:type,mcq', 'required', 'integer', 'between:0,3'],

            'tf_answer' => ['exclude_unless:type,true_false', 'required', 'in:true,false'],

            'model_answer' => ['exclude_unless:type,short', 'required', 'string', 'max:2000'],
            'keywords' => ['exclude_unless:type,short', 'nullable', 'string', 'max:500'],
        ];
    }
}
